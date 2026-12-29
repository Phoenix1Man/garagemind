<?php

namespace App\Ai\Agents;

use App\Ai\Tools\ProposeAppointment;
use App\Models\WorkOrder;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[Temperature(0.2)]
#[Timeout(60)]
class WorkshopAssistant implements Agent, Conversational, HasProviderOptions, HasTools
{
    use Promptable;

    public function __construct(public WorkOrder $workOrder) {}

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        $threshold = WorkOrder::ACTION_THRESHOLD;

        return <<<PROMPT
            Tu es l'assistant du mécanicien dans l'atelier GarageMind.
            On te donne le résultat du diagnostic d'un ordre de réparation.
            Si la confiance est d'au moins {$threshold}, appelle l'outil ProposeAppointment, avec un motif tiré des causes probables.
            Sinon, n'appelle aucun outil. Réponds ensuite en une phrase.
            PROMPT;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return list<Agent|Tool|ProviderTool>
     */
    public function tools(): iterable
    {
        return [new ProposeAppointment($this->workOrder)];
    }

    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['think' => false] : [];
    }
}
