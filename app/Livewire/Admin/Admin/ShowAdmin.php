<?php

namespace App\Livewire\Admin\Admin;

use App\Models\Role;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Détails de l\'administrateur'])]
class ShowAdmin extends Component
{
    public $user;

    public function mount($id)
    {
        $this->user = User::findOrFail($id);
    }

    public function toggleStatus()
    {
        $currentUser = auth()->user();

        if (! (Role::isDevelopmentAccessLocked() && Role::canBypassDevelopmentLock($currentUser->role)) && ! $currentUser->isSuperAdmin()) {
            session()->flash('error', 'Only super admins can change user status.');

            return;
        }

        if ($this->user->id === auth()->id()) {
            session()->flash('error', 'You cannot disable your own account.');

            return;
        }

        $this->user->update([
            'is_active' => ! $this->user->is_active,
        ]);

        session()->flash('success', 'User status updated successfully!');
    }

    public function render()
    {
        return view('livewire.admin.users.show-user');
    }
}
