<?php

namespace App\Models;

use App\Support\Params;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Role extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'label', 'color', 'is_system', 'can_access_admin', 'parent_role_name'];

    protected $casts = [
        'is_system' => 'boolean',
        'can_access_admin' => 'boolean',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function permissions(): HasMany
    {
        return $this->hasMany(RolePermission::class, 'role_name', 'name');
    }

    /** Users holding this role (multi-role pivot user_roles). */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles', 'role_name', 'user_id', 'name', 'id')
            ->withTimestamps();
    }

    /** Optional inheritance: this role also inherits its parent's permissions. */
    public function parentRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'parent_role_name', 'name');
    }

    // ─── Access Checks ────────────────────────────────────────────────────────

    protected static function ttl(): int
    {
        return Params::int('permissions.cache.cache_ttl_seconds', 3600);
    }

    /**
     * Check if a role can access a given module (any action).
     * super_admin always has full unrestricted access (unless disabled by param).
     */
    public static function canAccess(string $roleName, string $moduleKey): bool
    {
        if ($roleName === 'super_admin' && Params::bool('permissions.rules.super_admin_bypass', true)) {
            return true;
        }

        foreach (static::detailedPermissionsForRole($roleName) as $row) {
            if ($row['module_key'] === $moduleKey) {
                return true;
            }
        }

        return false;
    }

    /**
     * Granular check: Module → Category → Action, union across all roles of the user.
     *
     * @param  string|array|User|null  $who  Role name(s) or a User.
     * @param  array  $context  Optional scope context, e.g. ['department' => 'RH'].
     *                          A scoped permission only matches when the context
     *                          agrees; without context (page-level checks) scoped
     *                          rows still grant the action.
     *
     * Conflict rules: grants are a pure union — any role granting the action is
     * enough; there are no deny rows. Parent roles are inherited transitively.
     */
    public static function canAccessAction(string|array|User|null $who, string $moduleKey, string $action = 'view', ?string $category = null, array $context = []): bool
    {
        $roleNames = static::resolveRoleNames($who);

        if (Params::bool('permissions.rules.super_admin_bypass', true) && in_array('super_admin', $roleNames, true)) {
            return true;
        }

        foreach (static::detailedPermissionsForRoles($roleNames) as $row) {
            if ($row['module_key'] !== $moduleKey) {
                continue;
            }
            // Legacy wildcard row (no action/category) grants everything in the module.
            if (! empty($row['action']) && $row['action'] !== $action) {
                continue;
            }
            if (! empty($row['category']) && $category !== null && $row['category'] !== $category) {
                continue;
            }
            if (! empty($row['scope_type'])) {
                $wanted = $context[$row['scope_type']] ?? null;
                if ($wanted !== null && (string) $wanted !== (string) $row['scope_value']) {
                    continue;
                }
            }

            return true;
        }

        return false;
    }

    public static function resolveRoleNames(string|array|User|null $who): array
    {
        if ($who === null) {
            return [];
        }
        if ($who instanceof User) {
            return $who->roleNames();
        }
        if (is_string($who)) {
            return [$who];
        }
        $names = [];
        foreach ($who as $item) {
            if ($item instanceof User) {
                $names = array_merge($names, $item->roleNames());
            } elseif (is_string($item) && $item !== '') {
                $names[] = $item;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Detailed permission rows for one role including inherited (parent) rows.
     * Each row: module_key, category, action, scope_type, scope_value.
     */
    public static function detailedPermissionsForRole(string $roleName): array
    {
        return Cache::remember("role_detailed_perms.{$roleName}", static::ttl(), function () use ($roleName) {
            return static::collectDetailed([$roleName]);
        });
    }

    public static function detailedPermissionsForRoles(array $roleNames): array
    {
        $rows = [];
        foreach (array_values(array_unique($roleNames)) as $roleName) {
            $rows = array_merge($rows, static::detailedPermissionsForRole($roleName));
        }
        // Deduplicate identical grants.
        $unique = [];
        foreach ($rows as $row) {
            $unique[json_encode($row)] = $row;
        }

        return array_values($unique);
    }

    protected static function collectDetailed(array $roleNames): array
    {
        $rows = [];
        $visited = [];

        $collect = function (string $name) use (&$collect, &$rows, &$visited) {
            if (isset($visited[$name]) || $name === '') {
                return;
            }
            $visited[$name] = true;

            $granular = false;
            try {
                $granular = Schema::hasColumn('role_permissions', 'action');
            } catch (\Throwable) {
            }

            $query = RolePermission::where('role_name', $name);
            $items = $granular
                ? $query->get(['module_key', 'category', 'action', 'scope_type', 'scope_value'])
                : $query->get(['module_key'])->map(fn ($p) => (object) [
                    'module_key' => $p->module_key, 'category' => null, 'action' => null,
                    'scope_type' => null, 'scope_value' => null,
                ]);

            foreach ($items as $item) {
                $rows[] = [
                    'module_key' => $item->module_key,
                    'category' => $item->category ?? null,
                    'action' => $item->action ?? null,
                    'scope_type' => $item->scope_type ?? null,
                    'scope_value' => $item->scope_value ?? null,
                ];
            }

            $parent = static::parentNameFor($name);
            if ($parent !== null && $parent !== $name) {
                $collect($parent);
            }
        };

        foreach ($roleNames as $roleName) {
            $collect($roleName);
        }

        return $rows;
    }

    protected static function parentNameFor(string $roleName): ?string
    {
        try {
            if (! Schema::hasColumn('roles', 'parent_role_name')) {
                return null;
            }
            $parent = static::where('name', $roleName)->value('parent_role_name');

            return $parent !== null && $parent !== '' ? (string) $parent : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Return all permitted module keys for a role (cached).
     */
    public static function getPermissionsForRole(string $roleName): array
    {
        $keys = [];
        foreach (static::detailedPermissionsForRole($roleName) as $row) {
            $keys[$row['module_key']] = true;
        }

        return array_keys($keys);
    }

    /**
     * Check if a role (or any of several roles) has admin-panel access.
     */
    public static function hasAdminAccess(string|array $roleName): bool
    {
        $names = is_array($roleName) ? $roleName : [$roleName];
        foreach ($names as $name) {
            if (in_array($name, ['admin', 'super_admin'], true)) {
                return true;
            }
            $allowed = Cache::remember("role_admin_access.{$name}", static::ttl(), function () use ($name) {
                return static::where('name', $name)->where('can_access_admin', true)->exists();
            });
            if ($allowed) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clear permission/admin-access cache for one role or all roles.
     */
    public static function clearPermissionCache(?string $roleName = null): void
    {
        if ($roleName) {
            Cache::forget("role_module_perms.{$roleName}");
            Cache::forget("role_detailed_perms.{$roleName}");
            Cache::forget("role_admin_access.{$roleName}");
        } else {
            foreach (static::pluck('name') as $name) {
                Cache::forget("role_module_perms.{$name}");
                Cache::forget("role_detailed_perms.{$name}");
                Cache::forget("role_admin_access.{$name}");
            }
        }
    }

    /**
     * Return the current development access lock settings.
     * super_admin is always kept as a safety bypass.
     * DB settings (Dev Tools) win; the permissions param is only the fallback default.
     */
    public static function developmentAccessSettings(): array
    {
        return Cache::remember('dev_access.settings', static::ttl(), function () {
            $defaultEnabled = Params::bool('permissions.rules.dev_access_lock_enabled', false) ? '1' : '0';
            $allowedRoles = static::decodeAccessRoles(
                AssociationParameter::get('dev_access_allowed_roles', '["super_admin"]')
            );

            if (! in_array('super_admin', $allowedRoles, true)) {
                array_unshift($allowedRoles, 'super_admin');
            }

            return [
                'enabled' => filter_var(AssociationParameter::get('dev_access_lock_enabled', $defaultEnabled), FILTER_VALIDATE_BOOLEAN),
                'allowed_roles' => array_values(array_unique($allowedRoles)),
            ];
        });
    }

    public static function isDevelopmentAccessLocked(): bool
    {
        return (bool) static::developmentAccessSettings()['enabled'];
    }

    public static function developmentAccessAllowedRoles(): array
    {
        return static::developmentAccessSettings()['allowed_roles'];
    }

    public static function canBypassDevelopmentLock(?string $roleName): bool
    {
        if (! $roleName) {
            return false;
        }

        if ($roleName === 'super_admin') {
            return true;
        }

        return in_array($roleName, static::developmentAccessAllowedRoles(), true);
    }

    public static function setDevelopmentAccessSettings(bool $enabled, array $allowedRoles): void
    {
        $allowedRoles = array_values(array_unique(array_filter($allowedRoles)));

        if (! in_array('super_admin', $allowedRoles, true)) {
            $allowedRoles[] = 'super_admin';
        }

        AssociationParameter::updateOrCreate(
            ['key' => 'dev_access_lock_enabled'],
            [
                'category' => 'security',
                'label' => 'Development access lock',
                'value' => $enabled ? '1' : '0',
                'type' => 'boolean',
                'sort_order' => 10,
                'updated_by' => auth()->id(),
            ]
        );

        AssociationParameter::updateOrCreate(
            ['key' => 'dev_access_allowed_roles'],
            [
                'category' => 'security',
                'label' => 'Allowed roles for development access',
                'value' => json_encode($allowedRoles, JSON_UNESCAPED_UNICODE),
                'type' => 'textarea',
                'sort_order' => 11,
                'updated_by' => auth()->id(),
            ]
        );

        Cache::forget('dev_access.settings');
    }

    protected static function decodeAccessRoles(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value));
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_values(array_filter($decoded));
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }

    // ─── UI Helpers ───────────────────────────────────────────────────────────

    /**
     * Return Tailwind color classes for a role color string.
     * ['bg' => '...', 'badge' => '...', 'bar' => '...']
     */
    public static function colorClasses(string $color): array
    {
        return match ($color) {
            'blue' => ['bg' => 'bg-blue-500',   'badge' => 'bg-blue-100 text-blue-800',   'bar' => 'bg-blue-500'],
            'green' => ['bg' => 'bg-green-500',  'badge' => 'bg-green-100 text-green-800', 'bar' => 'bg-green-500'],
            'red' => ['bg' => 'bg-red-500',    'badge' => 'bg-red-100 text-red-800',     'bar' => 'bg-red-500'],
            'yellow' => ['bg' => 'bg-yellow-500', 'badge' => 'bg-yellow-100 text-yellow-800', 'bar' => 'bg-yellow-500'],
            'purple' => ['bg' => 'bg-purple-500', 'badge' => 'bg-purple-100 text-purple-800', 'bar' => 'bg-purple-500'],
            'orange' => ['bg' => 'bg-orange-500', 'badge' => 'bg-orange-100 text-orange-800', 'bar' => 'bg-orange-500'],
            'pink' => ['bg' => 'bg-pink-500',   'badge' => 'bg-pink-100 text-pink-800',   'bar' => 'bg-pink-500'],
            'indigo' => ['bg' => 'bg-indigo-500', 'badge' => 'bg-indigo-100 text-indigo-800', 'bar' => 'bg-indigo-500'],
            default => ['bg' => 'bg-gray-500',   'badge' => 'bg-gray-100 text-gray-800',   'bar' => 'bg-gray-500'],
        };
    }
}
