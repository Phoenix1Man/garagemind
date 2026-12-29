<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWorkOrderRequest;
use App\Http\Resources\WorkOrderResource;
use App\Models\WorkOrder;
use Illuminate\Http\Request;

class WorkOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Customers only see the work orders on their own vehicles
        $query = $user->hasRole(UserRole::Customer) ? $user->workOrders() : WorkOrder::query();

        return WorkOrderResource::collection(
            $query->with(['vehicle.customer', 'mechanic'])->latest()->paginate(10)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWorkOrderRequest $request)
    {
        $workOrder = WorkOrder::create($request->validated());

        return new WorkOrderResource($workOrder->load(['vehicle.customer', 'mechanic']));
    }

    /**
     * Display the specified resource.
     */
    public function show(WorkOrder $workOrder)
    {
        return new WorkOrderResource($workOrder->load(['vehicle.customer', 'mechanic', 'parts']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(StoreWorkOrderRequest $request, WorkOrder $workOrder)
    {
        $workOrder->update($request->validated());

        return new WorkOrderResource($workOrder->load(['vehicle.customer', 'mechanic']));
    }

    /**
     * Queue the AI diagnosis. 202 Accepted: the request is accepted, the work is still in progress.
     */
    public function analyze(Request $request, WorkOrder $workOrder)
    {
        abort_unless($request->user()->isStaff(), 403);

        $workOrder->queueAnalysis();

        return response()->json([
            'message' => 'Analyse en file d\'attente.',
            'reference' => $workOrder->reference,
            'analysis_status' => $workOrder->analysis_status,
        ], 202);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WorkOrder $workOrder)
    {
        $workOrder->delete();

        return response()->noContent();
    }
}
