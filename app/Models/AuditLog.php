<?php

namespace App\Models;

use App\Support\Params;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Jenssegers\Agent\Agent;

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

    /** Nesting depth of operations that must not emit automatic rows. */
    protected static int $recordingSuppressed = 0;

    /** Keys that must never be stored. */
    public const SENSITIVE_KEYS = [
        'password', 'password_confirmation', 'current_password', 'new_password',
        'password_hash', 'remember_token', 'token', 'api_token', 'secret', 'api_key',
        'authorization', 'token_value', 'master_password', 'master_password_hash',
        'access_token', 'refresh_token', 'bearer', 'client_secret', 'private_key',
        'two_factor_secret', 'two_factor_recovery_codes', 'recovery_codes', 'otp', 'pin',
        'jwt', 'session', 'session_id', 'cookie', 'csrf_token',
    ];

    /** Attributes never written to a snapshot (noise or secrets). */
    public const IGNORED_ATTRIBUTES = [
        'created_at', 'updated_at', 'deleted_at',
        'password', 'remember_token',
        'last_login_at', 'login_count', 'last_ip_address', 'last_user_agent',
        'last_browser', 'last_platform', 'last_device',
    ];

    public const ACTIONS = [
        'create', 'update', 'delete', 'view', 'validate', 'approve', 'publish',
        'import', 'export', 'print', 'assign', 'login', 'logout', 'login_failed',
        'password_change', 'password_reset', 'activate', 'deactivate',
        'denied', 'restore', 'other',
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
        'login_failed' => 'Échec de connexion',
        'password_change' => 'Changement de mot de passe',
        'password_reset' => 'Réinitialisation du mot de passe',
        'activate' => 'Activation',
        'deactivate' => 'Désactivation',
        'denied' => 'Accès refusé',
        'restore' => 'Restauration',
        'other' => 'Autre',
    ];

    public const STATUS_LABELS = [
        'success' => 'Succès',
        'failed' => 'Échec',
        'denied' => 'Refusé',
    ];

    /** Subject model class => [module, category] for automatic observer logs. */
    public const SUBJECT_MAP = [
        // Users, roles & security.
        User::class => ['users', 'comptes'],
        Role::class => ['gestion_roles', 'roles'],
        // RolePermission is a role "join" row: role saves log one summary entry
        // (with the added/removed permissions) instead of one row per permission.
        Candidat::class => ['candidats', 'profils'],
        CandidatEvaluationGrid::class => ['candidats', 'evaluations'],
        CandidatFormulaireOrder::class => ['candidats', 'formulaires'],
        CandidatProjectAgreement::class => ['candidats', 'conventions'],

        // Programmes & formulaires.
        ProjectsList::class => ['programe', 'programmes'],
        ProjectsSubmission::class => ['programmes', 'soumissions'],
        SubmissionHistory::class => ['programmes', 'historique'],
        DynamicForm::class => ['formulaires', 'formulaires'],
        DynamicFormStep::class => ['formulaires', 'etapes'],
        DynamicFormField::class => ['formulaires', 'champs'],
        DynamicFormTable::class => ['formulaires', 'tables'],
        DynamicFormTableColumn::class => ['formulaires', 'colonnes'],
        DynamicFormTableRow::class => ['formulaires', 'lignes'],
        DynamicFormSubmission::class => ['formulaires', 'reponses'],

        // RH, finance & matériel.
        RhEmployee::class => ['rh', 'employes'],
        FinanceTransaction::class => ['finance', 'transactions'],
        FinanceCharge::class => ['finance', 'charges'],
        FinanceCategory::class => ['finance', 'transactions'],
        FinanceCaisse::class => ['finance', 'caisses'],
        FinanceAttachment::class => ['finance', 'pieces'],
        Material::class => ['material', 'materiel'],
        MaterialCategory::class => ['material', 'categories'],
        MaterialAttachment::class => ['material', 'pieces'],
        MaterialMaintenance::class => ['material', 'maintenance'],
        MaterialMovement::class => ['material', 'mouvements'],

        // Website content.
        Article::class => ['article', 'principal'],
        Actualite::class => ['actualite', 'principal'],
        Publication::class => ['publication', 'principal'],
        Project::class => ['project', 'principal'],
        Page::class => ['project', 'pages'],
        NavigationItem::class => ['project', 'navigation'],
        SeoRedirect::class => ['project', 'seo'],
        Media::class => ['media', 'medias'],
        Newsletter::class => ['blog', 'newsletters'],
        Contact::class => ['contact', 'messages'],
        Apropos::class => ['apropos', 'pages'],
        HistoryEvent::class => ['apropos', 'historique'],
        HistoryTimeline::class => ['apropos', 'historique'],
        Section::class => ['clc', 'sections'],
        SectionItem::class => ['clc', 'sections'],

        // Communication, support & référentiels.
        ChatMessage::class => ['chat', 'messages'],
        AdminBroadcast::class => ['chat', 'broadcast'],
        SupportTicket::class => ['support', 'tickets'],
        DeveloperNote::class => ['developer_notes', 'notes'],
        Address::class => ['addresses', 'referentiel'],
        MoroccoLocation::class => ['addresses', 'referentiel'],
        AssociationParameter::class => ['association_parameters', 'parametres'],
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

    public function scopeForUser(Builder $query, ?string $userType, $userId): Builder
    {
        if (! $userId) {
            return $query;
        }

        return $query->where('user_type', $userType ?: 'web')->where('user_id', $userId);
    }

    public function scopeBetweenDates(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from !== null && $from !== '') {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to !== null && $to !== '') {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }

    /** Filter by an actor option value: "web:1", "candidat:3", "system" or "all". */
    public function scopeActor(Builder $query, ?string $value): Builder
    {
        if ($value === null || $value === '' || $value === 'all') {
            return $query;
        }

        if ($value === 'system') {
            return $query->where('user_type', 'system');
        }

        [$type, $id] = array_pad(explode(':', $value, 2), 2, null);
        if ($id !== null && is_numeric($id)) {
            $query->where('user_type', $type)->where('user_id', (int) $id);
        }

        return $query;
    }

    /**
     * Journal entries are append-only: they can never be updated or deleted
     * through the model. Retention pruning uses the dedicated query-builder
     * helper below, which is restricted to old rows.
     */
    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \RuntimeException('Les journaux d’audit sont immuables et ne peuvent pas être modifiés.');
        });

        static::deleting(function (): void {
            throw new \RuntimeException('Les journaux d’audit sont immuables et ne peuvent pas être supprimés.');
        });
    }

    /** Full subject registry: core map + project extensions. */
    public static function subjects(): array
    {
        return array_merge(self::SUBJECT_MAP, (array) config('audit.subjects', []));
    }

    /** Attributes excluded from snapshots/diffs. */
    public static function ignoredAttributes(): array
    {
        return array_values(array_unique(array_merge(
            self::IGNORED_ATTRIBUTES,
            (array) config('audit.ignored_attributes', [])
        )));
    }

    /** Secret keys always masked (normalized to lowercase). */
    public static function sensitiveKeys(): array
    {
        $keys = array_merge(
            self::SENSITIVE_KEYS,
            (array) config('audit.sensitive_keys', [])
        );

        return array_values(array_unique(array_map(
            fn ($key) => strtolower((string) $key),
            $keys
        )));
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
     * Run a callback without emitting automatic audit rows.
     *
     * Use it to batch noisy operations (e.g. rewriting every role permission)
     * and write a single, meaningful summary entry afterwards.
     */
    public static function withoutRecording(callable $callback): mixed
    {
        static::$recordingSuppressed++;

        try {
            return $callback();
        } finally {
            static::$recordingSuppressed--;
        }
    }

    public static function isRecordingSuppressed(): bool
    {
        return static::$recordingSuppressed > 0;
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
            if (static::isRecordingSuppressed()) {
                return null;
            }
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
                $subjects = static::subjects();
                $category = ($subjectType && isset($subjects[$subjectType]) && $subjects[$subjectType][0] === $module)
                    ? $subjectCategory
                    : null;
            }

            $properties = static::sanitize($options['properties'] ?? []);
            $properties = is_array($properties) ? $properties : [];
            $properties = array_merge($properties, static::requestContext());

            return static::create([
                'user_type' => $userType,
                'user_id' => $userId,
                'module' => $module,
                'category' => $category,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'description' => $description !== null ? mb_substr($description, 0, 255) : null,
                'old_values' => isset($options['old_values']) ? static::sanitize($options['old_values']) : null,
                'new_values' => isset($options['new_values']) ? static::sanitize($options['new_values']) : null,
                'properties' => $properties,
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
                'url' => request()?->url(),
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

    /** Request context stored in properties: URL, method, browser, platform, device. */
    public static function requestContext(): array
    {
        $request = request();

        if (! $request) {
            return [];
        }

        $context = [
            // Path only: query strings may carry tokens or secrets.
            'url' => $request->url(),
            'method' => $request->method(),
        ];

        if ($request->query() !== []) {
            $context['query'] = static::sanitize($request->query());
        }

        $agentString = $request->userAgent();
        if (! $agentString) {
            return $context;
        }

        try {
            $agent = new Agent;
            $agent->setUserAgent($agentString);

            $browser = trim($agent->browser().' '.$agent->version($agent->browser()));
            $platform = trim($agent->platform().' '.$agent->version($agent->platform()));
            $device = match (true) {
                $agent->isRobot() => 'Robot'.($agent->robot() ? ' - '.$agent->robot() : ''),
                $agent->isTablet() => 'Tablet'.($agent->device() ? ' - '.$agent->device() : ''),
                $agent->isMobile() => 'Mobile'.($agent->device() ? ' - '.$agent->device() : ''),
                default => 'Desktop',
            };

            $context['browser'] = $browser !== '' ? $browser : null;
            $context['platform'] = $platform !== '' ? $platform : null;
            $context['device'] = $device;
        } catch (\Throwable) {
            // Device detection is best effort only.
        }

        return $context;
    }

    /** Only supported deletion path: rows older than the retention cutoff. */
    public static function pruneOlderThan(int $days): int
    {
        if ($days <= 0 || ! static::available()) {
            return 0;
        }

        $cutoff = now()->subDays($days);
        $deleted = 0;

        do {
            $count = DB::table('audit_logs')
                ->where('created_at', '<', $cutoff)
                ->limit(1000)
                ->delete();
            $deleted += $count;
        } while ($count > 0);

        return $deleted;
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
            'dynamic_form' => 'formulaires', 'dynamicform' => 'formulaires',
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
        if ($subjectType && isset(static::subjects()[$subjectType])) {
            return static::subjects()[$subjectType][0];
        }

        return null;
    }

    public static function inferCategory(string $action, ?string $subjectType = null): ?string
    {
        if ($subjectType && isset(static::subjects()[$subjectType])) {
            return static::subjects()[$subjectType][1];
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
                if (is_string($key) && in_array(strtolower($key), static::sensitiveKeys(), true)) {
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

    public function getActorNameAttribute(): string
    {
        $name = null;

        if ($this->user_type === 'candidat') {
            $candidat = $this->candidatUser;
            $name = $candidat
                ? trim(($candidat->nom ?? '').' '.($candidat->prenom ?? '')) ?: $candidat->login
                : null;
        } else {
            $name = $this->user?->name;
        }

        if (filled($name)) {
            return $name;
        }

        return $this->user_type === 'system' ? 'Système' : 'Utilisateur #'.$this->user_id;
    }

    public function getModuleLabelAttribute(): string
    {
        if (! $this->module) {
            return '—';
        }

        return (string) config('modules.definitions.'.$this->module.'.label', ucfirst(str_replace('_', ' ', $this->module)));
    }

    public function getCategoryLabelAttribute(): string
    {
        return $this->category ? ucfirst(str_replace('_', ' ', $this->category)) : '—';
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? ucfirst(str_replace('_', ' ', (string) $this->action));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getSubjectLabelAttribute(): string
    {
        $label = data_get($this->properties, 'subject_label');

        if (filled($label)) {
            return (string) $label;
        }

        return $this->subject_type
            ? class_basename($this->subject_type).($this->subject_id ? ' #'.$this->subject_id : '')
            : '—';
    }

    public function getDeviceLabelAttribute(): string
    {
        $parts = array_filter([
            data_get($this->properties, 'device'),
            data_get($this->properties, 'browser'),
            data_get($this->properties, 'platform'),
        ]);

        return $parts !== [] ? implode(' · ', $parts) : '—';
    }

    /**
     * Distinct actor options for filters: [['value' => 'web:1', 'label' => '...']].
     * Pass a pre-filtered query to scope the choices (e.g. one module).
     */
    public static function actorOptions(?Builder $query = null): Collection
    {
        $query ??= static::query();
        $base = clone $query;

        $pairs = (clone $base)->select('user_type', 'user_id')
            ->whereNotNull('user_id')
            ->distinct()
            ->limit(500)
            ->get();

        $userIds = $pairs->where('user_type', '!=', 'candidat')->pluck('user_id')->filter()->unique()->values();
        $candidatIds = $pairs->where('user_type', 'candidat')->pluck('user_id')->filter()->unique()->values();

        $users = User::whereIn('id', $userIds)->get()->keyBy('id');
        $candidats = Candidat::whereIn('id', $candidatIds)->get()->keyBy('id');

        $actors = $pairs->map(function ($pair) use ($users, $candidats) {
            if ($pair->user_type === 'candidat') {
                $candidat = $candidats->get($pair->user_id);
                $label = $candidat
                    ? (trim(($candidat->nom ?? '').' '.($candidat->prenom ?? '')) ?: $candidat->login)
                    : 'Candidat #'.$pair->user_id;
                $label .= ' (candidat)';
            } else {
                $label = optional($users->get($pair->user_id))->name ?: 'Utilisateur #'.$pair->user_id;
            }

            return [
                'value' => $pair->user_type.':'.$pair->user_id,
                'label' => $label,
            ];
        })->sortBy('label')->values();

        $hasSystem = (clone $base)->where('user_type', 'system')->exists();
        if ($hasSystem) {
            $actors = $actors->prepend(['value' => 'system', 'label' => 'Système'])->values();
        }

        return $actors;
    }
}
