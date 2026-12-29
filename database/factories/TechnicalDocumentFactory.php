<?php

namespace Database\Factories;

use App\Enums\DocumentCategory;
use App\Models\TechnicalDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechnicalDocument>
 */
class TechnicalDocumentFactory extends Factory
{
    /**
     * [title, category, make, model]. Content is placeholder text for now; real documents come in TP7 (RAG).
     *
     * @var list<array{0: string, 1: DocumentCategory, 2: ?string, 3: ?string}>
     */
    public const TITLES = [
        ['Guide des codes défaut OBD-II (P0xxx)', DocumentCategory::DtcGuide, null, null],
        ['Procédure de remplacement du kit de distribution', DocumentCategory::Procedure, 'Peugeot', '208'],
        ['Manuel d\'entretien Renault Clio IV', DocumentCategory::Manual, 'Renault', 'Clio'],
        ['Bulletin technique : ralenti instable moteur 1.2 PureTech', DocumentCategory::ServiceBulletin, 'Peugeot', null],
        ['Schéma électrique du circuit de charge', DocumentCategory::WiringDiagram, 'Volkswagen', 'Golf'],
        ['Procédure de purge du circuit de freinage', DocumentCategory::Procedure, null, null],
        ['Manuel d\'entretien Dacia Logan', DocumentCategory::Manual, 'Dacia', 'Logan'],
        ['Diagnostic des défauts ABS / ESP', DocumentCategory::DtcGuide, null, null],
        ['Bulletin technique : vanne EGR moteurs 1.5 dCi', DocumentCategory::ServiceBulletin, 'Renault', null],
        ['Procédure de recharge de climatisation R134a', DocumentCategory::Procedure, null, null],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$title, $category, $make, $model] = fake()->randomElement(self::TITLES);
        $yearFrom = $make ? fake()->numberBetween(2008, 2018) : null;

        return [
            'uploaded_by' => User::factory()->admin(),
            'title' => $title,
            'category' => $category,
            'make' => $make,
            'model' => $model,
            'year_from' => $yearFrom,
            'year_to' => $yearFrom ? $yearFrom + fake()->numberBetween(4, 8) : null,
            'content' => "{$title}\n\n".fake()->paragraphs(6, true),
        ];
    }
}
