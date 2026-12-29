<?php

namespace App\Ai\Tools;

use App\Models\WorkOrder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class ProposeAppointment implements Tool
{
    public function __construct(private WorkOrder $workOrder) {}

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return "Propose un rendez-vous d'intervention au mécanicien pour cet ordre de réparation. À utiliser seulement si le diagnostic est assez fiable. Le mécanicien devra valider la proposition.";
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        // The model proposes, the code checks: no appointment below the threshold set by the workshop
        if ($this->workOrder->ai_confidence < WorkOrder::ACTION_THRESHOLD) {
            return "Refusé : la confiance du diagnostic ({$this->workOrder->ai_confidence}/100) est inférieure à "
                .WorkOrder::ACTION_THRESHOLD.'. Aucun rendez-vous ne sera proposé.';
        }

        if (! $this->workOrder->status->isOpen()) {
            return "Refusé : l'ordre de réparation est déjà clôturé.";
        }

        if ($this->workOrder->proposal_status) {
            return 'Un rendez-vous a déjà été proposé pour cet ordre : rien à faire.';
        }

        $this->workOrder->update([
            'proposed_appointment_at' => now()->addWeekday()->setTime(10, 0),
            'proposal_reason' => $request['motif'],
            'proposal_status' => 'proposed',
        ]);

        return 'Rendez-vous proposé. Le mécanicien doit maintenant le valider.';
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'motif' => $schema->string()->description('En une phrase, pourquoi ce véhicule doit passer à l\'atelier.')->required(),
        ];
    }
}
