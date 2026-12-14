<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ModuleAccess
{
    /**
     * Check if the current user may perform an action in a module.
     * Usage in routes: ->middleware('module:rh')                  (view)
     *                  ->middleware('module:rh:edit')             (specific action)
     *                  ->middleware('module:rh:edit:employes')    (action + category)
     *                  ->middleware('module:rh,edit,employes')    (comma form)
     *
     * Laravel only splits middleware arguments on commas, so the documented
     * colon form arrives as a single "$module" string ("rh:edit:employes").
     * Parse it here so action/category checks actually run against the real
     * module key instead of looking up a non-existent "rh:edit" module.
     *
     * Legacy rows (action NULL) grant every action. Access checks run against
     * the union of all user roles. Refusals are audited (permissions param).
     */
    public function handle(Request $request, Closure $next, string $module, ?string $action = 'view', ?string $category = null): Response
    {
        if (str_contains($module, ':')) {
            $segments = explode(':', $module);
            $module = (string) array_shift($segments);
            $action = ($segments[0] ?? null) ?: $action;
            $category = ($segments[1] ?? null) ?: null;
        }

        $action = $action ?: 'view';

        if (! Auth::check()) {
            abort(403, "Vous n'avez pas accès à ce module.");
        }

        $user = Auth::user();

        if ($user instanceof User && Role::isDevelopmentAccessLocked()) {
            foreach ($user->roleNames() as $candidate) {
                if (Role::canBypassDevelopmentLock($candidate)) {
                    return $next($request);
                }
            }
        }

        // Always allow a user to view/edit their own profile,
        // even if they don't have the "users" module permission.
        if ($module === 'users') {
            $routeId = $request->route('id');
            if ($routeId && (int) $routeId === Auth::id() && ! in_array($action, ['delete', 'assign'], true)) {
                return $next($request);
            }
        }

        if (! Role::canAccessAction($user, $module, $action, $category)) {
            AuditLog::recordDenied($module, $action, ['category' => $category]);
            abort(403, "Vous n'avez pas accès au module : {$module} (action {$action}).");
        }

        return $next($request);
    }
}
