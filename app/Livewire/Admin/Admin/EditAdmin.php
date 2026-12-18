<?php

namespace App\Livewire\Admin\Admin;

use App\Models\Role;
use App\Models\User;
use App\Support\Params;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Modifier un administrateur'])]
class EditAdmin extends Component
{
    public $userId;

    public $nom;

    public $prenom;

    public $email;

    public $phone;

    public $password;

    public $password_confirmation;

    public $role;

    public $is_active;

    public function mount($id)
    {
        $currentUser = auth()->user();

        if (! (Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) && ! $currentUser->isSuperAdmin()) {
            session()->flash('error', 'Only super admins can edit users.');

            return redirect()->route('admin.users.index');
        }

        $user = User::findOrFail($id);
        $this->userId = $user->id;
        $this->nom = $user->nom;
        $this->prenom = $user->prenom;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->role = $user->role;
        $this->is_active = $user->is_active ?? true;
    }

    protected function rules()
    {
        $rules = [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$this->userId,
            'phone' => 'nullable|string|max:20',
            'role' => ['required', 'string', 'in:'.implode(',', Role::pluck('name')->toArray())],
            'is_active' => 'boolean',
        ];

        if ($this->password || $this->password_confirmation) {
            $rules['password'] = 'required|string|min:'.Params::int('general.security.password_min_length', 6).'|confirmed';
        }

        return $rules;
    }

    public function updateUser()
    {
        $currentUser = auth()->user();

        if (! (Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) && ! $currentUser->isSuperAdmin()) {
            session()->flash('error', 'Only super admins can edit users.');

            return redirect()->route('admin.users.index');
        }

        $this->validate();

        $user = User::findOrFail($this->userId);

        $data = [
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'role' => $this->role,
            'is_active' => $this->is_active,
        ];

        if ($this->password) {
            $data['password'] = Hash::make($this->password);
        }

        $user->update($data);
        $user->syncRoleNames([$this->role]);

        session()->flash('success', 'User updated successfully!');

        return redirect()->route('admin.users.show', $user->id);
    }

    public function render()
    {
        return view('livewire.admin.admin.edit-admin');
    }
}
