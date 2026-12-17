<?php

namespace App\Livewire\Admin\Candidat;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\Candidat;
use App\Support\Params;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Créer un bénéficiaire'])]
class CreateCandidat extends Component
{
    use ChecksPermissions;

    public $nom = '';

    public $prenom = '';

    public $email = '';

    public $phone = '';

    public $matricule = '';

    public $password = '';

    public $password_confirmation = '';

    public $is_active = true;

    protected function rules(): array
    {
        return [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:candidat,email',
            'phone' => 'nullable|string|max:255',
            'matricule' => 'nullable|string|max:50|unique:candidat,matricule',
            'password' => 'required|min:'.Params::int('general.security.password_min_length', 6).'|confirmed',
            'is_active' => 'boolean',
        ];
    }

    public function createCandidat()
    {
        if (! $this->canModuleAction('candidats', 'edit')) {
            session()->flash('error', "Vous n'avez pas la permission d'ajouter des bénéficiaires.");

            return redirect()->route('admin.users.index');
        }

        $this->validate();

        $base = Str::slug(Str::before((string) $this->email, '@'));
        $login = Candidat::generateUniqueLogin($base !== '' ? $base : 'candidat');

        $candidat = Candidat::create([
            'login' => $login,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'email' => $this->email,
            'phone' => $this->phone ?: null,
            'matricule' => $this->matricule ?: null,
            'password' => Hash::make($this->password),
            'is_active' => (bool) $this->is_active,
        ]);

        session()->flash('success', 'Bénéficiaire créé avec succès.');

        return redirect()->route('admin.candidats.show', $candidat->id);
    }

    public function render()
    {
        return view('livewire.admin.candidat.create-candidat');
    }
}
