<?php

namespace App\Livewire\Admin\Profile;

use App\Models\User;
use App\Support\Params;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin', ['header' => 'Mon Profil'])]
class MyProfile extends Component
{
    use WithFileUploads;

    public $editing = false;

    public $nom;

    public $prenom;

    public $email;

    public $phone;

    public $avatar;

    public $existingAvatar;

    public $currentPassword;

    public $newPassword;

    public $newPasswordConfirmation;

    public function mount(): void
    {
        $user = User::findOrFail(Auth::id());

        $this->nom = $user->nom;
        $this->prenom = $user->prenom;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->existingAvatar = $user->avatar ?? null;
    }

    protected function rules(): array
    {
        return [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.Auth::id(),
            'phone' => 'nullable|string|max:20',
            'avatar' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:'.Params::int('documents.upload.profile_max_kb', 5120),
            'currentPassword' => 'required_with:newPassword',
            'newPassword' => 'nullable|min:'.Params::int('general.security.password_min_length', 6).'|confirmed',
        ];
    }

    public function edit(): void
    {
        $this->editing = true;
    }

    public function cancel(): void
    {
        $this->editing = false;
        $this->reset(['avatar', 'currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->resetErrorBag();
    }

    public function removeAvatar(): void
    {
        $user = User::findOrFail(Auth::id());

        if ($user->avatar && Storage::disk('uploads')->exists($user->avatar)) {
            Storage::disk('uploads')->delete($user->avatar);
        }

        $user->update(['avatar' => null]);

        $this->existingAvatar = null;
        $this->reset(['avatar']);
        $this->resetErrorBag();

        session()->flash('success', 'Photo de profil supprimée.');
    }

    public function updateProfile(): void
    {
        // The administrator ID always comes from the authenticated session,
        // never from user-submitted data.
        $user = User::findOrFail(Auth::id());

        $validated = $this->validate();

        $payload = [
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ];

        if ($this->avatar) {
            if ($user->avatar && Storage::disk('uploads')->exists($user->avatar)) {
                Storage::disk('uploads')->delete($user->avatar);
            }
            $payload['avatar'] = $this->avatar->store('admins/'.$user->id, 'uploads');
        }

        if ($this->newPassword) {
            $payload['password'] = Hash::make($this->newPassword);
        }

        $user->update($payload);

        $this->editing = false;
        $this->nom = $user->nom;
        $this->prenom = $user->prenom;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->existingAvatar = $user->avatar ?? null;
        $this->reset(['avatar', 'currentPassword', 'newPassword', 'newPasswordConfirmation']);
        $this->resetErrorBag();

        session()->flash('success', 'Profil mis à jour avec succès.');
    }

    public function render()
    {
        $user = User::findOrFail(Auth::id());

        return view('livewire.admin.profile.my-profile', [
            'user' => $user,
        ]);
    }
}
