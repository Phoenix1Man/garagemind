<?php

namespace Tests\Feature;

use App\Ai\Agents\WorkOrderDiagnostician;
use App\Ai\Agents\WorkshopAssistant;
use App\Enums\AnalysisStatus;
use App\Events\WorkOrderAnalysisUpdated;
use App\Jobs\AnalyzeWorkOrder;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class WorkOrderAnalysisTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_click_queues_the_analysis_and_returns_immediately()
    {
        Queue::fake();
        $workOrder = WorkOrder::factory()->create();

        $this->actingAs(User::factory()->mechanic()->create())
            ->from(route('work-orders.index'))
            ->post(route('work-orders.analyze', $workOrder))
            ->assertRedirect(route('work-orders.index'));

        $this->assertSame(AnalysisStatus::Queued, $workOrder->fresh()->analysis_status);
        Queue::assertPushed(AnalyzeWorkOrder::class, fn ($job) => $job->workOrder->is($workOrder));
    }

    public function test_customers_cannot_launch_an_analysis()
    {
        Queue::fake();
        $workOrder = WorkOrder::factory()->create();
        $customer = User::factory()->customer()->create();

        $this->actingAs($customer)->post(route('work-orders.analyze', $workOrder))->assertForbidden();

        Sanctum::actingAs($customer);
        $this->postJson("/api/work-orders/{$workOrder->id}/analyze")->assertForbidden();

        Queue::assertNothingPushed();
    }

    public function test_api_returns_202_accepted_and_queues_the_job()
    {
        Queue::fake();
        $workOrder = WorkOrder::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson("/api/work-orders/{$workOrder->id}/analyze")
            ->assertAccepted()
            ->assertJsonPath('analysis_status', 'queued');

        Queue::assertPushed(AnalyzeWorkOrder::class);
    }

    public function test_job_stores_the_structured_analysis_and_broadcasts_each_status()
    {
        Event::fake([WorkOrderAnalysisUpdated::class]);
        WorkOrderDiagnostician::fake([[
            'confidence' => 82,
            'probable_causes' => ["Bobine d'allumage du cylindre 2 défaillante"],
            'checks' => ['Permuter les bobines des cylindres 2 et 3'],
            'summary' => 'Ratés localisés sur le cylindre 2.',
        ]]);
        WorkshopAssistant::fake();
        $workOrder = WorkOrder::factory()->create([
            'symptoms' => 'Le moteur tremble au ralenti et le voyant moteur clignote.',
            'diagnostic_codes' => ['P0302'],
        ]);

        (new AnalyzeWorkOrder($workOrder))->handle();

        $workOrder->refresh();
        $this->assertSame(AnalysisStatus::Done, $workOrder->analysis_status);
        $this->assertSame(82, $workOrder->ai_confidence);
        $this->assertSame('Ratés localisés sur le cylindre 2.', $workOrder->ai_diagnosis);
        $this->assertSame(["Bobine d'allumage du cylindre 2 défaillante"], $workOrder->ai_causes);
        $this->assertSame(['Permuter les bobines des cylindres 2 et 3'], $workOrder->ai_checks);
        $this->assertSame('intervention', $workOrder->ai_recommendation);
        $this->assertNotNull($workOrder->analyzed_at);
        Event::assertDispatchedTimes(WorkOrderAnalysisUpdated::class, 2); // processing + done

        WorkOrderDiagnostician::assertPrompted(fn ($prompt) => $prompt->contains($workOrder->symptoms)
            && $prompt->contains('P0302')
            && $prompt->contains($workOrder->vehicle->make));
    }

    public function test_an_assistant_failure_does_not_cancel_the_analysis()
    {
        WorkOrderDiagnostician::fake([[
            'confidence' => 80,
            'probable_causes' => ['Bobine'],
            'checks' => ['Permuter les bobines'],
            'summary' => 'Bon diagnostic.',
        ]]);
        WorkshopAssistant::fake(fn () => throw new RuntimeException('Ollama ne répond plus'));
        $workOrder = WorkOrder::factory()->create();

        (new AnalyzeWorkOrder($workOrder))->handle();

        $workOrder->refresh();
        $this->assertSame(AnalysisStatus::Done, $workOrder->analysis_status);
        $this->assertSame(80, $workOrder->ai_confidence);
        $this->assertNull($workOrder->proposal_status);
    }

    public function test_the_recommendation_follows_the_thresholds_at_the_boundaries()
    {
        foreach ([[100, 'intervention'], [60, 'intervention'], [59, 'a_verifier'], [35, 'a_verifier'], [34, 'insuffisant'], [0, 'insuffisant']] as [$confidence, $expected]) {
            $this->assertSame($expected, WorkOrder::recommendationFor($confidence), "confidence $confidence");
        }
    }

    public function test_job_fails_on_too_short_symptoms_and_marks_the_analysis_failed()
    {
        Event::fake([WorkOrderAnalysisUpdated::class]);
        $workOrder = WorkOrder::factory()->create(['symptoms' => 'Bruit bizarre.']);
        $job = new AnalyzeWorkOrder($workOrder);

        try {
            $job->handle();
            $this->fail('The job should have thrown an exception.');
        } catch (RuntimeException) {
            $job->failed(new RuntimeException);
        }

        $this->assertSame(AnalysisStatus::Failed, $workOrder->fresh()->analysis_status);
        Event::assertDispatched(WorkOrderAnalysisUpdated::class, fn ($e) => $e->broadcastWith()['analysis_status'] === AnalysisStatus::Failed);
    }

    public function test_timeouts_are_nested_agent_then_job_then_queue()
    {
        $attributes = fn (string $class) => collect((new \ReflectionClass($class))->getAttributes())
            ->mapWithKeys(fn ($attribute) => [class_basename($attribute->getName()) => $attribute->getArguments()[0]]);
        $job = $attributes(AnalyzeWorkOrder::class);
        $agent = $attributes(WorkOrderDiagnostician::class);

        $this->assertSame(3, $job['Tries']);
        $this->assertSame(10, $job['Backoff']);
        $this->assertLessThan($job['Timeout'], $agent['Timeout']);
        $this->assertLessThan(config('queue.connections.database.retry_after'), $job['Timeout']);
    }

    public function test_only_staff_can_subscribe_to_the_private_workshop_channel()
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php'); // register the channel rules on the reverb broadcaster
        $payload = ['channel_name' => 'private-workshop', 'socket_id' => '1234.5678'];

        $this->actingAs(User::factory()->mechanic()->create())
            ->post('/broadcasting/auth', $payload)
            ->assertOk();

        $this->actingAs(User::factory()->customer()->create())
            ->post('/broadcasting/auth', $payload)
            ->assertForbidden();
    }
}
