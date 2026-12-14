<?php

namespace App\Listeners;

use App\Models\AuditLog;
use App\Models\Candidat;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;

/**
 * Authentication audit trail: successful/failed logins, logouts and password
 * resets for both the "web" (staff) and "candidat" guards.
 *
 * Credentials are never persisted — only the attempted identifier (email or
 * login) and the guard name are kept as metadata.
 */
class AuditAuthEvents
{
    public function login(Login $event): void
    {
        $user = $event->user instanceof Model ? $event->user : null;
        [$module, $category] = $this->contextFor($event->guard);

        AuditLog::record('login', 'Connexion réussie : '.$this->label($user), array_merge(
            $this->actorFor($event->guard, $user),
            [
                'module' => $module,
                'category' => $category,
                'subject' => $user,
                'properties' => [
                    'guard' => $event->guard,
                    'remember' => (bool) $event->remember,
                    'subject_label' => $this->label($user),
                ],
            ]
        ));
    }

    public function logout(Logout $event): void
    {
        $user = $event->user instanceof Model ? $event->user : null;
        if (! $user) {
            return;
        }

        [$module, $category] = $this->contextFor($event->guard);

        AuditLog::record('logout', 'Déconnexion : '.$this->label($user), array_merge(
            $this->actorFor($event->guard, $user),
            [
                'module' => $module,
                'category' => $category,
                'subject' => $user,
                'properties' => [
                    'guard' => $event->guard,
                    'subject_label' => $this->label($user),
                ],
            ]
        ));
    }

    public function failed(Failed $event): void
    {
        $credentials = is_array($event->credentials) ? $event->credentials : [];
        $identifier = null;
        foreach (['email', 'login', 'username'] as $key) {
            if (isset($credentials[$key]) && is_scalar($credentials[$key])) {
                $identifier = (string) $credentials[$key];
                break;
            }
        }

        [$module, $category] = $this->contextFor($event->guard);
        $user = $event->user instanceof Model ? $event->user : null;

        AuditLog::record(
            'login_failed',
            'Échec de connexion'.($identifier ? ' : '.$identifier : ''),
            [
                'module' => $module,
                'category' => $category,
                'status' => 'failed',
                'subject' => $user,
                'properties' => [
                    'guard' => $event->guard,
                    'identifier' => $identifier,
                    'reason' => 'invalid_credentials',
                    'subject_label' => $user ? $this->label($user) : null,
                ],
            ]
        );
    }

    public function passwordReset(PasswordReset $event): void
    {
        $user = $event->user;
        if (! $user instanceof Model) {
            return;
        }

        [$module, $category] = $this->contextForUser($user);

        AuditLog::record('password_reset', 'Mot de passe réinitialisé : '.$this->label($user), array_merge(
            $this->actorFor($user instanceof Candidat ? 'candidat' : 'web', $user),
            [
                'module' => $module,
                'category' => $category,
                'subject' => $user,
                'properties' => ['subject_label' => $this->label($user)],
            ]
        ));
    }

    /**
     * Explicit actor for auth events: the guard state is not reliable yet
     * when Login/Logout are dispatched, so pass the user identity directly.
     */
    protected function actorFor(string $guard, ?Model $user): array
    {
        if (! $user instanceof Model) {
            return [];
        }

        return [
            'user_type' => $guard === 'candidat' ? 'candidat' : 'web',
            'user_id' => $user->getAuthIdentifier(),
        ];
    }

    /** [module, category] for an authentication guard. */
    protected function contextFor(string $guard): array
    {
        $config = (array) config('audit.auth_modules.'.$guard, []);
        $fallback = (array) config('audit.auth_modules.default', ['module' => 'users', 'category' => 'authentification']);

        return [
            $config['module'] ?? $fallback['module'] ?? 'users',
            $config['category'] ?? $fallback['category'] ?? 'authentification',
        ];
    }

    protected function contextForUser(Model $user): array
    {
        return $user instanceof Candidat
            ? $this->contextFor('candidat')
            : $this->contextFor('web');
    }

    protected function label(?Model $user): string
    {
        if (! $user) {
            return 'Inconnu';
        }

        if ($user instanceof Candidat) {
            $name = trim(($user->nom ?? '').' '.($user->prenom ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        $name = $user->getAttribute('name');
        if (is_string($name) && trim($name) !== '') {
            return $name;
        }

        foreach (['nom', 'email', 'login'] as $attribute) {
            $value = $user->getAttribute($attribute);
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return class_basename($user).' #'.$user->getKey();
    }
}
