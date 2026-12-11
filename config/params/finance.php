<?php

return [
    'module' => 'finance',
    'label' => 'Finance',
    'categories' => [
        'references' => [
            'label' => 'Références de transactions',
            'parameters' => [
                'revenue_prefix' => ['label' => 'Préfixe recette', 'description' => 'Préfixe des références de transactions de recette (REV-2026-00001).', 'type' => 'string', 'value' => 'REV', 'default' => 'REV', 'max_length' => 10],
                'expense_prefix' => ['label' => 'Préfixe dépense', 'description' => 'Préfixe des références de transactions de dépense (DEP-2026-00001).', 'type' => 'string', 'value' => 'DEP', 'default' => 'DEP', 'max_length' => 10],
                'reference_padding' => ['label' => 'Zéros du numéro', 'description' => 'Nombre de chiffres du compteur dans les références.', 'type' => 'integer', 'value' => 5, 'default' => 5, 'min' => 1, 'max' => 12],
            ],
        ],
        'reports' => [
            'label' => 'Rapports',
            'parameters' => [
                'report_validated_only' => ['label' => 'Rapport : transactions validées uniquement', 'description' => 'N\'inclut que les transactions validées dans le rapport financier imprimé.', 'type' => 'boolean', 'value' => true, 'default' => true],
            ],
        ],
    ],
];
