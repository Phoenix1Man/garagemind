<?php

namespace App\Http\Resources;

use App\Models\WorkOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin WorkOrder
 */
class WorkOrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'title' => $this->title,
            'symptoms' => $this->symptoms,
            'diagnostic_codes' => $this->diagnostic_codes ?? [],
            'status' => $this->status,
            'priority' => $this->priority,
            'mileage_at_intake' => $this->mileage_at_intake,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'mechanic_notes' => $this->mechanic_notes,
            'report' => $this->report,
            'estimated_cost' => $this->estimated_cost,
            'final_cost' => $this->final_cost,
            'analysis_status' => $this->analysis_status,
            'ai_confidence' => $this->ai_confidence,
            'ai_diagnosis' => $this->ai_diagnosis,
            'analyzed_at' => $this->analyzed_at?->toIso8601String(),
            'ai_causes' => $this->ai_causes,
            'ai_checks' => $this->ai_checks,
            'ai_recommendation' => $this->ai_recommendation,
            'proposal_status' => $this->proposal_status,
            'proposed_appointment_at' => $this->proposed_appointment_at?->toIso8601String(),
            'vehicle' => $this->whenLoaded('vehicle', fn () => [
                'id' => $this->vehicle->id,
                'make' => $this->vehicle->make,
                'model' => $this->vehicle->model,
                'year' => $this->vehicle->year,
                'license_plate' => $this->vehicle->license_plate,
                'customer' => $this->vehicle->relationLoaded('customer') ? $this->vehicle->customer->name : null,
            ]),
            'mechanic' => $this->whenLoaded('mechanic', fn () => $this->mechanic?->name),
            'parts' => $this->whenLoaded('parts', fn () => $this->parts->map(fn ($part) => [
                'id' => $part->id,
                'name' => $part->name,
                'sku' => $part->sku,
                'quantity' => $part->pivot->quantity,
                'unit_price' => $part->pivot->unit_price,
            ])),
            'created_at' => $this->created_at?->toDateString(),
        ];
    }
}
