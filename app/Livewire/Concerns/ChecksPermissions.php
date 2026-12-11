<?php

namespace App\Livewire\Concerns;

use App\Models\AuditLog;
use App\Models\Role;

/**
 * Backend enforcement helper for Livewire components:
 * $this->ensureCan('finance', 'delete');
 */
trait ChecksPermissions
{
    protected function canModuleAction(string $module, string $action = 'view', ?string $category = null, array $context = []): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }
        if (Role::isDevelopmentAccessLocked()) {
            $names = method_exists($user, 'roleNames') ? $user->roleNames() : [$user->role ?? null];
            foreach ($names as $candidate) {
                if (Role::canBypassDevelopmentLock($candidate)) {
                    return true;
                }
            }
        }
        return Role::canAccessAction($user, $module, $action, $category, $context);
    }

    protected function ensureCan(string $module, string $action = 'view', ?string $category = null, array $context = []): void
    {
        if (!$this->canModuleAction($module, $action, $category, $context)) {
            AuditLog::recordDenied($module, $action, ['category' => $category, 'component' => static::class]);
            abort(403, "Accès refusé : permission {$action} manquante sur le module {$module}.");
        }
    }
}
