<?php

namespace Tests\Feature;

use App\Models\Candidat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class MasterCandidatLoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeCandidat(): Candidat
    {
        return Candidat::create([
            'login' => 'candidat-login',
            'password' => bcrypt('real-password'),
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane.master@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    public function test_master_password_plain_allows_login_to_candidat_account(): void
    {
        $candidat = $this->makeCandidat();

        Config::set('candidat.master_password', 'secret-master');
        Config::set('candidat.master_password_hash', '');

        $response = $this->post(route('user.login.post'), [
            'login' => $candidat->email,
            'password' => 'secret-master',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($candidat, 'candidat');
    }

    public function test_master_password_hash_allows_login_to_candidat_account(): void
    {
        $candidat = $this->makeCandidat();

        Config::set('candidat.master_password', '');
        Config::set('candidat.master_password_hash', bcrypt('hashed-master'));

        $response = $this->post(route('user.login.post'), [
            'login' => $candidat->login,
            'password' => 'hashed-master',
        ]);

        $response->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($candidat, 'candidat');
    }

    public function test_invalid_master_password_is_rejected(): void
    {
        $candidat = $this->makeCandidat();

        Config::set('candidat.master_password', 'secret-master');
        Config::set('candidat.master_password_hash', '');

        $response = $this->from(route('user.login'))->post(route('user.login.post'), [
            'login' => $candidat->email,
            'password' => 'wrong-master',
        ]);

        $response->assertRedirect(route('user.login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest('candidat');
    }
}
