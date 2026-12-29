<?php

namespace Database\Factories;

use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    /**
     * Realistic workshop issues: [title, symptoms described by the customer, OBD-II codes, diagnosis, work done].
     *
     * @var list<array{0: string, 1: string, 2: list<string>, 3: string, 4: string}>
     */
    private const ISSUES = [
        ['Ratés moteur au ralenti', 'Le moteur tremble au ralenti et le voyant moteur clignote. Perte de puissance à l\'accélération, surtout à froid.', ['P0300', 'P0302'], 'Bobine du cylindre 2 défaillante, bougies usées.', 'Remplacement de la bobine d\'allumage et du jeu de bougies.'],
        ['Bruit au freinage à l\'avant', 'Grincement métallique quand je freine, la pédale vibre un peu sur autoroute.', [], 'Plaquettes avant usées jusqu\'au témoin, disques voilés.', 'Remplacement des disques et plaquettes avant, purge du liquide de frein.'],
        ['Voyant moteur allumé, ralenti instable', 'Le voyant moteur est allumé depuis une semaine, la voiture consomme plus et le ralenti monte et descend.', ['P0171'], 'Prise d\'air sur la durite d\'admission, mélange trop pauvre.', 'Remplacement de la durite, nettoyage du papillon, effacement des codes.'],
        ['Démarrage difficile le matin', 'La voiture a du mal à démarrer le matin, le démarreur tourne lentement. La batterie a environ 4 ans.', [], 'Batterie en fin de vie (tension 11,8 V au repos).', 'Remplacement de la batterie, contrôle de la charge alternateur (14,2 V).'],
        ['Surchauffe moteur dans les bouchons', 'L\'aiguille de température monte presque dans le rouge dans les embouteillages et il y a une odeur sucrée.', ['P0217'], 'Thermostat bloqué fermé et fuite légère sur la pompe à eau.', 'Remplacement du thermostat et de la pompe à eau, purge du circuit de refroidissement.'],
        ['Climatisation ne refroidit plus', 'La clim souffle de l\'air tiède depuis le début de l\'été.', [], 'Circuit sous-chargé, micro-fuite au raccord du condenseur.', 'Remplacement du joint, recharge de gaz R134a, contrôle d\'étanchéité.'],
        ['Révision périodique', 'Révision prévue : vidange, filtres et contrôle général avant un long voyage.', [], 'Véhicule en bon état général, plaquettes à 40 %.', 'Vidange huile moteur, remplacement des filtres à huile, à air et d\'habitacle.'],
        ['Fumée noire à l\'échappement', 'Fumée noire quand j\'accélère, la voiture manque de puissance en côte.', ['P0401', 'P2002'], 'Vanne EGR encrassée et filtre à particules colmaté.', 'Remplacement de la vanne EGR, régénération forcée du FAP.'],
        ['Claquement de suspension', 'Bruit sourd à l\'avant droit quand je passe sur les dos d\'âne, la direction tire un peu à droite.', [], 'Amortisseur avant droit HS et rotule de direction avec jeu.', 'Remplacement des amortisseurs avant et de la rotule, réglage du parallélisme.'],
        ['Catalyseur inefficace', 'Voyant moteur allumé et odeur d\'oeuf pourri à l\'échappement.', ['P0420'], 'Efficacité du catalyseur sous le seuil, sonde lambda aval paresseuse.', 'Remplacement de la sonde lambda aval, test routier, codes effacés.'],
        ['Embrayage qui patine', 'Le moteur monte en régime sans que la voiture accélère en 4e et 5e, odeur de brûlé en montée.', [], 'Disque d\'embrayage usé à 90 %.', 'Remplacement du kit d\'embrayage complet.'],
        ['Voyants ABS et ESP allumés', 'Les voyants ABS et ESP se sont allumés d\'un coup, le freinage semble normal.', ['C0035'], 'Capteur ABS avant gauche défectueux (signal absent).', 'Remplacement du capteur ABS avant gauche, effacement des défauts.'],
        ['Vibrations à 100 km/h', 'Le volant vibre à partir de 90-100 km/h, les pneus avant semblent usés.', [], 'Pneus avant usés au témoin, roues déséquilibrées.', 'Remplacement des deux pneus avant, équilibrage des quatre roues.'],
        ['Fuite d\'huile sous le moteur', 'Une tache d\'huile apparaît sous la voiture chaque matin et le niveau baisse entre deux vidanges.', [], 'Joint de carter d\'huile poreux.', 'Remplacement du joint de carter, vidange et contrôle d\'étanchéité.'],
        ['Consommation excessive', 'La voiture consomme beaucoup plus que d\'habitude et le voyant moteur s\'allume par moments.', ['P0130', 'P0134'], 'Sonde lambda amont défaillante.', 'Remplacement de la sonde lambda amont, réinitialisation de l\'adaptation moteur.'],
        ['Bruit de courroie au démarrage', 'Sifflement aigu au démarrage à froid qui disparaît après quelques minutes.', [], 'Courroie accessoires craquelée, galet tendeur fatigué.', 'Remplacement de la courroie accessoires et du galet tendeur.'],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        [$title, $symptoms, $codes] = fake()->randomElement(self::ISSUES);

        return [
            'reference' => 'WO-'.now()->year.'-'.fake()->unique()->numerify('#####'),
            'vehicle_id' => Vehicle::factory(),
            'mechanic_id' => null,
            'title' => $title,
            'symptoms' => $symptoms,
            'diagnostic_codes' => $codes ?: null,
            'status' => WorkOrderStatus::Pending,
            'priority' => fake()->randomElement([
                WorkOrderPriority::Low, WorkOrderPriority::Normal, WorkOrderPriority::Normal,
                WorkOrderPriority::Normal, WorkOrderPriority::High, WorkOrderPriority::Urgent,
            ]),
            'mileage_at_intake' => fn (array $attributes) => Vehicle::find($attributes['vehicle_id'])?->mileage
                ?? fake()->numberBetween(10_000, 250_000),
            'scheduled_at' => fake()->dateTimeBetween('now', '+2 weeks'),
            'estimated_cost' => fake()->randomFloat(2, 80, 1500),
        ];
    }

    /**
     * Open work order (in the workshop), assigned to a mechanic.
     */
    public function open(?WorkOrderStatus $status = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status ?? fake()->randomElement([
                WorkOrderStatus::Diagnosing, WorkOrderStatus::AwaitingApproval,
                WorkOrderStatus::InProgress, WorkOrderStatus::WaitingParts,
            ]),
            'mechanic_id' => User::factory()->mechanic(),
            'scheduled_at' => fake()->dateTimeBetween('-5 days', 'now'),
            'mechanic_notes' => 'Véhicule réceptionné, diagnostic en cours.',
        ]);
    }

    /**
     * Completed work order with mechanic notes and the final report.
     */
    public function completed(): static
    {
        return $this->state(function (array $attributes) {
            $issue = collect(self::ISSUES)->firstWhere(0, $attributes['title']) ?? fake()->randomElement(self::ISSUES);
            [, , , $diagnosis, $work] = $issue;
            $completedAt = fake()->dateTimeBetween('-18 months', '-3 days');
            $finalCost = fake()->randomFloat(2, 80, 1800);

            return [
                'status' => WorkOrderStatus::Completed,
                'mechanic_id' => User::factory()->mechanic(),
                'scheduled_at' => (clone $completedAt)->modify('-'.fake()->numberBetween(1, 4).' days'),
                'completed_at' => $completedAt,
                'mechanic_notes' => "Diag : {$diagnosis} Travaux : {$work}",
                'report' => "Motif de la visite : {$attributes['title']}.\n\n"
                    ."Diagnostic : {$diagnosis}\n\n"
                    ."Travaux réalisés : {$work}\n\n"
                    .'Recommandations : '.fake()->randomElement([
                        'prochaine révision dans 15 000 km ou 12 mois.',
                        'surveiller l\'usure des pneus arrière lors du prochain passage.',
                        'prévoir le remplacement du kit de distribution avant 120 000 km.',
                        'aucune anomalie supplémentaire constatée.',
                    ]),
                'final_cost' => $finalCost,
                'estimated_cost' => round($finalCost * fake()->randomFloat(2, 0.85, 1.1), 2),
            ];
        });
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WorkOrderStatus::Cancelled,
            'mechanic_notes' => 'Client a refusé le devis.',
        ]);
    }
}
