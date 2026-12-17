<?php

/**
 * Module Definitions
 *
 * Each key is the module identifier used in:
 *   - Route middleware:  ->middleware('module:rh')
 *   - Blade directive:   @canModule('rh') ... @endCanModule
 *   - DB table:          role_permissions.module_key
 *
 * To add a new module: add one entry here, protect its route,
 * and wrap its sidebar link. Permissions are managed via the
 * Gestion des Rôles UI — no code changes needed.
 */

return [
    'definitions' => [

        // ── Dashboard & Administration ─────────────────────────
        'users' => [
            'label' => 'Gestion Admin',
            'icon' => 'ri-admin-line',
        ],
        'gestion_roles' => [
            'label' => 'Gestion des Rôles',
            'icon' => 'ri-key-line',
        ],
        'addresses' => [
            'label' => 'Gestion des Adresses',
            'icon' => 'ri-map-pin-line',
        ],
        'association_parameters' => [
            'label' => 'Paramètres Association',
            'icon' => 'ri-settings-3-line',
        ],
        'system_params' => [
            'label' => 'Paramètres Système',
            'icon' => 'ri-settings-5-line',
        ],

        // ── Beneficiaries & Forms ───────────────────────────────
        'candidats' => [
            'label' => 'Base de Bénéficiaires',
            'icon' => 'ri-user-community-line',
        ],
        'formulaires' => [
            'label' => 'Gestion des Formulaires',
            'icon' => 'ri-file-list-3-line',
        ],

        // ── Programmes ─────────────────────────────────────────
        'programe' => [
            'label' => 'Gestion Programmes',
            'icon' => 'ri-trello-fill',
        ],
        'programmes' => [
            'label' => 'Soumissions des Programmes',
            'icon' => 'ri-group-line',
        ],

        // ── Website Projects, CLC & ZETTAT ─────────────────────
        'project' => [
            'label' => 'Gestion du Site - Projets',
            'icon' => 'ri-folder-line',
            'site' => 'website',
        ],
        'clc' => [
            'label' => 'Gestion du Site - CLC',
            'icon' => 'ri-community-line',
            'site' => 'website',
        ],
        'zettat' => [
            'label' => 'Gestion du Site - ZETTAT',
            'icon' => 'ri-map-pin-2-line',
            'site' => 'website',
        ],

        // ── Submissions & Audit ─────────────────────────────────
        'my_submissions' => [
            'label' => 'Mes Assignations',
            'icon' => 'ri-task-line',
        ],
        'all_submissions' => [
            'label' => 'Toutes les Soumissions',
            'icon' => 'ri-file-list-3-line',
        ],
        'history_audit' => [
            'label' => 'Historique & Audit',
            'icon' => 'ri-git-commit-line',
        ],

        // ── Human Resources ─────────────────────────────────────
        'rh' => [
            'label' => 'Gestion RH',
            'icon' => 'ri-team-line',
        ],

        // ── Finance & Inventory ─────────────────────────────────
        'finance' => [
            'label' => 'Finance',
            'icon' => 'ri-wallet-line',
        ],
        'material' => [
            'label' => 'Matériel & Inventaire',
            'icon' => 'ri-box-line',
        ],

        // ── Website Management ──────────────────────────────────
        'media' => [
            'label' => 'Gestion du Site - Média',
            'icon' => 'ri-image-line',
            'site' => 'website',
        ],
        'article' => [
            'label' => 'Gestion du Site - Articles',
            'icon' => 'ri-article-line',
            'site' => 'website',
        ],
        'actualite' => [
            'label' => 'Gestion du Site - Actualités',
            'icon' => 'ri-newspaper-line',
            'site' => 'website',
        ],
        'publication' => [
            'label' => 'Gestion du Site - Publications',
            'icon' => 'ri-file-text-line',
            'site' => 'website',
        ],
        'blog' => [
            'label' => 'Gestion du Site - Newsletters & Blog',
            'icon' => 'ri-mail-line',
            'site' => 'website',
        ],
        'contact' => [
            'label' => 'Gestion du Site - Contacts',
            'icon' => 'ri-contacts-line',
            'site' => 'website',
        ],
        'apropos' => [
            'label' => 'Gestion du Site - Page À Propos',
            'icon' => 'ri-information-line',
            'site' => 'website',
        ],
        'statistics' => [
            'label' => 'Gestion du Site - Statistiques',
            'icon' => 'ri-bar-chart-line',
            'site' => 'website',
        ],

        // ── Communication & Support ─────────────────────────────
        'chat' => [
            'label' => 'Chat & Broadcast',
            'icon' => 'ri-chat-3-line',
        ],
        'support' => [
            'label' => 'Support Tickets',
            'icon' => 'ri-customer-service-2-line',
        ],

        // ── System Administration ───────────────────────────────
        'activity_logs' => [
            'label' => 'Activity Logs',
            'icon' => 'ri-history-line',
        ],
        'dev_tools' => [
            'label' => 'Developer Tools',
            'icon' => 'ri-code-s-slash-line',
        ],
        'developer_notes' => [
            'label' => 'Notes développeur',
            'icon' => 'ri-sticky-note-line',
        ],
        'notifications' => [
            'label' => 'Notifications',
            'icon' => 'ri-notification-3-line',
        ],

    ],
];
