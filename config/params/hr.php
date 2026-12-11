<?php

return [
    'module' => 'hr',
    'label' => 'Ressources Humaines',
    'categories' => [
        'employee' => [
            'label' => 'Employés',
            'parameters' => [
                'active_status' => ['label' => 'Statut « actif »', 'description' => 'Valeur du statut employé actif (listes, attestations).', 'type' => 'string', 'value' => 'active', 'default' => 'active', 'max_length' => 30],
                'default_status' => ['label' => 'Statut par défaut à la création', 'description' => 'Statut attribué à un nouvel employé.', 'type' => 'select', 'value' => 'active', 'default' => 'active', 'options' => ['active' => 'Actif', 'inactive' => 'Inactif']],
            ],
        ],
    ],
];
