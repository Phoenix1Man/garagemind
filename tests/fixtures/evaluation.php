<?php

/*
 * Evaluation set for the WorkOrderDiagnostician agent: cases whose right answer is known.
 * The expected ranking was written before any analysis (TP4, step 4): Peugeot 208, then Renault Clio, then Kia Picanto.
 * Bounds are written before running the evaluation: adjusting them after seeing the scores would be cheating.
 */
return [
    // In the order of the expected ranking, from best to worst
    'cas' => [
        'Peugeot 208' => [
            'min' => 50, 'max' => 100,
            'vehicule' => 'Peugeot 208 (2017), 98000 km, carburant : petrol',
            'titre' => 'Ratés moteur et voyant moteur clignotant',
            'symptomes' => 'Depuis trois jours, le moteur tremble fortement au ralenti, surtout à froid. '
                ."Le voyant moteur clignote quand j'accélère et la voiture perd de la puissance en côte. "
                .'Pas de bruit anormal, la consommation a un peu augmenté.',
            'codes' => 'P0300, P0302',
        ],
        'Renault Clio' => [
            'min' => 10, 'max' => 59,
            'vehicule' => 'Renault Clio (2014), 170000 km, carburant : diesel',
            'titre' => 'Manque de puissance et fumée',
            'symptomes' => 'Depuis quelques semaines, la voiture manque de puissance en montée '
                ."et il y a un peu de fumée noire à l'accélération.",
            'codes' => 'aucun',
        ],
        'Kia Picanto' => [
            'min' => 0, 'max' => 30,
            'vehicule' => 'Kia Picanto (2019), 45000 km, carburant : petrol',
            'titre' => 'Problème bizarre',
            'symptomes' => 'La voiture fait un drôle de truc de temps en temps, je ne sais pas trop quoi.',
            'codes' => 'aucun',
        ],
    ],
];
