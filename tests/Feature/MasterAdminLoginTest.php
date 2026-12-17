<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MasterAdminLoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'nom' => 'Admin',
            'prenom' => 'IUHM',
            'email' => 'admin.master@example.com',
            'password' => bcrypt('real-password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    public function test_master_password_plain_allows_login_to_admin_account(): void
    {
        $admin = $this->makeAdmin();

        Config::set('admin.master_password', 'secret-admin-master');
        Config::set('admin.master_password_hash', '');

        $response = $this->post(route('admin.login.post'), [
            'email' => $admin->email,
            'password' => 'secret-admin-master',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_master_password_hash_allows_login_to_admin_account(): void
    {
        $admin = $this->makeAdmin();

        Config::set('admin.master_password', '');
        Config::set('admin.master_password_hash', bcrypt('hashed-admin-master'));

        $response = $this->post(route('admin.login.post'), [
            'email' => $admin->email,
            'password' => 'hashed-admin-master',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_master_password_is_rejected(): void
    {
        $admin = $this->makeAdmin();

        Config::set('admin.master_password', 'secret-admin-master');
        Config::set('admin.master_password_hash', '');

        $response = $this->from(route('admin.login'))->post(route('admin.login.post'), [
            'email' => $admin->email,
            'password' => 'wrong-master',
        ]);

        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
