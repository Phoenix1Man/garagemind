<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkOrderIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get(route('work-orders.index'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_all_work_orders_with_vehicle_and_customer()
    {
        WorkOrder::factory(3)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('work-orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('work-orders/index')
                ->has('workOrders.data', 3)
                ->has('workOrders.data.0.vehicle.customer.name')
            );
    }

    public function test_customer_only_sees_work_orders_on_their_own_vehicles()
    {
        $customer = User::factory()->customer()->create();
        $mine = WorkOrder::factory()->for(Vehicle::factory()->for($customer, 'customer'))->create();
        WorkOrder::factory(2)->create();

        $this->actingAs($customer)
            ->get(route('work-orders.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('workOrders.data', 1)
                ->where('workOrders.data.0.reference', $mine->reference)
            );
    }

    public function test_work_orders_are_paginated_by_ten()
    {
        WorkOrder::factory(12)->create();

        $this->actingAs(User::factory()->mechanic()->create())
            ->get(route('work-orders.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('workOrders.data', 10)
                ->where('workOrders.total', 12)
                ->where('workOrders.last_page', 2)
            );
    }
}
