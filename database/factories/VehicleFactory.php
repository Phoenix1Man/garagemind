<?php

namespace Database\Factories;

use App\Enums\FuelType;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Makes and models commonly found in Tunisian workshops.
     *
     * @var array<string, list<string>>
     */
    private const CATALOG = [
        'Peugeot' => ['208', '301', '308', '2008', 'Partner'],
        'Renault' => ['Clio', 'Symbol', 'Mégane', 'Kangoo'],
        'Citroën' => ['C3', 'C4', 'Berlingo'],
        'Volkswagen' => ['Polo', 'Golf', 'Passat'],
        'Kia' => ['Picanto', 'Rio', 'Sportage'],
        'Hyundai' => ['i10', 'i20', 'Accent', 'Tucson'],
        'Toyota' => ['Yaris', 'Corolla', 'Hilux'],
        'Dacia' => ['Logan', 'Sandero', 'Duster'],
        'Fiat' => ['Tipo', 'Punto'],
        'Seat' => ['Ibiza', 'Leon'],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $make = fake()->randomElement(array_keys(self::CATALOG));
        $year = fake()->numberBetween(2008, 2025);

        return [
            'customer_id' => User::factory()->customer(),
            'make' => $make,
            'model' => fake()->randomElement(self::CATALOG[$make]),
            'year' => $year,
            'vin' => fake()->unique()->regexify('[A-HJ-NPR-Z0-9]{17}'),
            'license_plate' => fake()->unique()->numerify('### TU ####'),
            'mileage' => fake()->numberBetween(5_000, 20_000) * max(1, 2026 - $year),
            'fuel_type' => fake()->randomElement([
                FuelType::Petrol, FuelType::Petrol, FuelType::Diesel, FuelType::Diesel,
                FuelType::Hybrid, FuelType::Lpg, FuelType::Electric,
            ]),
            'notes' => fake()->optional(0.3)->randomElement([
                'Client préfère être appelé avant toute intervention.',
                'Véhicule utilisé en taxi, kilométrage élevé.',
                'Pare-brise fissuré côté passager.',
                'Kit GPL installé en 2021.',
                'Carnet d\'entretien complet disponible.',
            ]),
        ];
    }
}
