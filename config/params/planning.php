<?php

return [
    'module' => 'planning',
    'label' => 'Planification',
    'categories' => [
        'calendar' => [
            'label' => 'Calendrier & statistiques',
            'parameters' => [
                'week_start' => ['label' => 'Début de semaine', 'description' => 'Premier jour de la semaine pour les statistiques hebdomadaires.', 'type' => 'select', 'value' => 'monday', 'default' => 'monday', 'options' => ['monday' => 'Lundi', 'sunday' => 'Dimanche', 'saturday' => 'Samedi']],
                'recent_days' => ['label' => 'Fenêtre « récent » (jours)', 'description' => 'Nombre de jours pasés considérés comme récents dans les tableaux de bord.', 'type' => 'integer', 'value' => 7, 'default' => 7, 'min' => 1, 'max' => 365],
            ],
        ],
    ],
];
