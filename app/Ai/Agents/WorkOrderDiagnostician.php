<?php

namespace App\Ai\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Attributes\Temperature;
use Laravel\Ai\Attributes\Timeout;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Laravel\Ai\Providers\Tools\ProviderTool;
use Stringable;

#[Temperature(0.2)]
#[Timeout(120)]
class WorkOrderDiagnostician implements Agent, Conversational, HasProviderOptions, HasStructuredOutput, HasTools
{
    use Promptable;

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
            Tu es l'assistant de diagnostic automobile de l'atelier GarageMind.
            On te donne un véhicule (marque, modèle, année, kilométrage, carburant), les symptômes décrits par le client, les codes défaut OBD-II éventuels et parfois un document joint (rapport de diagnostic ou photo), en texte ou en image.
            Analyse en français les symptômes du véhicule.
            Appuie-toi uniquement sur les informations fournies : n'invente aucun symptôme, aucun code défaut ni aucune pièce.
            - confidence : de 0 à 100, selon la précision des informations fournies. Repères : symptômes détaillés ET codes défaut cohérents avec eux : de 65 à 90 ; symptômes clairs mais sans code défaut : de 40 à 55 ; description vague, sans symptôme précis ni code défaut : de 5 à 20 ;
            - probable_causes : de 1 à 3 causes probables, les plus probables d'abord, courtes ;
            - checks : de 1 à 3 vérifications concrètes que le mécanicien doit faire pour confirmer ;
            - summary : 2 phrases au maximum, pour le mécanicien.
            PROMPT;
    }

    /**
     * The exact shape of the answer: Ollama forces the model to follow it.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'confidence' => $schema->integer()->min(0)->max(100)->required(),
            'probable_causes' => $schema->array()->items($schema->string())->required(),
            'checks' => $schema->array()->items($schema->string())->required(),
            'summary' => $schema->string()->required(),
        ];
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
        return [];
    }

    /**
     * With Ollama, disable the "thinking" of Qwen models: a direct answer is much faster.
     */
    public function providerOptions(Lab|string $provider): array
    {
        return $provider === Lab::Ollama ? ['think' => false] : [];
    }
}
