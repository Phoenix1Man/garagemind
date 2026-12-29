<?php

namespace App\Console\Commands;

use App\Ai\Agents\WorkOrderDiagnostician;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ai:evaluate {--runs=3 : Nombre de passages sur le jeu d\'évaluation}')]
#[Description("Évalue l'agent de diagnostic sur des ordres dont on connaît la bonne réponse")]
class EvaluateDiagnostician extends Command
{
    public function handle(): int
    {
        $set = require base_path('tests/fixtures/evaluation.php');
        $runs = (int) $this->option('runs');
        $scores = [];
        $rankingRespected = 0;

        for ($i = 1; $i <= $runs; $i++) {
            $this->components->task("Passage $i sur $runs", function () use ($set, &$scores, &$rankingRespected) {
                $thisRun = [];

                foreach ($set['cas'] as $name => $case) {
                    $analysis = (new WorkOrderDiagnostician)->prompt(
                        "Véhicule : {$case['vehicule']}\nMotif : {$case['titre']}\n"
                        ."Symptômes décrits par le client :\n{$case['symptomes']}\nCodes défaut OBD-II : {$case['codes']}"
                    );
                    $scores[$name][] = $thisRun[] = $analysis['confidence'];
                }

                // Expected ranking: each score strictly higher than the next one
                $sorted = $thisRun;
                rsort($sorted);

                if ($sorted === $thisRun && count(array_unique($thisRun)) === count($thisRun)) {
                    $rankingRespected++;
                }
            });
        }

        $rows = [];
        $outOfBounds = 0;

        foreach ($set['cas'] as $name => $case) {
            $ko = collect($scores[$name])->filter(fn ($s) => $s < $case['min'] || $s > $case['max'])->count();
            $outOfBounds += $ko;
            $rows[] = [
                $name,
                implode(', ', $scores[$name]),
                round(array_sum($scores[$name]) / $runs),
                "{$case['min']} à {$case['max']}",
                $ko ? "$ko hors bornes" : 'OK',
            ];
        }

        $this->table(['Cas', 'Confiances', 'Moyenne', 'Attendu', 'Résultat'], $rows);
        $this->line("  Classement attendu respecté : $rankingRespected fois sur $runs");

        if ($outOfBounds === 0 && $rankingRespected === $runs) {
            $this->components->info('Évaluation réussie.');

            return self::SUCCESS;
        }

        $this->components->error("Évaluation échouée : le comportement de l'agent a changé.");

        return self::FAILURE;
    }
}
