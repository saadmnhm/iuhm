<?php

namespace App\Support\Permissions;

/**
 * Permission catalog: Module → Category → Actions.
 *
 * Source of module labels/icons stays config/modules.php ('definitions').
 * This class only adds grouping, categories and the canonical action list.
 * Legacy single-row grants (module_key with NULL action) mean "all actions".
 */
class PermissionCatalog
{
    /** Canonical actions. */
    public const ACTIONS = [
        'view' => 'Voir',
        'add' => 'Ajouter',
        'edit' => 'Modifier',
        'delete' => 'Supprimer',
        'validate' => 'Valider',
        'approve' => 'Approuver',
        'publish' => 'Publier',
        'print' => 'Imprimer',
        'import' => 'Importer',
        'export' => 'Exporter',
        'assign' => 'Attribuer',
    ];

    /** Advanced restriction scopes. */
    public const SCOPES = [
        'school' => 'École',
        'branch' => 'Antenne',
        'class' => 'Classe',
        'group' => 'Groupe',
        'department' => 'Département',
    ];

    /** Module grouping shown in the role matrix. */
    public const GROUPS = [
        'Administration' => ['users', 'gestion_roles', 'addresses', 'association_parameters', 'system_params', 'notifications'],
        'Bénéficiaires & Programmes' => ['candidats', 'formulaires', 'programe', 'programmes', 'my_submissions', 'all_submissions'],
        'Organisation' => ['rh', 'finance', 'material'],
        'Site Web' => ['project', 'clc', 'zettat', 'media', 'article', 'actualite', 'publication', 'blog', 'contact', 'apropos', 'statistics'],
        'Communication' => ['chat', 'support'],
        'Audit & Système' => ['history_audit', 'activity_logs', 'dev_tools', 'developer_notes'],
    ];

    /** Explicit categories for the main ERP modules; others get a default category. */
    public const CATEGORIES = [
        'users' => [
            'comptes' => ['label' => 'Comptes utilisateurs', 'actions' => ['view', 'add', 'edit', 'delete', 'assign', 'export']],
        ],
        'gestion_roles' => [
            'roles' => ['label' => 'Rôles & permissions', 'actions' => ['view', 'add', 'edit', 'delete', 'export']],
        ],
        'addresses' => [
            'referentiel' => ['label' => 'Référentiel territorial', 'actions' => ['view', 'add', 'edit', 'delete', 'import', 'export']],
        ],
        'association_parameters' => [
            'parametres' => ['label' => 'Paramètres association', 'actions' => ['view', 'edit', 'export']],
        ],
        'system_params' => [
            'parametres' => ['label' => 'Paramètres système', 'actions' => ['view', 'edit', 'import', 'export']],
        ],
        'candidats' => [
            'profils' => ['label' => 'Profils bénéficiaires', 'actions' => ['view', 'edit', 'delete', 'export']],
            'evaluations' => ['label' => 'Évaluations & avis', 'actions' => ['view', 'add', 'edit', 'validate', 'approve', 'print']],
            'dossiers' => ['label' => 'Dossiers & impressions', 'actions' => ['view', 'print', 'export']],
        ],
        'formulaires' => [
            'formulaires' => ['label' => 'Formulaires', 'actions' => ['view', 'add', 'edit', 'delete', 'export']],
            'reponses' => ['label' => 'Réponses soumises', 'actions' => ['view', 'edit', 'validate', 'approve', 'print', 'export']],
        ],
        'programe' => [
            'programmes' => ['label' => 'Programmes', 'actions' => ['view', 'add', 'edit', 'delete', 'import', 'export']],
        ],
        'programmes' => [
            'soumissions' => ['label' => 'Soumissions aux programmes', 'actions' => ['view', 'add', 'edit', 'validate', 'approve', 'export']],
        ],
        'my_submissions' => [
            'taches' => ['label' => 'Mes tâches', 'actions' => ['view', 'edit', 'validate', 'approve']],
        ],
        'all_submissions' => [
            'soumissions' => ['label' => 'Toutes les soumissions', 'actions' => ['view', 'validate', 'approve', 'print', 'export']],
        ],
        'history_audit' => [
            'historique' => ['label' => 'Historique & audit', 'actions' => ['view', 'export']],
        ],
        'rh' => [
            'employes' => ['label' => 'Employés', 'actions' => ['view', 'add', 'edit', 'delete', 'export']],
            'documents' => ['label' => 'Attestations & fiches', 'actions' => ['view', 'print']],
        ],
        'finance' => [
            'transactions' => ['label' => 'Transactions', 'actions' => ['view', 'add', 'edit', 'delete', 'validate', 'approve', 'print', 'export']],
            'charges' => ['label' => 'Charges', 'actions' => ['view', 'add', 'edit', 'delete']],
            'rapports' => ['label' => 'Rapports', 'actions' => ['view', 'print', 'export']],
        ],
        'material' => [
            'materiel' => ['label' => 'Matériel', 'actions' => ['view', 'add', 'edit', 'delete', 'import', 'export']],
            'inventaire' => ['label' => 'Inventaire', 'actions' => ['view', 'print', 'export']],
        ],
        'chat' => [
            'conversations' => ['label' => 'Conversations', 'actions' => ['view', 'add', 'edit', 'delete']],
            'diffusion' => ['label' => 'Diffusion (broadcast)', 'actions' => ['view', 'add', 'delete']],
        ],
        'support' => [
            'tickets' => ['label' => 'Tickets support', 'actions' => ['view', 'edit', 'validate', 'delete', 'export']],
        ],
        'activity_logs' => [
            'journaux' => ['label' => 'Journaux d\'activité', 'actions' => ['view', 'export']],
        ],
        'dev_tools' => [
            'outils' => ['label' => 'Outils développeur', 'actions' => ['view', 'edit']],
        ],
        'developer_notes' => [
            'notes' => ['label' => 'Notes développeur', 'actions' => ['view', 'add', 'edit', 'delete', 'publish']],
        ],
        'notifications' => [
            'centre' => ['label' => 'Centre de notifications', 'actions' => ['view', 'edit']],
            'parametres' => ['label' => 'Paramètres des notifications', 'actions' => ['view', 'edit']],
            'emails' => ['label' => 'E-mails de notification', 'actions' => ['view', 'add', 'edit', 'delete']],
            'historique' => ['label' => 'Historique des notifications', 'actions' => ['view', 'export']],
        ],
        'statistics' => [
            'statistiques' => ['label' => 'Statistiques du site', 'actions' => ['view', 'export']],
        ],
        'media' => [
            'mediatheque' => ['label' => 'Médiathèque', 'actions' => ['view', 'add', 'edit', 'delete', 'export']],
        ],
    ];

    public static function actions(): array
    {
        return self::ACTIONS;
    }

    public static function scopes(): array
    {
        return self::SCOPES;
    }

    /**
     * Full grouped catalog for the UI:
     * [group => [moduleKey => ['label','icon','categories'=>[catKey=>['label','actions'=>[actionKey=>label]]]]]]
     */
    public static function grouped(): array
    {
        $definitions = config('modules.definitions', []);
        $grouped = [];
        $seen = [];

        foreach (self::GROUPS as $group => $moduleKeys) {
            foreach ($moduleKeys as $moduleKey) {
                if (! isset($definitions[$moduleKey])) {
                    continue;
                }
                $grouped[$group][$moduleKey] = static::describeModule($moduleKey, $definitions[$moduleKey]);
                $seen[$moduleKey] = true;
            }
        }

        // Any module missing from GROUPS still shows up (never hidden).
        $others = [];
        foreach ($definitions as $moduleKey => $definition) {
            if (! isset($seen[$moduleKey])) {
                $others[$moduleKey] = static::describeModule($moduleKey, $definition);
            }
        }
        if ($others !== []) {
            $grouped['Autres modules'] = $others;
        }

        return $grouped;
    }

    public static function describeModule(string $moduleKey, array $definition): array
    {
        return [
            'label' => $definition['label'] ?? $moduleKey,
            'icon' => $definition['icon'] ?? 'ri-apps-line',
            'site' => $definition['site'] ?? null,
            'categories' => static::categoriesFor($moduleKey, (string) ($definition['label'] ?? $moduleKey)),
        ];
    }

    public static function categoriesFor(string $moduleKey, string $moduleLabel = ''): array
    {
        if (isset(self::CATEGORIES[$moduleKey])) {
            $categories = [];
            foreach (self::CATEGORIES[$moduleKey] as $categoryKey => $category) {
                $categories[$categoryKey] = [
                    'label' => $category['label'],
                    'actions' => array_intersect_key(self::ACTIONS, array_flip($category['actions'])),
                ];
            }

            return $categories;
        }

        $actions = self::ACTIONS;
        unset($actions['assign'], $actions['validate'], $actions['approve'], $actions['import']);

        return [
            'principal' => [
                'label' => $moduleLabel !== '' ? $moduleLabel : 'Principal',
                'actions' => $actions,
            ],
        ];
    }

    public static function moduleKeys(): array
    {
        return array_keys(config('modules.definitions', []));
    }

    /** All "module.category.action" permission ids for a module. */
    public static function permissionIdsForModule(string $moduleKey, array $description): array
    {
        $ids = [];
        foreach ($description['categories'] as $categoryKey => $category) {
            foreach (array_keys($category['actions']) as $action) {
                $ids[] = "{$moduleKey}.{$categoryKey}.{$action}";
            }
        }

        return $ids;
    }
}
