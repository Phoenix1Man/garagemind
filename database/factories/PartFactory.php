<?php

namespace Database\Factories;

use App\Enums\PartCategory;
use App\Models\Part;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Part>
 */
class PartFactory extends Factory
{
    /**
     * Realistic spare parts: [name, category, brand, price range in TND].
     *
     * @var list<array{0: string, 1: PartCategory, 2: list<string>, 3: array{0: int, 1: int}}>
     */
    public const CATALOG = [
        ['Plaquettes de frein avant', PartCategory::Brakes, ['Bosch', 'Brembo', 'TRW'], [60, 160]],
        ['Plaquettes de frein arrière', PartCategory::Brakes, ['Bosch', 'Brembo', 'TRW'], [50, 140]],
        ['Disques de frein avant (paire)', PartCategory::Brakes, ['Brembo', 'TRW', 'Ferodo'], [150, 380]],
        ['Liquide de frein DOT 4 (1 L)', PartCategory::Fluids, ['Total', 'Castrol', 'Bosch'], [20, 45]],
        ['Filtre à huile', PartCategory::Filters, ['Mann-Filter', 'Bosch', 'Purflux'], [15, 45]],
        ['Filtre à air', PartCategory::Filters, ['Mann-Filter', 'Bosch', 'Purflux'], [25, 70]],
        ['Filtre à carburant', PartCategory::Filters, ['Mann-Filter', 'Bosch', 'Purflux'], [35, 110]],
        ['Filtre d\'habitacle', PartCategory::Filters, ['Mann-Filter', 'Bosch', 'Valeo'], [20, 60]],
        ['Huile moteur 5W30 (5 L)', PartCategory::Fluids, ['Total', 'Castrol', 'Mobil'], [110, 220]],
        ['Liquide de refroidissement (5 L)', PartCategory::Fluids, ['Total', 'Motul', 'Castrol'], [35, 80]],
        ['Bougies d\'allumage (jeu de 4)', PartCategory::Engine, ['NGK', 'Bosch', 'Denso'], [40, 120]],
        ['Bobine d\'allumage', PartCategory::Engine, ['Bosch', 'Valeo', 'Delphi'], [90, 260]],
        ['Kit de distribution', PartCategory::Engine, ['Gates', 'Dayco', 'SKF'], [250, 650]],
        ['Pompe à eau', PartCategory::Engine, ['SKF', 'Gates', 'Valeo'], [120, 320]],
        ['Thermostat', PartCategory::Engine, ['Valeo', 'Gates', 'Wahler'], [45, 130]],
        ['Vanne EGR', PartCategory::Engine, ['Valeo', 'Pierburg', 'Bosch'], [280, 750]],
        ['Sonde lambda', PartCategory::Electrical, ['Bosch', 'NGK', 'Denso'], [120, 350]],
        ['Batterie 12V 60Ah', PartCategory::Electrical, ['Varta', 'Bosch', 'Exide'], [220, 420]],
        ['Alternateur', PartCategory::Electrical, ['Valeo', 'Bosch', 'Denso'], [450, 1100]],
        ['Démarreur', PartCategory::Electrical, ['Valeo', 'Bosch', 'Denso'], [380, 950]],
        ['Capteur ABS', PartCategory::Electrical, ['Bosch', 'ATE', 'Valeo'], [70, 190]],
        ['Amortisseur avant', PartCategory::Suspension, ['Monroe', 'KYB', 'Sachs'], [140, 360]],
        ['Amortisseur arrière', PartCategory::Suspension, ['Monroe', 'KYB', 'Sachs'], [110, 300]],
        ['Rotule de direction', PartCategory::Suspension, ['TRW', 'Moog', 'Lemförder'], [40, 120]],
        ['Silent-bloc de triangle', PartCategory::Suspension, ['Lemförder', 'Moog', 'TRW'], [30, 90]],
        ['Kit d\'embrayage', PartCategory::Engine, ['Valeo', 'LuK', 'Sachs'], [380, 950]],
        ['Pneu 185/65 R15', PartCategory::Tires, ['Michelin', 'Continental', 'Hankook'], [180, 320]],
        ['Pneu 205/55 R16', PartCategory::Tires, ['Michelin', 'Continental', 'Bridgestone'], [220, 400]],
        ['Ampoule H7', PartCategory::Electrical, ['Philips', 'Osram'], [12, 40]],
        ['Balais d\'essuie-glace (paire)', PartCategory::Body, ['Bosch', 'Valeo'], [35, 90]],
        ['Gaz climatisation R134a (recharge)', PartCategory::Other, ['Honeywell', 'Valeo'], [80, 180]],
        ['Courroie accessoires', PartCategory::Engine, ['Gates', 'Dayco', 'Continental'], [40, 110]],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$name, $category, $brands, [$min, $max]] = fake()->randomElement(self::CATALOG);

        return $this->attributesFor($name, $category, fake()->randomElement($brands), $min, $max);
    }

    /**
     * Use a specific catalog entry (index in CATALOG).
     */
    public function fromCatalog(int $index): static
    {
        [$name, $category, $brands, [$min, $max]] = self::CATALOG[$index];

        return $this->state(fn () => $this->attributesFor($name, $category, fake()->randomElement($brands), $min, $max));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributesFor(string $name, PartCategory $category, string $brand, int $min, int $max): array
    {
        return [
            'name' => $name,
            'sku' => strtoupper(substr($category->value, 0, 3)).'-'.fake()->unique()->numerify('#####'),
            'brand' => $brand,
            'category' => $category,
            'description' => "{$name} de marque {$brand}, compatible avec la plupart des véhicules du parc tunisien.",
            'quantity_in_stock' => fake()->numberBetween(0, 40),
            'min_stock' => fake()->numberBetween(2, 8),
            'unit_price' => fake()->randomFloat(2, $min, $max),
        ];
    }
}
