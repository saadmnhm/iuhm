<?php

namespace Tests\Feature\Audit;

use App\Models\AdminActivityLog;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private function actingAdmin(): User
    {
        $admin = User::create([
            'nom' => 'Audit',
            'prenom' => 'Admin',
            'email' => 'audit-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
        $this->actingAs($admin);
        return $admin;
    }

    public function test_record_masks_sensitive_keys(): void
    {
        $this->actingAdmin();

        $log = AuditLog::record('update', 'Test masquage', [
            'module' => 'users',
            'new_values' => [
                'nom' => 'Doe',
                'password' => 'supersecret',
                'nested' => ['remember_token' => 'abc123', 'ville' => 'Casablanca'],
            ],
        ]);

        $this->assertNotNull($log);
        $values = AuditLog::find($log->id)->new_values;
        $this->assertSame('[masqué]', $values['password']);
        $this->assertSame('[masqué]', $values['nested']['remember_token']);
        $this->assertSame('Doe', $values['nom']);
        $this->assertSame('Casablanca', $values['nested']['ville']);
    }

    public function test_legacy_activity_log_dual_writes_to_audit_logs(): void
    {
        $this->actingAdmin();

        AdminActivityLog::log('rh_employee_created', 'Created RH employee: Test', Role::class, 42);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'rh',
            'action' => 'rh_employee_created',
            'subject_type' => Role::class,
            'subject_id' => 42,
        ]);
    }

    public function test_observer_logs_role_create_and_update_with_diff(): void
    {
        $this->actingAdmin();

        $role = Role::create([
            'name' => 'audited_role',
            'label' => 'Audited Role',
            'color' => 'blue',
            'can_access_admin' => true,
            'is_system' => false,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'gestion_roles',
            'category' => 'roles',
            'action' => 'create',
            'subject_id' => $role->id,
        ]);

        $role->update(['label' => 'Renamed Role']);

        $update = AuditLog::where('action', 'update')->where('subject_id', $role->id)->latest('id')->first();
        $this->assertNotNull($update);
        $this->assertSame('Audited Role', $update->old_values['label']);
        $this->assertSame('Renamed Role', $update->new_values['label']);
    }

    public function test_audit_can_be_disabled_by_parameter(): void
    {
        $this->actingAdmin();
        Config::set('params.general.audit.enabled.value', false);

        try {
            $this->assertNull(AuditLog::record('create', 'Ne doit pas être journalisé', ['module' => 'finance']));
        } finally {
            Config::set('params.general.audit.enabled.value', true);
        }
    }

    public function test_audit_center_and_role_list_render(): void
    {
        $this->actingAdmin();
        AuditLog::record('create', 'Élément de test', ['module' => 'finance', 'category' => 'transactions']);

        \Livewire\Livewire::test(\App\Livewire\Admin\Logs\AuditCenter::class)
            ->assertSee('Journal d\'audit', false)
            ->assertSee('Élément de test');

        \Livewire\Livewire::test(\App\Livewire\Admin\Roles\RoleManagement::class)
            ->assertSee('Gestion des rôles');
    }

    public function test_role_delete_is_blocked_when_assigned_to_users(): void
    {
        $this->actingAdmin();
        $role = Role::create([
            'name' => 'assigned_role',
            'label' => 'Assigned Role',
            'color' => 'blue',
            'can_access_admin' => true,
            'is_system' => false,
        ]);
        User::create([
            'nom' => 'Holder',
            'prenom' => 'Role',
            'email' => 'holder-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'assigned_role',
            'is_active' => true,
        ]);

        \Livewire\Livewire::test(\App\Livewire\Admin\Roles\RoleManagement::class)
            ->call('deleteRole', $role->id)
            ->assertSet('errorMsg', fn ($value) => is_string($value) && str_contains($value, 'assigné'));

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
        $this->assertNotSoftDeleted('roles', ['id' => $role->id]);
    }

    public function test_denied_access_is_recorded(): void
    {
        $this->actingAdmin();

        AuditLog::recordDenied('system_params', 'edit');

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'system_params',
            'action' => 'denied',
            'status' => 'denied',
        ]);
    }
}
