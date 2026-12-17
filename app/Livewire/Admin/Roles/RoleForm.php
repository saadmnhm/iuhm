<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AdminActivityLog;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Dedicated create/edit page for a role (replaces the former modal wizard).
 * Permissions are organized Module → Category → Actions, with per-module
 * scope restrictions and an optional parent role for inheritance.
 */
class RoleForm extends Component
{
    use ChecksPermissions;

    public ?int $roleId = null;

    public bool $isEdit = false;

    public bool $isSystem = false;

    public string $roleName = '';

    public string $roleLabel = '';

    public string $roleColor = 'blue';

    public bool $canAccessAdmin = true;

    public string $parentRoleName = '';

    /** Selected permission ids: "module.category.action" */
    public array $selected = [];

    /** Per-module scope: module => ['type' => '', 'value' => ''] */
    public array $scopes = [];

    public array $colors = ['blue', 'green', 'red', 'yellow', 'purple', 'orange', 'pink', 'indigo', 'gray'];

    public function mount($id = null): void
    {
        if ($id === null || $id === 'new') {
            $this->isEdit = false;
            $this->ensureCan('gestion_roles', 'add');

            return;
        }

        $this->ensureCan('gestion_roles', 'edit');
        $role = Role::with('permissions')->findOrFail($id);
        $this->roleId = $role->id;
        $this->isEdit = true;
        $this->isSystem = $role->is_system;
        $this->roleName = $role->name;
        $this->roleLabel = $role->label;
        $this->roleColor = $role->color ?: 'blue';
        $this->canAccessAdmin = (bool) $role->can_access_admin;
        $this->parentRoleName = (string) ($role->parent_role_name ?? '');

        $definitions = config('modules.definitions', []);
        foreach ($role->permissions as $permission) {
            $module = $permission->module_key;
            if (empty($permission->action) && empty($permission->category)) {
                // Legacy wildcard: expand to every action so the UI shows the full grant.
                $description = PermissionCatalog::describeModule($module, $definitions[$module] ?? ['label' => $module]);
                $this->selected = array_merge(
                    $this->selected,
                    PermissionCatalog::permissionIdsForModule($module, $description)
                );
            } else {
                $this->selected[] = "{$module}.{$permission->category}.{$permission->action}";
            }
            if (! empty($permission->scope_type) && ! isset($this->scopes[$module])) {
                $this->scopes[$module] = ['type' => $permission->scope_type, 'value' => $permission->scope_value ?? ''];
            }
        }
        $this->selected = array_values(array_unique($this->selected));
    }

    // ─── Bulk selection ───────────────────────────────────────────────────────

    public function selectAll(bool $on): void
    {
        $this->selected = $on ? $this->allPermissionIds() : [];
    }

    public function selectModule(string $module, bool $on): void
    {
        $description = PermissionCatalog::describeModule($module, config("modules.definitions.{$module}", ['label' => $module]));
        $ids = PermissionCatalog::permissionIdsForModule($module, $description);
        $this->selected = $on
            ? array_values(array_unique(array_merge($this->selected, $ids)))
            : array_values(array_diff($this->selected, $ids));
    }

    public function selectCategory(string $module, string $category, bool $on): void
    {
        $description = PermissionCatalog::describeModule($module, config("modules.definitions.{$module}", ['label' => $module]));
        $ids = array_map(
            fn ($action) => "{$module}.{$category}.{$action}",
            array_keys($description['categories'][$category]['actions'] ?? [])
        );
        $this->selected = $on
            ? array_values(array_unique(array_merge($this->selected, $ids)))
            : array_values(array_diff($this->selected, $ids));
    }

    protected function allPermissionIds(): array
    {
        $ids = [];
        foreach (PermissionCatalog::grouped() as $modules) {
            foreach ($modules as $moduleKey => $description) {
                $ids = array_merge($ids, PermissionCatalog::permissionIdsForModule($moduleKey, $description));
            }
        }

        return $ids;
    }

    // ─── Save ─────────────────────────────────────────────────────────────────

    public function save()
    {
        $this->ensureCan('gestion_roles', $this->isEdit ? 'edit' : 'add');

        $this->validate([
            'roleLabel' => ['required', 'string', 'min:3', 'max:100'],
            'roleColor' => ['required', 'in:'.implode(',', $this->colors)],
            'canAccessAdmin' => ['boolean'],
            'parentRoleName' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if ($value === '') {
                    return;
                }
                if ($value === $this->roleName) {
                    $fail('Un rôle ne peut pas hériter de lui-même.');
                }
                if (! Role::where('name', $value)->exists()) {
                    $fail('Rôle parent introuvable.');
                }
            }],
            'selected' => ['array'],
            'selected.*' => ['string'],
        ]);

        foreach ($this->scopes as $module => $scope) {
            if (! empty($scope['type'] ?? null)) {
                if (! isset(PermissionCatalog::SCOPES[$scope['type']])) {
                    $this->addError("scopes.{$module}.type", 'Type de restriction invalide.');
                } elseif (trim($scope['value'] ?? '') === '') {
                    $this->addError("scopes.{$module}.value", 'La valeur de restriction est requise.');
                }
            }
        }
        if ($this->getErrorBag()->isNotEmpty()) {
            return null;
        }

        $savedRole = null;
        $action = $this->isEdit ? 'update' : 'create';
        $previousPermissionIds = [];
        $addedPermissions = [];
        $removedPermissions = [];
        $oldRoleValues = [];
        $selectedPermissions = array_values(array_unique($this->selected));

        // One summary audit entry for the whole save. Without this, the observer
        // would log the role update and one row per rewritten permission.
        AuditLog::withoutRecording(function () use (
            &$savedRole,
            &$previousPermissionIds,
            &$addedPermissions,
            &$removedPermissions,
            &$oldRoleValues,
            $selectedPermissions
        ) {
            DB::transaction(function () use (
                &$savedRole,
                &$previousPermissionIds,
                &$addedPermissions,
                &$removedPermissions,
                &$oldRoleValues,
                $selectedPermissions
            ) {
                if ($this->isEdit) {
                    $role = Role::with('permissions')->findOrFail($this->roleId);
                    $previousPermissionIds = $this->permissionIdsForRole($role);
                    $oldRoleValues = [
                        'label' => $role->label,
                        'color' => $role->color,
                        'can_access_admin' => (bool) $role->can_access_admin,
                        'parent_role_name' => $role->parent_role_name,
                    ];
                    $previousName = $role->name;
                    $data = [
                        'label' => $this->roleLabel,
                        'color' => $this->roleColor,
                        'can_access_admin' => $this->canAccessAdmin,
                        'parent_role_name' => $this->parentRoleName !== '' ? $this->parentRoleName : null,
                    ];

                    if (! $role->is_system) {
                        $data['name'] = $this->technicalName();
                    }
                    $role->update($data);

                    if (! $role->is_system && $previousName !== $role->name) {
                        $newName = $role->name;
                        RolePermission::withTrashed()->where('role_name', $previousName)->update(['role_name' => $newName]);
                        // Fix former orphan bug: propagate the rename everywhere the string is used.
                        if (Schema::hasTable('user_roles')) {
                            DB::table('user_roles')->where('role_name', $previousName)->update(['role_name' => $newName]);
                        }
                        DB::table('users')->where('role', $previousName)->update(['role' => $newName]);
                        DB::table('roles')->where('parent_role_name', $previousName)->update(['parent_role_name' => $newName]);
                        Role::clearPermissionCache($previousName);
                    }

                    RolePermission::withTrashed()->where('role_name', $role->name)->forceDelete();
                    $savedRole = $role;
                } else {
                    $savedRole = Role::create([
                        'name' => $this->technicalName(),
                        'label' => $this->roleLabel,
                        'color' => $this->roleColor,
                        'can_access_admin' => $this->canAccessAdmin,
                        'parent_role_name' => $this->parentRoleName !== '' ? $this->parentRoleName : null,
                        'is_system' => false,
                    ]);

                    // Clear any orphaned permission rows left over for this name.
                    RolePermission::withTrashed()->where('role_name', $savedRole->name)->forceDelete();
                }

                foreach ($selectedPermissions as $permissionId) {
                    $parts = explode('.', $permissionId, 3);
                    if (count($parts) !== 3) {
                        continue;
                    }
                    [$module, $category, $permissionAction] = $parts;
                    $scope = $this->scopes[$module] ?? ['type' => '', 'value' => ''];
                    RolePermission::create([
                        'role_name' => $savedRole->name,
                        'module_key' => $module,
                        'category' => $category,
                        'action' => $permissionAction,
                        'scope_type' => ! empty($scope['type']) ? $scope['type'] : null,
                        'scope_value' => ! empty($scope['type']) ? trim($scope['value'] ?? '') : null,
                    ]);
                }

                $addedPermissions = array_values(array_diff($selectedPermissions, $previousPermissionIds));
                $removedPermissions = array_values(array_diff($previousPermissionIds, $selectedPermissions));

                Role::clearPermissionCache($savedRole->name);
            });
        });

        $newRoleValues = [
            'label' => $savedRole->label,
            'color' => $savedRole->color,
            'can_access_admin' => (bool) $savedRole->can_access_admin,
            'parent_role_name' => $savedRole->parent_role_name,
        ];

        $description = $this->isEdit
            ? "Rôle modifié : {$savedRole->label} ({$savedRole->name})"
            : "Nouveau rôle créé : {$savedRole->label} ({$savedRole->name})";

        if ($this->isEdit) {
            $summary = [];
            if ($addedPermissions !== []) {
                $summary[] = count($addedPermissions).' permission(s) ajoutée(s)';
            }
            if ($removedPermissions !== []) {
                $summary[] = count($removedPermissions).' permission(s) retirée(s)';
            }
            if ($summary !== []) {
                $description .= ' — '.implode(', ', $summary);
            }
        } else {
            $description .= ' — '.count($selectedPermissions).' permission(s)';
        }

        if ($this->isEdit) {
            $oldValues = [];
            $newValues = [];
            foreach ($oldRoleValues as $field => $value) {
                if (($newRoleValues[$field] ?? null) != $value) {
                    $oldValues[$field] = $value;
                    $newValues[$field] = $newRoleValues[$field] ?? null;
                }
            }
            if ($removedPermissions !== []) {
                $oldValues['permissions_removed'] = $removedPermissions;
            }
            if ($addedPermissions !== []) {
                $newValues['permissions_added'] = $addedPermissions;
            }
            $newValues['permissions_total'] = count($selectedPermissions);
        } else {
            $oldValues = null;
            $newValues = array_merge($newRoleValues, ['permissions_total' => count($selectedPermissions)]);
        }

        AuditLog::record($action, $description, [
            'module' => 'gestion_roles',
            'category' => 'roles',
            'subject' => $savedRole,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues,
        ]);

        // Keep the legacy activity feed in sync without dual-writing a second
        // audit row (the summary above already covers this save).
        AuditLog::withoutRecording(function () use ($description, $savedRole) {
            AdminActivityLog::log(
                $this->isEdit ? 'role_updated' : 'role_created',
                $description,
                Role::class,
                $savedRole->id
            );
        });

        session()->flash('success', 'Rôle enregistré avec succès.');

        return redirect()->route('admin.roles.index');
    }

    protected function permissionIdsForRole(Role $role): array
    {
        $definitions = config('modules.definitions', []);
        $ids = [];

        foreach ($role->permissions as $permission) {
            $module = $permission->module_key;
            if (empty($permission->action) && empty($permission->category)) {
                // Legacy wildcard row: expand it so the diff compares like with like.
                $description = PermissionCatalog::describeModule($module, $definitions[$module] ?? ['label' => $module]);
                $ids = array_merge($ids, PermissionCatalog::permissionIdsForModule($module, $description));
            } else {
                $ids[] = "{$module}.{$permission->category}.{$permission->action}";
            }
        }

        return array_values(array_unique($ids));
    }

    protected function technicalName(): string
    {
        if ($this->isEdit && $this->isSystem) {
            return $this->roleName;
        }
        $base = Str::slug($this->roleLabel, '_') ?: 'role';
        $name = $base;
        $i = 1;
        while (Role::withTrashed()
            ->where('name', $name)
            ->when($this->roleId, fn ($q) => $q->where('id', '!=', $this->roleId))
            ->exists()) {
            $name = $base.'_'.$i++;
        }

        return $name;
    }

    public function render(): View
    {
        $assignedUsersCount = 0;
        if ($this->isEdit) {
            $assignedUsersCount = User::where('role', $this->roleName)->count();
            try {
                if (Schema::hasTable('user_roles')) {
                    $assignedUsersCount = max($assignedUsersCount, (int) DB::table('user_roles')->where('role_name', $this->roleName)->count());
                }
            } catch (\Throwable) {
            }
        }

        return view('livewire.admin.roles.role-form', [
            'grouped' => PermissionCatalog::grouped(),
            'allRoles' => Role::orderBy('label')->get(['id', 'name', 'label']),
            'assignedUsersCount' => $assignedUsersCount,
            'scopeTypes' => PermissionCatalog::SCOPES,
        ])->layout('layouts.admin', ['header' => $this->isEdit ? 'Modifier le rôle' : 'Créer un rôle']);
    }
}
