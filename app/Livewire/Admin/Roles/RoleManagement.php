<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AdminActivityLog;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Support\Params;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Role list + centralized audit tab.
 * Create/edit happen on dedicated pages (RoleForm), not in a modal.
 */
class RoleManagement extends Component
{
    use ChecksPermissions;
    use WithPagination;

    public string $tab = 'roles';
    public string $logsSearch = '';
    public string $logsModuleFilter = 'all';
    public string $logsActionFilter = 'all';
    public string $logsDateFrom = '';
    public string $logsDateTo = '';

    public ?string $successMsg = null;
    public ?string $errorMsg = null;

    public function mount(): void
    {
        if (session('success')) {
            $this->successMsg = session('success');
        }
    }

    public function updatingLogsSearch(): void { $this->resetPage('logsPage'); }
    public function updatingLogsModuleFilter(): void { $this->resetPage('logsPage'); }
    public function updatingLogsActionFilter(): void { $this->resetPage('logsPage'); }
    public function updatingLogsDateFrom(): void { $this->resetPage('logsPage'); }
    public function updatingLogsDateTo(): void { $this->resetPage('logsPage'); }
    public function updatingTab(): void { $this->resetPage('rolesPage'); $this->resetPage('logsPage'); }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
    }

    public function deleteRole(int $id): void
    {
        $this->ensureCan('gestion_roles', 'delete');
        $this->successMsg = $this->errorMsg = null;

        $role = Role::findOrFail($id);

        if ($role->is_system) {
            $this->errorMsg = 'Impossible de supprimer un rôle système.';
            return;
        }

        $assigned = (int) DB::table('users')->where('role', $role->name)->count();
        if (\Illuminate\Support\Facades\Schema::hasTable('user_roles')) {
            $assigned = max($assigned, (int) DB::table('user_roles')->where('role_name', $role->name)->count());
        }
        if ($assigned > 0) {
            $this->errorMsg = "Ce rôle est assigné à {$assigned} utilisateur(s). Réassignez-les avant de le supprimer, ou désactivez-le via l'accès admin.";
            return;
        }

        $label = $role->label;
        $name = $role->name;
        RolePermission::withTrashed()->where('role_name', $name)->forceDelete();
        Role::clearPermissionCache($name);
        $role->delete();

        AuditLog::record('delete', "Rôle supprimé : {$label} ({$name})", [
            'module' => 'gestion_roles', 'category' => 'roles',
            'subject_type' => Role::class, 'subject_id' => $role->id,
        ]);
        AdminActivityLog::log('role_deleted', "Rôle supprimé: {$label}", Role::class, $role->id);
        $this->successMsg = "Rôle « {$label} » supprimé.";
    }

    public function render(): View
    {
        $roles = Role::withCount('permissions')
            ->with('permissions')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate(Params::perPage('compact', 10), ['*'], 'rolesPage');

        $logs = null;
        $actions = collect();
        $modules = collect();

        if ($this->tab === 'logs') {
            $perPage = Params::perPage('compact', 10);
            if (AuditLog::available()) {
                $query = AuditLog::with('user')->latest();
                if ($this->logsModuleFilter !== 'all') {
                    $query->where('module', $this->logsModuleFilter);
                }
                if ($this->logsActionFilter !== 'all') {
                    $query->where('action', $this->logsActionFilter);
                }
                if ($this->logsDateFrom !== '') {
                    $query->whereDate('created_at', '>=', $this->logsDateFrom);
                }
                if ($this->logsDateTo !== '') {
                    $query->whereDate('created_at', '<=', $this->logsDateTo);
                }
                if ($this->logsSearch !== '') {
                    $search = $this->logsSearch;
                    $query->where(function ($q) use ($search) {
                        $q->where('description', 'like', "%{$search}%")
                            ->orWhere('action', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($u) => $u->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                    });
                }
                $logs = $query->paginate($perPage, ['*'], 'logsPage');
                $actions = AuditLog::whereNotNull('action')->distinct()->pluck('action');
                $modules = AuditLog::whereNotNull('module')->distinct()->pluck('module');
            } else {
                $logs = AdminActivityLog::with('user')->latest()->paginate($perPage, ['*'], 'logsPage');
                $actions = AdminActivityLog::select('action')->groupBy('action')->pluck('action');
            }
        }

        return view('livewire.admin.roles.role-management', [
            'roles' => $roles,
            'logs' => $logs,
            'actions' => $actions,
            'modules' => $modules,
            'allModules' => config('modules.definitions', []),
            'canCreate' => auth()->user()?->canAccessModule('gestion_roles', 'add') ?? false,
            'canEdit' => auth()->user()?->canAccessModule('gestion_roles', 'edit') ?? false,
            'canDelete' => auth()->user()?->canAccessModule('gestion_roles', 'delete') ?? false,
        ])->layout('layouts.admin', ['header' => 'Gestion des Rôles']);
    }
}
