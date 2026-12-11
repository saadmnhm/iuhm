<?php

namespace App\Livewire\Admin\User;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AdminActivityLog;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Dedicated page to assign one or more roles to a staff user.
 * The first selected role also becomes the legacy users.role (primary role).
 */
class UserRoleAssignment extends Component
{
    use ChecksPermissions;

    public int $userId;

    public ?User $targetUser = null;

    public array $selectedRoles = [];

    public string $primaryRole = '';

    public function mount($id): void
    {
        $this->ensureCan('users', 'assign');
        $this->userId = (int) $id;
        $this->targetUser = User::findOrFail($this->userId);
        $this->selectedRoles = $this->targetUser->roleNames();
        $this->primaryRole = $this->targetUser->role ?? ($this->selectedRoles[0] ?? '');
    }

    public function updatedSelectedRoles(): void
    {
        if ($this->selectedRoles === []) {
            $this->primaryRole = '';
        } elseif (! in_array($this->primaryRole, $this->selectedRoles, true)) {
            $this->primaryRole = $this->selectedRoles[0];
        }
    }

    public function save()
    {
        $this->ensureCan('users', 'assign');

        $this->validate([
            'selectedRoles' => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['string', 'exists:roles,name'],
            'primaryRole' => ['required', 'string', 'in:'.implode(',', $this->selectedRoles ?: ['__none__'])],
        ], [
            'selectedRoles.required' => 'Sélectionnez au moins un rôle.',
            'primaryRole.in' => 'Le rôle principal doit faire partie des rôles sélectionnés.',
        ]);

        // Primary role first so syncRoleNames() records it as users.role.
        $ordered = array_values(array_unique(array_merge(
            [$this->primaryRole],
            array_diff($this->selectedRoles, [$this->primaryRole])
        )));

        $previous = $this->targetUser->roleNames();
        $this->targetUser->syncRoleNames($ordered);

        AuditLog::record('assign', "Rôles assignés à {$this->targetUser->name} ({$this->targetUser->email})", [
            'module' => 'users',
            'category' => 'comptes',
            'subject' => $this->targetUser,
            'old_values' => ['roles' => $previous],
            'new_values' => ['roles' => $ordered, 'primary_role' => $this->primaryRole],
        ]);
        AdminActivityLog::log('user_roles_updated', "Rôles mis à jour pour {$this->targetUser->email} : ".implode(', ', $ordered), User::class, $this->targetUser->id);

        session()->flash('success', 'Rôles enregistrés avec succès.');

        return redirect()->route('admin.users.show', $this->targetUser->id);
    }

    public function render(): View
    {
        $roles = Role::orderByDesc('is_system')->orderBy('label')->withCount('permissions')->get();

        return view('livewire.admin.users.user-role-assignment', [
            'roles' => $roles,
            'user' => $this->targetUser,
        ])->layout('layouts.admin', ['header' => 'Attribution des rôles']);
    }
}
