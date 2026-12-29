<?php

use App\Ai\Tools\ProposeAppointment;
use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Ai\Tools\Request;

uses(RefreshDatabase::class);

test("l'outil refuse sous le seuil, même si le modèle insiste", function () {
    $workOrder = WorkOrder::factory()->create(['ai_confidence' => 25]);

    $result = (new ProposeAppointment($workOrder))->handle(new Request(['motif' => 'Urgent']));

    expect((string) $result)->toStartWith('Refusé')
        ->and($workOrder->fresh()->proposal_status)->toBeNull();
});

test("l'outil refuse un ordre déjà clôturé", function () {
    $workOrder = WorkOrder::factory()->create(['ai_confidence' => 90, 'status' => WorkOrderStatus::Completed]);

    $result = (new ProposeAppointment($workOrder))->handle(new Request(['motif' => 'Revoir']));

    expect((string) $result)->toStartWith('Refusé')
        ->and($workOrder->fresh()->proposal_status)->toBeNull();
});

test("l'outil propose un seul rendez-vous, en attente du mécanicien", function () {
    $workOrder = WorkOrder::factory()->create(['ai_confidence' => 80]);
    $tool = new ProposeAppointment($workOrder);

    $tool->handle(new Request(['motif' => 'Bobine défaillante']));
    $first = $workOrder->fresh()->proposed_appointment_at;
    $second = (string) $tool->handle(new Request(['motif' => 'Encore une fois']));

    $workOrder->refresh();
    expect($workOrder->proposal_status)->toBe('proposed')
        ->and($workOrder->proposal_reason)->toBe('Bobine défaillante')
        ->and($workOrder->proposed_appointment_at->equalTo($first))->toBeTrue()
        ->and($workOrder->proposed_appointment_at->hour)->toBe(10)
        ->and($second)->toContain('déjà');
});

test('seul le personnel confirme un rendez-vous proposé', function () {
    $workOrder = WorkOrder::factory()->create([
        'proposal_status' => 'proposed',
        'proposed_appointment_at' => now()->addDay()->setTime(10, 0),
    ]);

    $this->actingAs(User::factory()->customer()->create())
        ->post(route('work-orders.appointment.confirm', $workOrder))
        ->assertForbidden();
    expect($workOrder->fresh()->proposal_status)->toBe('proposed');

    $this->actingAs(User::factory()->mechanic()->create())
        ->post(route('work-orders.appointment.confirm', $workOrder))
        ->assertRedirect();

    $workOrder->refresh();
    expect($workOrder->proposal_status)->toBe('confirmed')
        ->and($workOrder->scheduled_at->equalTo($workOrder->proposed_appointment_at))->toBeTrue();
});
