<?php

namespace Tests\Feature\Audit;

use App\Livewire\Admin\Finance\FinanceDashboard;
use App\Livewire\Admin\Material\MaterialDashboard;
use App\Livewire\Admin\Submissions\AllSubmissions;
use App\Livewire\Admin\Support\SupportTickets;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleAuditTabsTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        Role::firstOrCreate(['name' => 'super_admin'], [
            'label' => 'Super Admin',
            'color' => 'purple',
            'can_access_admin' => true,
            'is_system' => true,
        ]);

        $user = User::create([
            'nom' => 'Tabs',
            'prenom' => 'Admin',
            'email' => 'tabs-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $user->syncRoleNames(['super_admin']);

        return $user;
    }

    public function test_finance_audit_tab_renders(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(FinanceDashboard::class)
            ->set('tab', 'audit')
            ->assertSee('Journal centralisé');
    }

    public function test_material_audit_tab_renders(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(MaterialDashboard::class)
            ->set('tab', 'audit')
            ->assertSee('Journal centralisé');
    }

    public function test_support_audit_tab_renders(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(SupportTickets::class)
            ->call('setTab', 'audit')
            ->assertSet('tab', 'audit')
            ->assertSee('Journal centralisé');
    }

    public function test_all_submissions_audit_tab_renders(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(AllSubmissions::class)
            ->set('tab', 'audit')
            ->assertSee('Journal centralisé');
    }
}
