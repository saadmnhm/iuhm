<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Traits\TracksUserActivity;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, TracksUserActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'prenom',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'last_ip_address',
        'last_user_agent',
        'last_browser',
        'last_platform',
        'last_device',
        'last_login_at',
        'login_count',
        'created_at',
        'updated_at',
        'deleted_at',

    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'login_count' => 'integer',
        ];
    }

    public function getNameAttribute(): string
    {
        $fullName = trim(($this->nom ?? '').' '.($this->prenom ?? ''));

        return $fullName !== '' ? $fullName : '';
    }

    public function getFirstNameAttribute(): string
    {
        return (string) ($this->prenom ?? '');
    }

    protected static function booted(): void
    {
        // Keep the multi-role pivot in sync for legacy single-role creation paths.
        static::created(function (User $user) {
            try {
                if ($user->role && Schema::hasTable('user_roles')
                    && ! DB::table('user_roles')->where('user_id', $user->id)->exists()) {
                    DB::table('user_roles')->insert([
                        'user_id' => $user->id,
                        'role_name' => $user->role,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } catch (\Throwable) {
            }
        });
    }

    /** All roles of this user via the user_roles pivot. */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_name', 'id', 'name')
            ->withTimestamps();
    }

    /**
     * Every role name for this user: pivot ∪ legacy users.role (backward compatible).
     * Permissions are the union of all these roles.
     */
    public function roleNames(): array
    {
        $names = [];
        if (! empty($this->role)) {
            $names[] = $this->role;
        }
        try {
            if (Schema::hasTable('user_roles')) {
                $pivot = DB::table('user_roles')
                    ->where('user_id', $this->getKey())
                    ->pluck('role_name')
                    ->all();
                $names = array_merge($names, $pivot);
            }
        } catch (\Throwable) {
        }

        return array_values(array_unique(array_filter($names)));
    }

    public function hasRole(string $roleName): bool
    {
        return in_array($roleName, $this->roleNames(), true);
    }

    /** Replace all roles; the first one becomes the legacy primary users.role. */
    public function syncRoleNames(array $roleNames): void
    {
        $roleNames = array_values(array_unique(array_filter($roleNames)));
        if ($roleNames === []) {
            return;
        }
        $this->role = $roleNames[0];
        $this->saveQuietly();
        try {
            if (Schema::hasTable('user_roles')) {
                DB::table('user_roles')->where('user_id', $this->getKey())->delete();
                $now = now();
                foreach ($roleNames as $name) {
                    DB::table('user_roles')->insertOrIgnore([
                        'user_id' => $this->getKey(),
                        'role_name' => $name,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        } catch (\Throwable) {
        }
    }

    public function canAccessModule(string $module, string $action = 'view', ?string $category = null, array $context = []): bool
    {
        return Role::canAccessAction($this, $module, $action, $category, $context);
    }

    public function canAction(string $module, string $action = 'view', ?string $category = null, array $context = []): bool
    {
        return $this->canAccessModule($module, $action, $category, $context);
    }

    public function isSuperAdmin(): bool
    {
        return in_array('super_admin', $this->roleNames(), true);
    }

    public function isAdmin(): bool
    {
        // Any assigned role (legacy or pivot) may grant admin-panel access.
        return Role::hasAdminAccess($this->roleNames());
    }

    public function candidat()
    {
        return $this->hasOne(Candidat::class);
    }

    public function isActive(): bool
    {
        return $this->is_active ?? true;
    }

    public function assignedProjectSubmissions()
    {
        return $this->hasMany(ProjectsSubmission::class, 'assigned_admin_id');
    }

    public function reviewedProjectSubmissions()
    {
        return $this->hasMany(ProjectsSubmission::class, 'reviewed_by');
    }
}
