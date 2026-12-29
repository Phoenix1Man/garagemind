<?php

namespace Database\Seeders;

use App\Enums\WorkOrderStatus;
use App\Models\Part;
use App\Models\TechnicalDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Database\Factories\PartFactory;
use Database\Factories\TechnicalDocumentFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Known accounts for demos (password: "password")
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Demo', 'email' => 'admin@demo.tn',
        ]);
        $mechanic = User::factory()->mechanic()->create([
            'name' => 'Mécanicien Demo', 'email' => 'mecanicien@demo.tn',
        ]);
        $client = User::factory()->customer()->create([
            'name' => 'Client Demo', 'email' => 'client@demo.tn',
        ]);

        $mechanics = User::factory(3)->mechanic()->create()->push($mechanic);
        $customers = User::factory(12)->customer()->create()->push($client);

        // Spare-parts inventory: one entry per catalog item
        $parts = collect(array_keys(PartFactory::CATALOG))
            ->map(fn (int $index) => Part::factory()->fromCatalog($index)->create());

        // Each customer owns 1 or 2 vehicles, each vehicle has a maintenance history
        foreach ($customers as $customer) {
            $vehicles = Vehicle::factory($customer->is($client) ? 2 : fake()->numberBetween(1, 2))
                ->for($customer, 'customer')
                ->create();

            foreach ($vehicles as $vehicle) {
                $this->seedHistory($vehicle, $mechanics, $parts);
            }
        }

        // Guaranteed demo scenario: the demo client's car is in the workshop with the demo mechanic
        WorkOrder::factory()->open(WorkOrderStatus::InProgress)->for($client->vehicles->first())->create([
            'mechanic_id' => $mechanic->id,
        ]);
        WorkOrder::factory()->for($client->vehicles->last())->create();

        // Failure demo (TP3): symptoms too short, the AI diagnosis job fails after 3 attempts
        WorkOrder::factory()->for($client->vehicles->last())->create([
            'title' => 'Bruit bizarre',
            'symptoms' => 'Bruit bizarre.',
            'diagnostic_codes' => null,
        ]);

        // TP4: three reference cases with a known expected ranking, to judge the AI
        $this->call(AiDemoSeeder::class);

        // Knowledge base (placeholder content, replaced by real documents in TP7)
        foreach (TechnicalDocumentFactory::TITLES as [$title, $category, $make, $model]) {
            TechnicalDocument::factory()->create([
                'uploaded_by' => fake()->randomElement([$admin->id, $mechanic->id]),
                'title' => $title,
                'category' => $category,
                'make' => $make,
                'model' => $model,
                'year_from' => $make ? 2012 : null,
                'year_to' => $make ? 2022 : null,
                'content' => "{$title}\n\n".fake()->paragraphs(6, true),
            ]);
        }
    }

    /**
     * Completed work orders (with parts used) and sometimes a current one.
     *
     * @param  Collection<int, User>  $mechanics
     * @param  Collection<int, Part>  $parts
     */
    private function seedHistory(Vehicle $vehicle, Collection $mechanics, Collection $parts): void
    {
        $completed = WorkOrder::factory(fake()->numberBetween(1, 3))
            ->completed()
            ->for($vehicle)
            ->state(fn () => [
                'mechanic_id' => $mechanics->random()->id,
                'mileage_at_intake' => max(1_000, $vehicle->mileage - fake()->numberBetween(2_000, 40_000)),
            ])
            ->create();

        foreach ($completed as $workOrder) {
            $workOrder->parts()->attach(
                $parts->random(fake()->numberBetween(1, 3))->mapWithKeys(fn (Part $part) => [
                    $part->id => ['quantity' => fake()->numberBetween(1, 4), 'unit_price' => $part->unit_price],
                ])
            );
        }

        match (fake()->numberBetween(0, 5)) {
            0, 1 => null,
            2 => WorkOrder::factory()->for($vehicle)->create(),
            3 => WorkOrder::factory()->cancelled()->for($vehicle)->create(),
            default => WorkOrder::factory()->open()->for($vehicle)->create(['mechanic_id' => $mechanics->random()->id]),
        };
    }
}
