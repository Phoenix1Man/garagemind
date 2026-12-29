<?php

namespace App\Jobs;

use App\Ai\Agents\WorkOrderDiagnostician;
use App\Ai\Agents\WorkshopAssistant;
use App\Ai\DocumentReader;
use App\Enums\AnalysisStatus;
use App\Events\WorkOrderAnalysisUpdated;
use App\Models\WorkOrder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Files\Image;
use RuntimeException;
use Throwable;

/**
 * AI diagnosis of a work order by the local LLM (Ollama), through WorkOrderDiagnostician.
 * Nested timeouts: diagnosis 120 s + assistant 2 × 60 s < job 300 s < queue retry_after 330 s.
 */
#[Tries(3)]
#[Backoff(10)]
#[Timeout(300)]
class AnalyzeWorkOrder implements ShouldQueue
{
    use Queueable;

    /**
     * Minimum number of words in the symptoms to attempt a diagnosis.
     */
    public const MIN_WORDS = 5;

    public function __construct(public WorkOrder $workOrder) {}

    public function handle(): void
    {
        $this->workOrder->update(['analysis_status' => AnalysisStatus::Processing]);
        WorkOrderAnalysisUpdated::dispatch($this->workOrder);

        if (Str::wordCount($this->workOrder->symptoms ?? '') < self::MIN_WORDS) {
            throw new RuntimeException('Description des symptômes trop courte : rien à analyser.');
        }

        [$prompt, $images, $format] = $this->buildPrompt();

        $analysis = (new WorkOrderDiagnostician)->prompt($prompt, attachments: $images);

        Log::info("Diagnostic IA de l'ordre {$this->workOrder->reference}", [
            'document' => $format,
            'tokens_en_entree' => $analysis->usage->inputTokens,
            'tokens_en_sortie' => $analysis->usage->outputTokens,
        ]);

        $this->workOrder->update([
            'analysis_status' => AnalysisStatus::Done,
            'ai_confidence' => $analysis['confidence'],
            'ai_diagnosis' => $analysis['summary'],
            'ai_causes' => $analysis['probable_causes'],
            'ai_checks' => $analysis['checks'],
            'ai_recommendation' => WorkOrder::recommendationFor($analysis['confidence']),
            'analyzed_at' => now(),
        ]);

        $this->suggestAppointment($analysis['confidence'], $analysis['probable_causes'], $analysis['checks']);

        WorkOrderAnalysisUpdated::dispatch($this->workOrder);
    }

    /**
     * Second agent: it may propose an appointment with the ProposeAppointment tool.
     * The model proposes, the code checks (in the tool), the mechanic decides (on the page).
     *
     * @param  list<string>  $causes
     * @param  list<string>  $checks
     */
    private function suggestAppointment(int $confidence, array $causes, array $checks): void
    {
        try {
            $response = (new WorkshopAssistant($this->workOrder))->prompt(
                "Ordre : {$this->workOrder->reference} ({$this->workOrder->title})\n"
                ."Confiance : {$confidence}/100\n"
                .'Causes probables : '.implode(' ; ', $causes)."\n"
                .'Vérifications : '.implode(' ; ', $checks)
            );
        } catch (Throwable $e) {
            // The diagnosis is already saved: an assistant failure must not make the job start over
            report($e);

            return;
        }

        foreach ($response->toolResults as $result) {
            Log::info("Outil {$result->name} pour l'ordre {$this->workOrder->reference}", [
                'motif' => $result->arguments['motif'] ?? null,
                'resultat' => $result->result,
            ]);
        }
    }

    /**
     * Called once, after all attempts have failed.
     */
    public function failed(?Throwable $exception): void
    {
        $this->workOrder->update(['analysis_status' => AnalysisStatus::Failed]);
        WorkOrderAnalysisUpdated::dispatch($this->workOrder);
    }

    /**
     * The user prompt: vehicle, symptoms, fault codes, and the attached document if any.
     *
     * @return array{0: string, 1: list<Base64Image>, 2: string}
     */
    private function buildPrompt(): array
    {
        $workOrder = $this->workOrder->loadMissing('vehicle');
        $vehicle = $workOrder->vehicle;
        $codes = $workOrder->diagnostic_codes ? implode(', ', $workOrder->diagnostic_codes) : 'aucun';

        $prompt = <<<TEXTE
            Véhicule : {$vehicle->make} {$vehicle->model} ({$vehicle->year}), {$workOrder->mileage_at_intake} km, carburant : {$vehicle->fuel_type->value}
            Motif : {$workOrder->title}
            Symptômes décrits par le client :
            {$workOrder->symptoms}
            Codes défaut OBD-II : {$codes}
            TEXTE;

        if (! $workOrder->attachment_path) {
            return [$prompt, [], 'aucun'];
        }

        $document = (new DocumentReader)->read(Storage::path($workOrder->attachment_path));

        $prompt .= $document['text']
            ? "\n\nDocument joint (texte extrait du PDF) :\n{$document['text']}"
            : "\n\nUn document est joint en image (rapport de diagnostic ou photo).";

        return [
            $prompt,
            array_map(fn (string $image) => Image::fromBase64($image), $document['images']),
            $document['format'],
        ];
    }
}
