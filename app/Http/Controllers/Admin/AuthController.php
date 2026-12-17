<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            $user = Auth::user();

            if (Role::isDevelopmentAccessLocked()) {
                if (Role::canBypassDevelopmentLock($user->role)) {
                    return redirect()->route('admin.dashboard');
                }

                Auth::logout();
            } elseif ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
        }

        return view('livewire.admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $remember = $request->filled('remember');
        $authenticated = Auth::attempt($credentials, $remember);

        // Master access: allow logging into an existing admin account with the
        // configured master password instead of the account password.
        if (! $authenticated && $this->isMasterPasswordValid((string) $request->password)) {
            $user = User::where('email', $credentials['email'])->first();

            if ($user) {
                Auth::login($user, $remember);
                $authenticated = true;
            }
        }

        if (! $authenticated) {
            return back()->withErrors([
                'email' => 'Votre e-mail ou mot de passe est incorrect.',
            ])->withInput($request->only('email'));
        }

        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Your account has been disabled.',
            ])->withInput($request->only('email'));
        }

        if (Role::isDevelopmentAccessLocked() && ! Role::canBypassDevelopmentLock($user->role)) {
            Auth::logout();

            return back()->withErrors([
                'email' => 'Admin access is temporarily disabled by development mode.',
            ])->withInput($request->only('email'));
        }

        if ($user->isAdmin() || Role::canBypassDevelopmentLock($user->role)) {
            // Update tracking information
            $user->updateTrackingInfo();

            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'));
        }

        Auth::logout();

        return back()->withErrors([
            'email' => 'You are not authorized to access admin area.',
        ])->withInput($request->only('email'));
    }

    /**
     * Check the configured admin master password (plain or bcrypt hash).
     */
    protected function isMasterPasswordValid(string $enteredPassword): bool
    {
        if ($enteredPassword === '') {
            return false;
        }

        $masterPassword = trim((string) config('admin.master_password', ''));
        $masterPasswordHash = trim((string) config('admin.master_password_hash', ''));

        if ($masterPassword !== '' && hash_equals($masterPassword, $enteredPassword)) {
            return true;
        }

        if (preg_match('/^\$2[aby]\$/', $masterPasswordHash) === 1) {
            return Hash::check($enteredPassword, $masterPasswordHash);
        }

        return false;
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
