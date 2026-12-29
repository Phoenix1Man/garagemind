<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class WorkOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Customers only see the work orders on their own vehicles
        $query = $user->hasRole(UserRole::Customer) ? $user->workOrders() : WorkOrder::query();

        return Inertia::render('work-orders/index', [
            'workOrders' => $query
                ->with(['vehicle.customer:id,name', 'mechanic:id,name'])
                ->latest()
                ->paginate(10),
            'canAnalyze' => $user->isStaff(),
        ]);
    }

    /**
     * Queue the AI diagnosis: the response is immediate, the result arrives via WebSocket.
     */
    public function analyze(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        $workOrder->queueAnalysis();

        return back();
    }

    /**
     * Only a human turns the AI's proposal into a confirmed appointment.
     */
    public function confirmAppointment(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        if ($workOrder->proposal_status === 'proposed') {
            $workOrder->update([
                'proposal_status' => 'confirmed',
                'scheduled_at' => $workOrder->proposed_appointment_at,
            ]);
        }

        return back();
    }

    /**
     * Attach a diagnostic report (PDF) or a photo (JPG/PNG) for the AI diagnosis.
     * Stored in storage/app/private: not reachable from the browser.
     */
    public function storeAttachment(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        abort_unless($request->user()->isStaff(), 403);

        $request->validate([
            'attachment' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        if ($workOrder->attachment_path) {
            Storage::delete($workOrder->attachment_path);
        }

        $workOrder->update([
            'attachment_path' => $request->file('attachment')->store('work-order-documents'),
            'attachment_name' => $request->file('attachment')->getClientOriginalName(),
        ]);

        return back();
    }
}
