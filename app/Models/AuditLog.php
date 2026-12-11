<?php

namespace App\Models;

use App\Support\Params;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Centralized audit log (audit_logs).
 * Written via AuditLog::record(), the model observer, and as a dual-write
 * from the legacy AdminActivityLog::log(). Sensitive keys are always masked.
 */
class AuditLog extends Model
{
    protected $fillable = [
        'user_type', 'user_id', 'module', 'category', 'action',
        'subject_type', 'subject_id', 'description',
        'old_values', 'new_values', 'properties', 'status',
        'ip_address', 'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'properties' => 'array',
    ];

    /** Keys that must never be stored. */
    public const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'remember_token', 'token', 'api_token', 'secret', 'api_key', 'authorization',
        'token_value', 'master_password', 'master_password_hash',
    ];

    public const ACTIONS = [
        'create', 'update', 'delete', 'view', 'validate', 'approve', 'publish',
        'import', 'export', 'print', 'assign', 'login', 'logout', 'denied', 'restore', 'other',
    ];

    public const ACTION_LABELS = [
        'create' => 'Création',
        'update' => 'Modification',
        'delete' => 'Suppression',
        'view' => 'Consultation',
        'validate' => 'Validation',
        'approve' => 'Approbation',
        'publish' => 'Publication',
        'import' => 'Import',
        'export' => 'Export',
        'print' => 'Impression',
        'assign' => 'Attribution',
        'login' => 'Connexion',
        'logout' => 'Déconnexion',
        'denied' => 'Accès refusé',
        'restore' => 'Restauration',
        'other' => 'Autre',
    ];

    /** Subject model class => [module, category] for automatic observer logs. */
    public const SUBJECT_MAP = [
        User::class => ['users', 'comptes'],
        Role::class => ['gestion_roles', 'roles'],
        Candidat::class => ['candidats', 'profils'],
        ProjectsList::class => ['programe', 'programmes'],
        DynamicForm::class => ['formulaires', 'formulaires'],
        DynamicFormSubmission::class => ['formulaires', 'reponses'],
        ProjectsSubmission::class => ['programmes', 'soumissions'],
        RhEmployee::class => ['rh', 'employes'],
        FinanceTransaction::class => ['finance', 'transactions'],
        FinanceCharge::class => ['finance', 'charges'],
        FinanceCategory::class => ['finance', 'transactions'],
        Material::class => ['material', 'materiel'],
        MaterialCategory::class => ['material', 'materiel'],
        Article::class => ['article', 'principal'],
        Actualite::class => ['actualite', 'principal'],
        Publication::class => ['publication', 'principal'],
        Project::class => ['project', 'principal'],
        SupportTicket::class => ['support', 'tickets'],
        Address::class => ['addresses', 'referentiel'],
        AssociationParameter::class => ['association_parameters', 'parametres'],
        DeveloperNote::class => ['developer_notes', 'notes'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function candidatUser()
    {
        return $this->belongsTo(Candidat::class, 'user_id');
    }

    public function subject()
    {
        return $this->morphTo();
    }

    public function scopeForModule(Builder $query, ?string $module): Builder
    {
        return $module ? $query->where('module', $module) : $query;
    }

    public function scopeForCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
    }

    public function scopeForSubject(Builder $query, string $subjectType, $subjectId): Builder
    {
        return $query->where('subject_type', $subjectType)->where('subject_id', $subjectId);
    }

    public static function available(): bool
    {
        try {
            return Schema::hasTable('audit_logs');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Record one audit entry. Never throws: auditing must not break business actions.
     *
     * Options: module, category, subject_type, subject_id, subject (model),
     * old_values, new_values, properties, status, user_type, user_id, description.
     */
    public static function record(string $action, ?string $description = null, array $options = []): ?static
    {
        try {
            if (! static::available()) {
                return null;
            }
            if ($action !== 'denied' && ! Params::bool('general.audit.enabled', true)) {
                return null;
            }

            [$userType, $userId] = static::resolveActor($options);
            $subjectType = $options['subject_type'] ?? null;
            $subjectId = $options['subject_id'] ?? null;
            if (isset($options['subject']) && $options['subject'] instanceof Model) {
                $subjectType = $options['subject']->getMorphClass();
                $subjectId = $options['subject']->getKey();
            }

            $module = $options['module'] ?? static::inferModule($action, $subjectType);
            $category = $options['category'] ?? null;
            if ($category === null) {
                $subjectCategory = static::inferCategory($action, $subjectType);
                // Only reuse the subject category when it belongs to the inferred module.
                $category = ($subjectType && isset(self::SUBJECT_MAP[$subjectType]) && self::SUBJECT_MAP[$subjectType][0] === $module)
                    ? $subjectCategory
                    : null;
            }

            return static::create([
                'user_type' => $userType,
                'user_id' => $userId,
                'module' => $module,
                'category' => $category,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'description' => $description,
                'old_values' => isset($options['old_values']) ? static::sanitize($options['old_values']) : null,
                'new_values' => isset($options['new_values']) ? static::sanitize($options['new_values']) : null,
                'properties' => static::sanitize($options['properties'] ?? []),
                'status' => $options['status'] ?? 'success',
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function recordDenied(string $module, ?string $action = null, array $context = []): void
    {
        if (! Params::bool('permissions.rules.audit_denied', true)) {
            return;
        }
        static::record('denied', "Accès refusé au module {$module}".($action ? " (action {$action})" : ''), [
            'module' => $module,
            'status' => 'denied',
            'properties' => array_merge($context, [
                'url' => request()?->fullUrl(),
                'method' => request()?->method(),
            ]),
        ]);
    }

    protected static function resolveActor(array $options): array
    {
        if (isset($options['user_type']) || isset($options['user_id'])) {
            return [$options['user_type'] ?? 'web', $options['user_id'] ?? null];
        }
        if (auth('candidat')->check()) {
            return ['candidat', auth('candidat')->id()];
        }
        if (auth('web')->check()) {
            return ['web', auth('web')->id()];
        }
        if (auth()->check()) {
            return ['web', auth()->id()];
        }

        return ['system', null];
    }

    /** Map a legacy/free-form action string to a known module key. */
    public static function inferModule(string $action, ?string $subjectType = null): ?string
    {
        // A known action prefix is more specific than the subject type.
        $prefixes = [
            'rh_' => 'rh', 'employee' => 'rh',
            'finance' => 'finance', 'transaction' => 'finance', 'charge' => 'finance',
            'material' => 'material',
            'article' => 'article',
            'news' => 'actualite', 'actualite' => 'actualite',
            'publication' => 'publication',
            'role' => 'gestion_roles', 'permissions' => 'gestion_roles',
            'user' => 'users', 'admin_user' => 'users',
            'programme' => 'programe', 'project_' => 'programe',
            'formulaire' => 'formulaires', 'form' => 'formulaires',
            'candidat' => 'candidats',
            'address' => 'addresses',
            'association_param' => 'association_parameters', 'association' => 'association_parameters',
            'support' => 'support',
            'newsletter' => 'blog',
            'contact' => 'contact',
            'section' => 'clc',
            'chat' => 'chat', 'broadcast' => 'chat',
            'params' => 'system_params', 'parameter' => 'system_params',
            'developer_note' => 'developer_notes',
            'audit' => 'activity_logs',
        ];
        foreach ($prefixes as $prefix => $module) {
            if (str_starts_with($action, $prefix)) {
                return $module;
            }
        }
        if ($subjectType && isset(self::SUBJECT_MAP[$subjectType])) {
            return self::SUBJECT_MAP[$subjectType][0];
        }

        return null;
    }

    public static function inferCategory(string $action, ?string $subjectType = null): ?string
    {
        if ($subjectType && isset(self::SUBJECT_MAP[$subjectType])) {
            return self::SUBJECT_MAP[$subjectType][1];
        }

        return null;
    }

    /** Recursively mask sensitive keys; also caps oversized payloads. */
    public static function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 6) {
            return '[tronqué]';
        }
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                    $clean[$key] = '[masqué]';
                } else {
                    $clean[$key] = static::sanitize($item, $depth + 1);
                }
            }

            return $clean;
        }
        if (is_string($value) && mb_strlen($value) > 5000) {
            return mb_substr($value, 0, 5000).'…';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return is_scalar($value) || $value === null ? $value : (string) $value;
    }

    /** Attribute-level diff used by the observer: ['key' => ['old'=>,'new'=>]] */
    public static function diff(array $old, array $new): array
    {
        $diff = [];
        $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
        foreach ($keys as $key) {
            $oldValue = $old[$key] ?? null;
            $newValue = $new[$key] ?? null;
            if ($oldValue !== $newValue) {
                $diff[$key] = ['old' => $oldValue, 'new' => $newValue];
            }
        }

        return $diff;
    }
}
