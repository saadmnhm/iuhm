<?php

return [
    'module' => 'permissions',
    'label' => 'Rôles & Permissions',
    'categories' => [
        'cache' => [
            'label' => 'Cache des permissions',
            'parameters' => [
                'cache_ttl_seconds' => ['label' => 'TTL cache permissions (secondes)', 'description' => 'Durée de mise en cache des permissions par rôle.', 'type' => 'integer', 'value' => 3600, 'default' => 3600, 'min' => 0, 'max' => 86400],
            ],
        ],
        'rules' => [
            'label' => 'Règles d\'accès',
            'parameters' => [
                'super_admin_bypass' => ['label' => 'super_admin contourne tout', 'description' => 'Le rôle super_admin a toujours accès à tous les modules et actions.', 'type' => 'boolean', 'value' => true, 'default' => true],
                'audit_denied' => ['label' => 'Auditer les refus d\'accès', 'description' => 'Enregistre un log d\'audit à chaque refus de permission (403).', 'type' => 'boolean', 'value' => true, 'default' => true],
                'dev_access_lock_enabled' => ['label' => 'Verrouillage dev par défaut', 'description' => 'Valeur par défaut du verrou dev quand aucun réglage en base n\'existe (Dev Tools reste prioritaire).', 'type' => 'boolean', 'value' => false, 'default' => false],
            ],
        ],
    ],
];
