<?php

namespace App\Livewire\Front\Dashboard;

use App\Models\MoroccoLocation;
use App\Services\NotificationService;
use App\Support\Params;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class Settings extends Component
{
    use WithFileUploads;

    public $candidat;

    // Profile Information
    public $nom;

    public $prenom;

    public $email;

    public $cin;

    public $date_naissance;

    public $age;

    public $niveau_etude;

    public $specialite;

    public $phone;

    public $gender;

    public $address;

    public $selected_region = '';

    public $selected_city = '';

    public $selected_prefecture = '';

    public $selected_location_id = null;

    public $address_detail = '';

    public $profile_image;

    public $new_profile_image;

    public $cv_path;

    public $cin_document_path;

    public $new_cv;

    public $new_cin_document;

    // Password Change
    public $current_password;

    public $new_password;

    public $new_password_confirmation;

    public $activeTab = 'profile';

    protected $listeners = [
        'set-active-tab' => 'setActiveTab',
    ];

    public function mount()
    {
        $this->candidat = Auth::guard('candidat')->user();

        $tab = request()->query('tab');
        if (in_array($tab, ['profile', 'password'], true)) {
            $this->activeTab = $tab;
        }

        $this->nom = $this->candidat->nom;
        $this->prenom = $this->candidat->prenom;
        $this->email = $this->candidat->email;
        $this->cin = $this->candidat->cin;
        $this->date_naissance = $this->candidat->date_naissance ? $this->candidat->date_naissance->format('Y-m-d') : null;
        $this->age = $this->candidat->age;
        $this->niveau_etude = $this->candidat->niveau_etude;
        $this->specialite = $this->candidat->specialite;
        $this->phone = $this->candidat->phone;
        $this->gender = $this->candidat->gender;
        $this->address = $this->candidat->address;
        $this->selected_region = $this->candidat->selected_region;
        $this->selected_city = $this->candidat->selected_city;
        $this->selected_prefecture = $this->candidat->selected_prefecture;
        $this->selected_location_id = $this->candidat->morocco_location_id;
        $this->address_detail = $this->candidat->address_detail;

        $this->profile_image = $this->candidat->profile_image;
        $this->cv_path = $this->candidat->cv_path;
        $this->cin_document_path = $this->candidat->cin_document_path;
    }

    public function updateProfile()
    {
        $documentMaxKb = Params::int('documents.upload.attachment_max_kb', 10240);
        $documentRules = ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:'.$documentMaxKb];

        $cvRules = array_merge([blank($this->candidat->cv_path) ? 'required' : 'nullable'], $documentRules);
        $cinDocumentRules = array_merge([blank($this->candidat->cin_document_path) ? 'required' : 'nullable'], $documentRules);

        $validated = $this->validate([
            'profile_image' => 'nullable|string',
            'new_profile_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:'.Params::int('documents.upload.profile_max_kb', 5120),
            'new_cv' => $cvRules,
            'new_cin_document' => $cinDocumentRules,
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'cin' => ['required', 'string', Rule::unique('candidat', 'cin')->ignore($this->candidat->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('candidat', 'email')->ignore($this->candidat->id)],
            'date_naissance' => 'required|date|before:today',
            'niveau_etude' => 'required|string|max:255',
            'specialite' => 'required|string|max:255',
            'phone' => 'required|digits_between:8,20',
            'gender' => 'required|string|in:homme,femme',
            'selected_region' => 'required|string|max:255',
            'selected_city' => 'required|string|max:255',
            'selected_prefecture' => 'required|string|max:255',
            'address_detail' => 'required|string|max:500',
        ], [
            'new_profile_image.mimes' => 'Image invalide. Formats acceptes: JPG, JPEG, PNG, WEBP.',
            'new_cv.required' => 'Le CV est obligatoire.',
            'new_cin_document.required' => 'La copie de la CIN est obligatoire.',
            'new_cv.file' => 'Le CV doit être un fichier valide.',
            'new_cin_document.file' => 'La copie de la CIN doit être un fichier valide.',
            'new_cv.mimes' => 'CV invalide. Formats acceptes: PDF, DOC, DOCX, JPG, JPEG, PNG.',
            'new_cin_document.mimes' => 'Copie CIN invalide. Formats acceptes: PDF, DOC, DOCX, JPG, JPEG, PNG.',
        ]);

        $age = Carbon::parse($validated['date_naissance'])->age;

        $locationId = null;
        if (
            ! empty($validated['selected_region'])
            && ! empty($validated['selected_city'])
            && ! empty($validated['selected_prefecture'])
        ) {
            $location = MoroccoLocation::query()
                ->where('region', $validated['selected_region'])
                ->where('city', $validated['selected_city'])
                ->where('prefecture', $validated['selected_prefecture'])
                ->first();

            if (! $location) {
                $this->addError('selected_prefecture', 'Localisation invalide. Veuillez choisir une préfecture valide.');

                return;
            }

            $locationId = $location->id;
        }

        // Handle profile image upload
        if ($this->new_profile_image) {
            // Create directory if it doesn't exist
            $uploadPath = base_path('uploads/profile-images');
            if (! file_exists($uploadPath)) {
                mkdir($uploadPath, 0755, true);
            }

            // Generate safe unique filename
            $ext = strtolower($this->new_profile_image->getClientOriginalExtension());
            $baseName = pathinfo($this->new_profile_image->getClientOriginalName(), PATHINFO_FILENAME);
            $safeName = Str::slug(preg_replace('/[^a-zA-Z0-9\-_ ]/', '', $baseName)) ?: 'image';
            $filename = time().'_'.uniqid().'_'.$safeName.'.'.$ext;
            $relativePath = 'profile-images/'.$filename;

            // Move the file to uploads directory
            $this->new_profile_image->storeAs('profile-images', $filename, 'uploads');

            // Delete old image if exists
            if ($this->candidat->profile_image) {
                $oldImagePath = base_path('uploads/'.$this->candidat->profile_image);
                if (file_exists($oldImagePath)) {
                    @unlink($oldImagePath);
                }
            }

            $validated['profile_image'] = $relativePath;
        }

        $uploadedDocuments = [];
        if ($this->new_cv) {
            $oldPath = $this->candidat->cv_path;
            $validated['cv_path'] = $this->storeCandidatDocument($this->new_cv, 'cv');
            $this->deleteOldDocument($oldPath);
            $uploadedDocuments[] = 'CV';
        }

        if ($this->new_cin_document) {
            $oldPath = $this->candidat->cin_document_path;
            $validated['cin_document_path'] = $this->storeCandidatDocument($this->new_cin_document, 'cin');
            $this->deleteOldDocument($oldPath);
            $uploadedDocuments[] = 'CIN';
        }

        unset($validated['new_profile_image'], $validated['new_cv'], $validated['new_cin_document']);

        $validated['morocco_location_id'] = $locationId;
        $validated['address'] = $validated['selected_prefecture'];
        $validated['age'] = $age;

        $newLogin = $this->candidat->loginForEmailChange((string) $validated['email']);
        if ($newLogin !== null) {
            $validated['login'] = $newLogin;
        }

        $wasProfileComplete = $this->candidat->isProfileComplete();

        $this->candidat->update($validated);
        $this->age = $age;

        // Refresh the profile data
        $fresh = $this->candidat->fresh();
        $this->profile_image = $fresh->profile_image;
        $this->cv_path = $fresh->cv_path;
        $this->cin_document_path = $fresh->cin_document_path;
        $this->new_cv = null;
        $this->new_cin_document = null;

        $this->notifyProfileActivity($wasProfileComplete, $uploadedDocuments);

        $this->dispatch('alert', type: 'success', title: 'Mis à jour', message: 'Profil mis à jour avec succès.');

        $this->dispatch('profile-updated');
    }

    /**
     * Dispatch platform notifications for uploaded documents / profile edits.
     *
     * @param  array<int, string>  $uploadedDocuments
     */
    protected function notifyProfileActivity(bool $wasProfileComplete, array $uploadedDocuments): void
    {
        try {
            $notifications = app(NotificationService::class);
            $candidat = $this->candidat->fresh();
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Un candidat';
            $url = route('admin.candidats.show', $candidat->id);

            foreach ($uploadedDocuments as $label) {
                $notifications->notify('document.uploaded', [
                    'title' => 'Nouveau document déposé : '.$label,
                    'message' => $name.' a déposé son document « '.$label.' ».',
                    'url' => $url,
                    'subject' => $candidat,
                    'dedupe' => 'document-'.strtolower($label).'-'.now()->format('YmdHis').'-'.uniqid(),
                ]);
            }

            if ($wasProfileComplete) {
                $notifications->notify('request.new', [
                    'title' => 'Profil modifié : '.$name,
                    'message' => $name.' a mis à jour ses informations personnelles.',
                    'url' => $url,
                    'subject' => $candidat,
                    'dedupe' => 'profile-update-'.now()->format('YmdHis').'-'.uniqid(),
                ]);
            }
        } catch (\Throwable) {
        }
    }

    protected function storeCandidatDocument($file, string $prefix): string
    {
        $dir = 'candidat-documents/'.$this->candidat->id;
        $uploadPath = base_path('uploads/'.$dir);
        if (! file_exists($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeName = Str::slug(preg_replace('/[^a-zA-Z0-9\-_ ]/', '', $baseName)) ?: $prefix;
        $filename = $prefix.'_'.time().'_'.uniqid().'_'.$safeName.'.'.$ext;

        $file->storeAs($dir, $filename, 'uploads');

        return $dir.'/'.$filename;
    }

    protected function deleteOldDocument(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $cleanPath = ltrim(str_starts_with($path, 'uploads/') ? substr($path, 8) : $path, '/');
        $fullPath = base_path('uploads/'.$cleanPath);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }

    public function updatePassword()
    {
        $this->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:'.Params::int('general.security.password_min_length', 6).'|confirmed',
        ]);

        // Check if current password is correct
        if (! Hash::check($this->current_password, $this->candidat->password)) {
            $this->addError('current_password', 'The current password is incorrect.');

            return;
        }

        // Update password
        $this->candidat->update([
            'password' => Hash::make($this->new_password),
        ]);

        // Clear password fields
        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        $this->dispatch('alert', type: 'success', title: 'Mis à jour', message: 'Mot de passe mis à jour avec succès.');
    }

    public function setActiveTab($tab)
    {
        if (is_array($tab)) {
            $this->activeTab = $tab['tab'] ?? 'profile';
        } else {
            $this->activeTab = $tab;
        }
    }

    public function updatedSelectedRegion()
    {
        $this->selected_city = '';
        $this->selected_prefecture = '';
        $this->selected_location_id = null;
    }

    public function updatedSelectedCity()
    {
        $this->selected_prefecture = '';
        $this->selected_location_id = null;
    }

    public function updatedSelectedPrefecture($value)
    {
        if (! $value || ! $this->selected_region || ! $this->selected_city) {
            $this->selected_location_id = null;

            return;
        }

        $this->selected_location_id = MoroccoLocation::query()
            ->where('region', $this->selected_region)
            ->where('city', $this->selected_city)
            ->where('prefecture', $value)
            ->value('id');
    }

    public function render()
    {
        $regions = MoroccoLocation::query()
            ->select('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region');

        $cities = collect();
        if (! empty($this->selected_region)) {
            $cities = MoroccoLocation::query()
                ->where('region', $this->selected_region)
                ->select('city')
                ->distinct()
                ->orderBy('city')
                ->pluck('city');
        }

        $prefectures = collect();
        if (! empty($this->selected_city)) {
            $prefectures = MoroccoLocation::query()
                ->where('region', $this->selected_region)
                ->where('city', $this->selected_city)
                ->select('prefecture')
                ->distinct()
                ->orderBy('prefecture')
                ->pluck('prefecture');
        }

        return view('livewire.candidat.dashboard.settings', [
            'regions' => $regions,
            'cities' => $cities,
            'prefectures' => $prefectures,
        ]);
    }
}
