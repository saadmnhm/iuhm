<?php

namespace App\Models;

use App\Models\Traits\TracksUserActivity;
use App\Notifications\CandidatResetPassword;
use App\Notifications\CandidatVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Candidat extends Authenticatable implements MustVerifyEmail
{
    use Notifiable, SoftDeletes, TracksUserActivity;

    protected $table = 'candidat';

    protected $fillable = [
        'matricule',
        'login',
        'password',
        'nom',
        'prenom',
        'cin',
        'age',
        'profile_image',
        'gender',
        'address',
        'selected_region',
        'selected_city',
        'selected_prefecture',
        'morocco_location_id',
        'address_detail',
        'email',
        'phone',
        'date_naissance',
        'niveau_etude',
        'specialite',
        'cv_path',
        'cin_document_path',
        'is_active',
        'last_ip_address',
        'last_user_agent',
        'last_browser',
        'last_platform',
        'last_device',
        'last_login_at',
        'login_count',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'review_status',
        'formation_ranking',
        'ranking_feedback_status',
        'ranking_feedback_note',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'date_naissance' => 'date',
            'last_login_at' => 'datetime',
            'login_count' => 'integer',
            'reviewed_at' => 'datetime',
            'email_verified_at' => 'datetime',
        ];
    }

    /**
     * Fields that must be filled before a candidat can apply to a project.
     *
     * Mirrors the required rules in Settings::updateProfile().
     */
    public const PROFILE_REQUIRED_FIELDS = [
        'nom',
        'prenom',
        'email',
        'cin',
        'date_naissance',
        'phone',
        'gender',
        'niveau_etude',
        'specialite',
        'selected_region',
        'selected_city',
        'selected_prefecture',
        'address_detail',
        'cv_path',
        'cin_document_path',
    ];

    /**
     * Determine whether the candidat's personal information is complete.
     */
    public function isProfileComplete(): bool
    {
        return $this->missingProfileFields() === [];
    }

    /**
     * Get the required profile fields that are still empty.
     *
     * @return array<int, string>
     */
    public function missingProfileFields(): array
    {
        return array_values(array_filter(
            self::PROFILE_REQUIRED_FIELDS,
            fn (string $field): bool => blank($this->getAttribute($field))
        ));
    }

    /**
     * Send the email verification notification using the candidat-specific route.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new CandidatVerifyEmail);
    }

    /**
     * Build a login that is unique among all candidat rows (including
     * soft-deleted ones, since the database unique index still covers them).
     */
    public static function generateUniqueLogin(string $base, ?int $ignoreId = null): string
    {
        $base = Str::limit(trim($base), 200, '');
        if ($base === '') {
            $base = 'candidat';
        }

        $login = $base;
        $suffix = 1;

        while (static::withTrashed()
            ->where('login', $login)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $login = $base.'-'.$suffix;
            $suffix++;
        }

        return $login;
    }

    /**
     * Keep the legacy login column aligned with the e-mail address when it
     * was previously using the old e-mail as login. Custom logins are kept.
     */
    public function loginForEmailChange(string $newEmail): ?string
    {
        $oldEmail = trim((string) ($this->email ?? ''));

        if ($oldEmail === '' || strcasecmp((string) $this->login, $oldEmail) !== 0) {
            return null;
        }

        if (strcasecmp((string) $this->login, trim($newEmail)) === 0) {
            return null;
        }

        return static::generateUniqueLogin(trim($newEmail), (int) $this->getKey());
    }

    /**
     * Send the password reset notification using the custom branded notification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CandidatResetPassword($token));
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function moroccoLocation()
    {
        return $this->belongsTo(MoroccoLocation::class, 'morocco_location_id');
    }

    public function projects()
    {
        return $this->hasMany(DynamicFormSubmission::class);
    }

    public function ProjectsSubmissions()
    {
        return $this->hasMany(ProjectsSubmission::class);
    }

    public function agreements()
    {
        return $this->hasMany(CandidatProjectAgreement::class);
    }

    /**
     * Get projects by form type
     */
    public function projectsByType(string $formType)
    {
        return $this->projects()->where('form_type', $formType);
    }

    /**
     * Support tickets
     */
    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
