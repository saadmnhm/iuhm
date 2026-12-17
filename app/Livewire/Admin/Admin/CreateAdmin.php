<?php

namespace App\Livewire\Admin\Admin;

use App\Models\Role;
use App\Models\User;
use App\Support\Params;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Créer un administrateur'])]
class CreateAdmin extends Component
{
    public $nom;

    public $prenom;

    public $email;

    public $phone;

    public $password;

    public $password_confirmation;

    public $role = 'admin';

    public $is_active = true;

    protected function rules()
    {
        return [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|min:'.Params::int('general.security.password_min_length', 6).'|confirmed',
            'role' => ['required', 'string', 'in:'.implode(',', Role::pluck('name')->toArray())],
            'is_active' => 'boolean',
        ];
    }

    public function createUser()
    {
        $currentUser = auth()->user();

        if (Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) {
            // Whitelisted dev-access roles may manage users while the lock is active.
        } elseif (! $currentUser->isSuperAdmin() && ! $currentUser->isAdmin()) {
            session()->flash('error', 'You do not have permission to create users.');

            return redirect()->route('admin.users.index');
        }

        $this->validate();

        $user = User::create([
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'password' => Hash::make($this->password),
            'role' => $this->role,
            'is_active' => $this->is_active,
        ]);

        session()->flash('success', 'User created successfully!');

        return redirect()->route('admin.users.show', $user->id);
    }

    public function render()
    {
        return view('livewire.admin.admin.create-admin');
    }
}
