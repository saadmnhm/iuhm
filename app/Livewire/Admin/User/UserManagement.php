<?php

namespace App\Livewire\Admin\User;

use App\Models\Role;
use App\Models\User;
use App\Models\Candidat;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\AdminActivityLog;
use Illuminate\Support\Str;

class UserManagement extends Component
{
    use WithPagination;

    public ?int $currentUserId = null;
    public string $currentUserRole = '';
    public string $adminSearch = '';
    public string $adminRoleFilter = 'all';
    public string $candidatSearch = '';
    public string $candidatStatusFilter = 'all';
    // Audit logs tab (users module only)
    public string $logsSearch = '';
    public string $logsActionFilter = 'all';
    public string $logsDateFrom = '';
    public string $logsDateTo = '';
    public $showDeleteModal = false;
    
    public $userTypeCreate = 'admin'; // 'admin' or 'candidat'
    public $editingUserType = null; // 'admin' or 'candidat' when editing
    public $isEditingUser = false; // True when editing, false when creating
    public $userId;
    public $editId = null; // ID of user being edited
    public $nom = ''; // For candidat
    public $prenom = ''; // For candidat
    public $email;
    public $password;
    public $password_confirmation = '';
    public $phone = '';
    public $role = 'admin';
    public $is_active = true;
    public $selectedUser = null;
    public array $allRoles = [];
    public array $statistics = [];
    public array $stat_section = [];
    public bool $usersHasPhoneColumn = false;
    
    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->loadSharedData();
    }

    private function loadSharedData(): void
    {
        $currentUser = Auth::user();

        $this->currentUserId = Auth::id();
        $this->currentUserRole = $currentUser?->role ?? '';
        $this->usersHasPhoneColumn = Schema::hasColumn('users', 'phone');

        $this->allRoles = Role::orderByDesc('is_system')
            ->orderBy('label')
            ->get(['name', 'label', 'color', 'is_system'])
            ->map(fn (Role $role) => [
                'name' => $role->name,
                'label' => $role->label,
                'color' => $role->color,
                'is_system' => (bool) $role->is_system,
            ])
            ->all();

        $this->refreshStatistics();
    }

    private function refreshStatistics(): void
    {
        $this->statistics = [
            'total_users' => User::count() + Candidat::count(),
            'admins' => User::count(),
            'total_candidats' => Candidat::count(),
        ];

        $this->stat_section = [
            [
                'label' => 'Total Utilisateurs',
                'value' => $this->statistics['total_users'],
                'icon' => 'ri-group-line',
            ],
            [
                'label' => 'Admins',
                'value' => $this->statistics['admins'],
                'icon' => 'ri-building-line',
            ],
            [
                'label' => 'Candidats',
                'value' => $this->statistics['total_candidats'],
                'icon' => 'ri-user-community-line',
            ],
        ];
    }


        public function openDeleteModal($userId)
        {
            $currentUser = Auth::user();

            if (!(Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) && !$currentUser->isSuperAdmin()) {
                session()->flash('error', 'Only super admins can delete users.');
                return;
            }

            if ($userId == Auth::id()) {
                session()->flash('error', 'You cannot delete yourself.');
                return;
            }

            $this->userId = $userId;
            $this->selectedUser = User::find($userId);
            $this->showDeleteModal = true;
        }

        public function deleteUser()
        {
            $currentUser = Auth::user();

            if (!(Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) && !$currentUser->isSuperAdmin()) {
                session()->flash('error', 'Only super admins can delete users.');
                return;
            }

            if ($this->userId == Auth::id()) {
                session()->flash('error', 'You cannot delete yourself.');
                return;
            }

            $user = User::findOrFail($this->userId);
            $user->delete();

            AdminActivityLog::log(
                'user_deleted',
                "Deleted user: {$user->nom} {$user->prenom} ({$user->email})",
                User::class,
                $user->id
            );

            $this->showDeleteModal = false;
            $this->selectedUser = null;
            session()->flash('success', 'User deleted successfully!');
            $this->userId = null;
            $this->refreshStatistics();
        }

        private function resetUiState(): void
        {
            $this->showDeleteModal = false;
            $this->isEditingUser = false;
            $this->editingUserType = null;
            $this->userTypeCreate = 'admin';
            $this->selectedUser = null;
            $this->resetFormFields();
            $this->userId = null;
        }

        public function updatingAdminSearch(): void
        {
            $this->resetPage('adminsPage');
        }

        public function updatingAdminRoleFilter(): void
        {
            $this->resetPage('adminsPage');
        }

        public function updatingCandidatSearch(): void
        {
            $this->resetPage('candidatsPage');
        }

        public function updatingCandidatStatusFilter(): void
        {
            $this->resetPage('candidatsPage');
        }

        public function updatingLogsSearch(): void
        {
            $this->resetPage('logsPage');
        }

        public function updatingLogsActionFilter(): void
        {
            $this->resetPage('logsPage');
        }

        public function updatingLogsDateFrom(): void
        {
            $this->resetPage('logsPage');
        }

        public function updatingLogsDateTo(): void
        {
            $this->resetPage('logsPage');
        }

        /**
         * Audit logs scoped to the users module (centralized audit_logs,
         * falling back to the legacy admin_activity_logs table).
         */
        private function usersAuditLogsQuery()
        {
            if (\App\Models\AuditLog::available()) {
                $query = \App\Models\AuditLog::with('user')
                    ->where(function ($q) {
                        $q->where('module', 'users')
                            ->orWhere('subject_type', User::class);
                    })
                    ->latest();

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
                            ->orWhereHas('user', fn ($u) => $u->where('nom', 'like', "%{$search}%")
                                ->orWhere('prenom', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%"));
                    });
                }

                return $query;
            }

            return AdminActivityLog::with('user')
                ->where('subject_type', User::class)
                ->latest();
        }

        public function closeCreateModal(): void
        {
            $this->dispatch('user-modal-close');
            $this->resetUiState();
        }

        private function resetFormFields(): void
        {
            $this->nom = '';
            $this->prenom = '';
            $this->email = '';
            $this->password = '';
            $this->password_confirmation = '';
            $this->phone = '';
            $this->role = 'admin';
            $this->is_active = true;
            $this->editId = null;
        }

        public function createUser(): void
        {
            if ($this->editId !== null) {
                $this->updateUser();
            } else {
                if ($this->userTypeCreate === 'admin') {
                    $this->createAdminUser();
                } else {
                    $this->createCandidatUser();
                }
            }
        }

        public function submitUser(array $data): void
        {
            $this->resetErrorBag();

            $this->editId = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;
            $this->isEditingUser = $this->editId !== null;

            $userType = (string) ($data['userType'] ?? 'admin');
            if (!in_array($userType, ['admin', 'candidat'], true)) {
                $userType = 'admin';
            }

            $this->editingUserType = $this->isEditingUser ? $userType : null;
            $this->userTypeCreate = $this->isEditingUser ? 'admin' : $userType;

            $this->nom = (string) ($data['nom'] ?? '');
            $this->prenom = (string) ($data['prenom'] ?? '');
            $this->email = (string) ($data['email'] ?? '');
            $this->phone = (string) ($data['phone'] ?? '');
            $this->role = (string) ($data['role'] ?? 'admin');
            $this->password = (string) ($data['password'] ?? '');
            $this->password_confirmation = (string) ($data['password_confirmation'] ?? '');
            $this->is_active = (bool) ($data['is_active'] ?? true);

            $this->createUser();
        }

        private function updateUser(): void
        {
            if ($this->editingUserType === 'admin') {
                $this->updateAdminUser();
            } else {
                $this->updateCandidatUser();
            }
        }

        private function updateAdminUser(): void
        {
            $rules = [
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $this->editId,
                'phone' => [ 'required', 'string', 'regex:/^(?:\+212|0)([5-7])[0-9]{8}$/', ],
                'role' => 'required|exists:roles,name',
                'is_active' => 'sometimes|boolean',
            ];

            if ($this->usersHasPhoneColumn) {
                $rules['phone'] = 'nullable|string|max:20';
            }

            $validated = $this->validate($rules);

            try {
                $user = User::findOrFail($this->editId);
                $payload = [
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'role' => $validated['role'],
                    'is_active' => (bool) $this->is_active,
                ];

                if ($this->usersHasPhoneColumn) {
                    $payload['phone'] = $validated['phone'] ?? $user->phone;
                }

                $user->update($payload);

                if ($this->password) {
                    $user->update(['password' => Hash::make($this->password)]);
                }

                AdminActivityLog::log(
                    'user_updated',
                    "Updated user: {$user->nom} {$user->prenom} ({$user->email})",
                    User::class,
                    $user->id
                );

                session()->flash('success', 'Admin mise à jour avec succès.');
                $this->closeCreateModal();
                $this->refreshStatistics();
            } catch (\Exception $e) {
                session()->flash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
            }
        }

        private function updateCandidatUser(): void
        {
            $validated = $this->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|email|unique:candidat,email,' . $this->editId,
                'phone' => [ 'required', 'string', 'regex:/^(?:\+212|0)([5-7])[0-9]{8}$/', ],
                'is_active' => 'sometimes|boolean',
            ]);

            try {
                $candidat = Candidat::findOrFail($this->editId);
                $candidat->update([
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'is_active' => (bool) $this->is_active,
                ]);

                if ($this->password) {
                    $candidat->update(['password' => Hash::make($this->password)]);
                }

                session()->flash('success', 'Bénéficiaire mise à jour avec succès.');
                $this->closeCreateModal();
                $this->refreshStatistics();
            } catch (\Exception $e) {
                session()->flash('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
            }
        }

        private function createAdminUser(): void
        {
            $validated = $this->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'nullable|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|min:' . \App\Support\Params::int('general.security.password_min_length', 6) . '|confirmed',
                'role' => 'required|exists:roles,name',
                'phone' => [ 'required', 'string', 'regex:/^(?:\+212|0)([5-7])[0-9]{8}$/', ],
            ]);

            try {
                User::create([
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => Hash::make($validated['password']),
                    'role' => $validated['role'],
                        'is_active' => (bool) $this->is_active,
                ]);

                session()->flash('success', 'Admin créé avec succès.');
                $this->closeCreateModal();
                $this->refreshStatistics();
            } catch (\Exception $e) {
                session()->flash('error', 'Erreur lors de la création: ' . $e->getMessage());
            }
        }

        private function createCandidatUser(): void
        {
            $validated = $this->validate([
                'nom' => 'required|string|max:255',
                'prenom' => 'required|string|max:255',
                'email' => 'required|email|unique:candidat,email',
                'phone' => [ 'required', 'string', 'regex:/^(?:\+212|0)([5-7])[0-9]{8}$/', ],
                'password' => 'required|string|min:' . \App\Support\Params::int('general.security.password_min_length', 6) . '|confirmed',
            ]);

            try {
                $login = $this->generateCandidateLogin($validated['email']);

                Candidat::create([
                    'login' => $login,
                    'nom' => $validated['nom'],
                    'prenom' => $validated['prenom'],
                    'email' => $validated['email'],
                    'phone' => $validated['phone'],
                    'password' => Hash::make($validated['password']),
                    'is_active' => (bool) $this->is_active,
                ]);

                session()->flash('success', 'Bénéficiaire créé avec succès.');
                $this->closeCreateModal();
                $this->refreshStatistics();
            } catch (\Exception $e) {
                session()->flash('error', 'Erreur lors de la création: ' . $e->getMessage());
            }
        }

        private function generateCandidateLogin(string $email): string
        {
            $baseLogin = Str::slug(Str::before($email, '@')) ?: 'candidate';
            $login = $baseLogin;
            $suffix = 1;

            while (Candidat::where('login', $login)->exists()) {
                $login = $baseLogin . '-' . $suffix;
                $suffix++;
            }

            return $login;
        }

    public function render()
    {
            $queryAdmin = User::query()
                ->where('id', '!=', $this->currentUserId);

            if ($this->adminSearch !== '') {
                $queryAdmin->where(function ($q) {
                                        $q->where('nom', 'like', '%' . $this->adminSearch . '%')
                                            ->orWhere('prenom', 'like', '%' . $this->adminSearch . '%')
                                            ->orWhere('phone', 'like', '%' . $this->adminSearch . '%')
                                            ->orWhere('email', 'like', '%' . $this->adminSearch . '%');
                });
            }

            if ($this->adminRoleFilter !== 'all') {
                $queryAdmin->where('role', $this->adminRoleFilter);
            }

            $users = $queryAdmin
                ->select(['id', 'nom', 'prenom', 'email', 'phone', 'role', 'is_active', 'created_at', 'updated_at'])
                ->orderBy('id')
                ->paginate(\App\Support\Params::perPage('compact', 10), ['*'], 'adminsPage');

            $queryCandidat = Candidat::query();

            if ($this->candidatSearch !== '') {
                $queryCandidat->where(function ($q) {
                    $q->where('nom', 'like', '%' . $this->candidatSearch . '%')
                      ->orWhere('prenom', 'like', '%' . $this->candidatSearch . '%')
                      ->orWhere('email', 'like', '%' . $this->candidatSearch . '%')
                      ->orWhere('phone', 'like', '%' . $this->candidatSearch . '%');
                });
            }

            if ($this->candidatStatusFilter !== 'all') {
                $queryCandidat->where('is_active', $this->candidatStatusFilter === 'active');
            }

            $candidat = $queryCandidat
                ->select(['id', 'nom', 'prenom', 'email', 'phone', 'matricule', 'is_active', 'created_at', 'updated_at'])
                ->orderBy('id')
                ->paginate(\App\Support\Params::perPage('compact', 10), ['*'], 'candidatsPage');

            $logsQuery = $this->usersAuditLogsQuery();
            $logActions = (clone $logsQuery)->distinct()->pluck('action');
            $logs = $logsQuery->paginate(\App\Support\Params::perPage('compact', 10), ['*'], 'logsPage');

        return view('livewire.admin.users.user-management', [
            'users'      => $users,
                'statistics' => $this->statistics,
                'allRoles'   => $this->allRoles,
                'stat_section' => $this->stat_section,
            'candidat' => $candidat,
            'logs' => $logs,
            'logActions' => $logActions,
        ])->layout('layouts.admin', ['header' => 'Admin Management']);
    }
}
