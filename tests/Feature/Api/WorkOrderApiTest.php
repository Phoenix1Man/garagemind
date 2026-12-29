<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkOrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_requests_without_token_are_rejected()
    {
        $this->getJson('/api/work-orders')->assertUnauthorized();
    }

    public function test_it_lists_work_orders_as_paginated_json()
    {
        WorkOrder::factory(12)->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/work-orders')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonStructure(['data' => [['id', 'reference', 'title', 'status', 'priority', 'vehicle' => ['make', 'license_plate', 'customer']]], 'links', 'meta']);
    }

    public function test_customer_only_lists_their_own_work_orders()
    {
        $customer = User::factory()->customer()->create();
        WorkOrder::factory()->for(Vehicle::factory()->for($customer, 'customer'))->create();
        WorkOrder::factory(3)->create();
        Sanctum::actingAs($customer);

        $this->getJson('/api/work-orders')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_it_creates_a_work_order_with_a_generated_reference()
    {
        $vehicle = Vehicle::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/work-orders', [
            'vehicle_id' => $vehicle->id,
            'title' => 'Ratés moteur',
            'symptoms' => 'Le moteur tremble au ralenti.',
            'diagnostic_codes' => ['P0300'],
            'mileage_at_intake' => 120000,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.diagnostic_codes', ['P0300'])
            ->assertJsonPath('data.vehicle.id', $vehicle->id);

        $this->assertMatchesRegularExpression('/^WO-\d{4}-\d{5}$/', WorkOrder::first()->reference);
    }

    public function test_it_validates_the_payload()
    {
        $customer = User::factory()->customer()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/work-orders', [
            'vehicle_id' => 999,
            'mechanic_id' => $customer->id,
            'diagnostic_codes' => ['NOT-A-CODE'],
            'status' => 'flying',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vehicle_id', 'mechanic_id', 'title', 'symptoms', 'mileage_at_intake', 'diagnostic_codes.0', 'status']);
    }

    public function test_it_shows_updates_and_deletes_a_work_order()
    {
        $workOrder = WorkOrder::factory()->create();
        $mechanic = User::factory()->mechanic()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson("/api/work-orders/{$workOrder->id}")
            ->assertOk()
            ->assertJsonPath('data.reference', $workOrder->reference)
            ->assertJsonStructure(['data' => ['parts']]);

        $this->putJson("/api/work-orders/{$workOrder->id}", [
            'vehicle_id' => $workOrder->vehicle_id,
            'mechanic_id' => $mechanic->id,
            'title' => $workOrder->title,
            'symptoms' => $workOrder->symptoms,
            'mileage_at_intake' => $workOrder->mileage_at_intake,
            'status' => 'in_progress',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress')
            ->assertJsonPath('data.mechanic', $mechanic->name);

        $this->deleteJson("/api/work-orders/{$workOrder->id}")->assertNoContent();
        $this->assertModelMissing($workOrder);
    }
}
