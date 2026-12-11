<?php

namespace Tests\Feature\Audit;

use App\Livewire\Admin\Audit\ModuleAuditLogs;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ModuleAuditLogsTest extends TestCase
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
            'nom' => 'Audit',
            'prenom' => 'Admin',
            'email' => 'audit-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $user->syncRoleNames(['super_admin']);

        return $user;
    }

    public function test_component_only_shows_the_requested_module(): void
    {
        $this->actingAs($this->superAdmin());

        AuditLog::record('update', 'Finance transaction mise à jour', ['module' => 'finance']);
        AuditLog::record('update', 'Employé RH modifié', ['module' => 'rh']);

        Livewire::test(ModuleAuditLogs::class, ['module' => 'finance'])
            ->assertSee('Finance transaction mise à jour')
            ->assertDontSee('Employé RH modifié')
            ->assertSee('Journal centralisé');
    }

    public function test_component_can_filter_by_action(): void
    {
        $this->actingAs($this->superAdmin());

        AuditLog::record('create', 'Création finance', ['module' => 'finance']);
        AuditLog::record('delete', 'Suppression finance', ['module' => 'finance']);

        Livewire::test(ModuleAuditLogs::class, ['module' => 'finance'])
            ->set('actionFilter', 'create')
            ->assertSee('Création finance')
            ->assertDontSee('Suppression finance');
    }

    public function test_component_can_be_scoped_to_a_subject(): void
    {
        $this->actingAs($this->superAdmin());

        AuditLog::record('update', 'Sujet A', ['module' => 'material', 'subject_type' => 'App\\Models\\Material', 'subject_id' => 10]);
        AuditLog::record('update', 'Sujet B', ['module' => 'material', 'subject_type' => 'App\\Models\\Material', 'subject_id' => 20]);

        Livewire::test(ModuleAuditLogs::class, [
            'module' => 'material',
            'subjectType' => 'App\\Models\\Material',
            'subjectId' => 10,
        ])
            ->assertSee('Sujet A')
            ->assertDontSee('Sujet B');
    }
}
