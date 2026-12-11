<?php

return [
    'module' => 'general',
    'label' => 'Général',
    'categories' => [
        'pagination' => [
            'label' => 'Pagination des listes',
            'parameters' => [
                'default' => ['label' => 'Par page (défaut)', 'description' => 'Nombre d\'éléments par page pour les listes standard.', 'type' => 'integer', 'value' => 15, 'default' => 15, 'min' => 1, 'max' => 200],
                'compact' => ['label' => 'Par page (compact)', 'description' => 'Listes denses (utilisateurs, adresses, programmes).', 'type' => 'integer', 'value' => 10, 'default' => 10, 'min' => 1, 'max' => 200],
                'dense' => ['label' => 'Par page (dense)', 'description' => 'Listes intermédiaires (RH, matériel, articles).', 'type' => 'integer', 'value' => 12, 'default' => 12, 'min' => 1, 'max' => 200],
                'large' => ['label' => 'Par page (large)', 'description' => 'Journaux et historiques volumineux.', 'type' => 'integer', 'value' => 20, 'default' => 20, 'min' => 1, 'max' => 500],
                'public' => ['label' => 'Par page (public)', 'description' => 'Pages publiques du site (articles, actualités, projets).', 'type' => 'integer', 'value' => 9, 'default' => 9, 'min' => 1, 'max' => 100],
                'max' => ['label' => 'Maximum par page', 'description' => 'Plafond appliqué aux paginations publiques/API.', 'type' => 'integer', 'value' => 100, 'default' => 100, 'min' => 1, 'max' => 1000],
            ],
        ],
        'security' => [
            'label' => 'Sécurité',
            'parameters' => [
                'password_min_length' => ['label' => 'Mot de passe : longueur minimale', 'description' => 'Longueur minimale exigée pour tout mot de passe (admins et candidats).', 'type' => 'integer', 'value' => 6, 'default' => 6, 'min' => 1, 'max' => 72],
            ],
        ],
        'audit' => [
            'label' => 'Journal d\'audit',
            'parameters' => [
                'enabled' => ['label' => 'Audit centralisé activé', 'description' => 'Enregistre automatiquement les actions dans audit_logs.', 'type' => 'boolean', 'value' => true, 'default' => true],
                'retention_days' => ['label' => 'Rétention des logs (jours)', 'description' => 'Ancienneté maximale conservée (commande audit:prune). 0 = aucune purge.', 'type' => 'integer', 'value' => 365, 'default' => 365, 'min' => 0, 'max' => 3650],
            ],
        ],
        'api' => [
            'label' => 'API publique',
            'parameters' => [
                'per_page_default' => ['label' => 'per_page par défaut', 'description' => 'Taille de page par défaut des endpoints de lecture API.', 'type' => 'integer', 'value' => 15, 'default' => 15, 'min' => 1, 'max' => 1000],
                'per_page_max' => ['label' => 'per_page maximum', 'description' => 'Plafond de per_page pour l\'API.', 'type' => 'integer', 'value' => 100, 'default' => 100, 'min' => 1, 'max' => 1000],
                'limit_default' => ['label' => 'limit par défaut', 'description' => 'Limite par défaut des listes non paginées API.', 'type' => 'integer', 'value' => 10, 'default' => 10, 'min' => 1, 'max' => 500],
                'limit_max' => ['label' => 'limit maximum', 'description' => 'Plafond de limit pour l\'API.', 'type' => 'integer', 'value' => 50, 'default' => 50, 'min' => 1, 'max' => 500],
                'throttle_read' => ['label' => 'Limite lecture (req/min)', 'description' => 'Requêtes par minute pour les endpoints API en lecture.', 'type' => 'integer', 'value' => 60, 'default' => 60, 'min' => 1, 'max' => 10000],
                'throttle_write' => ['label' => 'Limite écriture (req/min)', 'description' => 'Requêtes par minute pour les endpoints API en écriture.', 'type' => 'integer', 'value' => 10, 'default' => 10, 'min' => 1, 'max' => 10000],
            ],
        ],
        'localisation' => [
            'label' => 'Localisation',
            'parameters' => [
                'default_locale' => ['label' => 'Langue par défaut', 'description' => 'Langue utilisée quand la session n\'en définit aucune.', 'type' => 'select', 'value' => 'fr', 'default' => 'fr', 'options' => ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية']],
            ],
        ],
        'params' => [
            'label' => 'Gestion des paramètres',
            'parameters' => [
                'backup_keep' => ['label' => 'Sauvegardes conservées', 'description' => 'Nombre de copies de sauvegarde gardées par fichier de paramètres.', 'type' => 'integer', 'value' => 10, 'default' => 10, 'min' => 1, 'max' => 100],
            ],
        ],
    ],
];
