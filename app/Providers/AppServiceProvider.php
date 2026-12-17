<?php

namespace App\Providers;

use App\Listeners\AuditAuthEvents;
use App\Models\Address;
use App\Models\AuditLog;
use App\Models\Candidat;
use App\Models\DynamicFormSubmission;
use App\Models\ProjectsList;
use App\Models\Role;
use App\Observers\AuditObserver;
use App\Observers\CandidatObserver;
use App\Observers\DynamicFormSubmissionObserver;
use App\Services\ParameterService;
use App\Support\Params;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

use function Livewire\on;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ParameterService::class, fn () => new ParameterService(config_path('params')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @canModule('module_name') ... @endCanModule  (view action by default)
        // @canAction('finance', 'edit') ... @endCanAction
        Blade::if('canmodule', function (string $module) {
            $user = auth()->user();
            if (! $user) {
                return false;
            }
            if ($module === 'users') {
                $routeId = request()?->route('id');
                if ($routeId && (int) $routeId === auth()->id()) {
                    return true;
                }
            }
            if (Role::isDevelopmentAccessLocked()) {
                $names = method_exists($user, 'roleNames') ? $user->roleNames() : [$user->role ?? null];
                foreach ($names as $candidate) {
                    if (Role::canBypassDevelopmentLock($candidate)) {
                        return true;
                    }
                }
            }

            return Role::canAccessAction($user, $module, 'view');
        });

        Blade::if('canaction', function (string $module, string $action = 'view', ?string $category = null) {
            $user = auth()->user();
            if (! $user) {
                return false;
            }

            return Role::canAccessAction($user, $module, $action, $category);
        });

        // Centralized audit: automatically log CRUD on core ERP models.
        foreach (array_keys(AuditLog::subjects()) as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::observe(AuditObserver::class);
            }
        }

        // Workflow notifications: admin e-mail on submission, WhatsApp on approval.
        DynamicFormSubmission::observe(DynamicFormSubmissionObserver::class);
        Candidat::observe(CandidatObserver::class);

        // Authentication audit trail (staff + candidat guards).
        Event::listen(Login::class, [AuditAuthEvents::class, 'login']);
        Event::listen(Logout::class, [AuditAuthEvents::class, 'logout']);
        Event::listen(Failed::class, [AuditAuthEvents::class, 'failed']);
        Event::listen(PasswordReset::class, [AuditAuthEvents::class, 'passwordReset']);

        // Set locale from session or the configured default parameter.
        $defaultLocale = Params::string('general.localisation.default_locale', 'fr');
        $locale = session('locale', $defaultLocale !== '' ? $defaultLocale : 'fr');
        app()->setLocale($locale);

        // Safety net for Livewire magic actions ($set, $commit, $refresh, $sync).
        // Livewire sends these as server method calls; SupportMagicActions should catch them,
        // but this listener ensures they are handled without a MethodNotFoundException.
        $this->app->booted(function () {
            on('call', function (...$args) {
                $magicActions = ['$set', '$commit', '$refresh', '$sync'];

                if (isset($args[1]) && in_array($args[1], $magicActions, true)) {
                    foreach ($args as $arg) {
                        if ($arg instanceof \Closure) {
                            $arg();
                            break;
                        }
                    }
                }
            });
        });

        View::composer(['layouts.admin', 'layouts.app', 'livewire.candidat.dashboard.*'], function ($view) {
            $view->with('programe_list', ProjectsList::all());
            $view->with('addresses', Address::orderBy('city')->orderBy('address_line1')->get());
        });
    }
}
