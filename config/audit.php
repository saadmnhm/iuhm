<?php

/**
 * Centralized audit configuration.
 *
 * The core subject registry lives in App\Models\AuditLog::SUBJECT_MAP so it is
 * available without the config layer (queues, console, tests). Anything listed
 * here is merged on top of it, which lets new modules register their models
 * without editing the model itself.
 *
 * Example:
 *   'subjects' => [
 *       \App\Models\Invoice::class => ['finance', 'factures'],
 *   ],
 */
return [
    // Extra model => [module, category] mappings.
    'subjects' => [],

    // Extra attributes never stored (on top of AuditLog::IGNORED_ATTRIBUTES).
    'ignored_attributes' => [],

    // Extra secret keys always masked (on top of AuditLog::SENSITIVE_KEYS).
    'sensitive_keys' => [],

    // Authentication guard => [module, category] used by AuditAuthEvents.
    'auth_modules' => [
        'web' => ['module' => 'users', 'category' => 'authentification'],
        'candidat' => ['module' => 'candidats', 'category' => 'authentification'],
        'default' => ['module' => 'users', 'category' => 'authentification'],
    ],
];
