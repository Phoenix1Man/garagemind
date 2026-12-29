<?php

namespace Database\Seeders;

use App\Enums\FuelType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class AiDemoSeeder extends Seeder
{
    /**
     * Three real cases of very different quality, to check that the AI makes the difference.
     * Expected ranking (confidence): Peugeot 208 (precise symptoms + matching codes) > Renault Clio
     * (clear symptoms, no codes) > Kia Picanto (vague description).
     */
    public function run(): void
    {
        $cases = [
            [
                'owner' => 'Amira Ben Salah',
                'vehicle' => ['make' => 'Peugeot', 'model' => '208', 'year' => 2017, 'vin' => 'VF3CCHMZ6HW000208', 'license_plate' => '208 TU 2017', 'mileage' => 98_000, 'fuel_type' => FuelType::Petrol],
                'work_order' => [
                    'title' => 'Ratés moteur et voyant moteur clignotant',
                    'symptoms' => 'Depuis trois jours, le moteur tremble fortement au ralenti, surtout à froid. '
                        ."Le voyant moteur clignote quand j'accélère et la voiture perd de la puissance en côte. "
                        .'Pas de bruit anormal, la consommation a un peu augmenté.',
                    'diagnostic_codes' => ['P0300', 'P0302'],
                ],
            ],
            [
                'owner' => 'Youssef Trabelsi',
                'vehicle' => ['make' => 'Renault', 'model' => 'Clio', 'year' => 2014, 'vin' => 'VF15RCLIO14000170', 'license_plate' => '170 TU 2014', 'mileage' => 170_000, 'fuel_type' => FuelType::Diesel],
                'work_order' => [
                    'title' => 'Manque de puissance et fumée',
                    'symptoms' => 'Depuis quelques semaines, la voiture manque de puissance en montée '
                        ."et il y a un peu de fumée noire à l'accélération.",
                    'diagnostic_codes' => null,
                ],
            ],
            [
                'owner' => 'Karim Mansour',
                'vehicle' => ['make' => 'Kia', 'model' => 'Picanto', 'year' => 2019, 'vin' => 'KNAB2512PICANTO19', 'license_plate' => '119 TU 2019', 'mileage' => 45_000, 'fuel_type' => FuelType::Petrol],
                'work_order' => [
                    'title' => 'Problème bizarre',
                    'symptoms' => 'La voiture fait un drôle de truc de temps en temps, je ne sais pas trop quoi.',
                    'diagnostic_codes' => null,
                ],
            ],
        ];

        foreach ($cases as $case) {
            $owner = User::factory()->customer()->create(['name' => $case['owner']]);

            $vehicle = Vehicle::updateOrCreate(
                ['vin' => $case['vehicle']['vin']],
                [...$case['vehicle'], 'customer_id' => $owner->id],
            );

            WorkOrder::create([
                ...$case['work_order'],
                'vehicle_id' => $vehicle->id,
                'mileage_at_intake' => $vehicle->mileage,
            ]);
        }
    }
}
