<?php

namespace Tests\Feature\Permissions;

use App\Livewire\Admin\Candidat\ShowCandidat;
use App\Livewire\Admin\Roles\RoleForm;
use App\Livewire\Admin\User\UserRoleAssignment;
use App\Models\AuditLog;
use App\Models\Candidat;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class GranularPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function makeRole(string $name, array $permissions = [], array $attributes = []): Role
    {
        $role = Role::create(array_merge([
            'name' => $name,
            'label' => ucfirst(str_replace('_', ' ', $name)),
            'color' => 'blue',
            'can_access_admin' => true,
            'is_system' => false,
        ], $attributes));

        foreach ($permissions as $permission) {
            RolePermission::create(array_merge([
                'role_name' => $name,
                'module_key' => 'finance',
                'category' => null,
                'action' => null,
                'scope_type' => null,
                'scope_value' => null,
            ], $permission));
        }

        Role::clearPermissionCache($name);

        return $role;
    }

    private function makeUser(array $roles, ?string $primary = null): User
    {
        $user = User::create([
            'nom' => 'Test',
            'prenom' => 'User',
            'email' => 'user-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => $primary ?? ($roles[0] ?? 'user'),
            'is_active' => true,
        ]);
        if ($roles !== []) {
            $user->syncRoleNames($roles);
        }

        return $user;
    }

    private function makeCandidat(bool $active = true): Candidat
    {
        return Candidat::create([
            'login' => 'cand-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Candidat',
            'prenom' => 'Test',
            'email' => 'cand-'.uniqid().'@example.com',
            'is_active' => $active,
        ]);
    }

    private function superAdmin(): User
    {
        if (! Role::where('name', 'super_admin')->exists()) {
            $this->makeRole('super_admin', [], ['is_system' => true, 'label' => 'Super Admin']);
        }
        if (! Role::where('name', 'admin')->exists()) {
            $this->makeRole('admin', [], ['is_system' => true, 'label' => 'Admin']);
        }

        return $this->makeUser(['super_admin']);
    }

    public function test_legacy_wildcard_row_grants_every_action_of_the_module(): void
    {
        $this->makeRole('legacy_role', [['module_key' => 'finance']]);
        $user = $this->makeUser(['legacy_role']);

        $this->assertTrue(Role::canAccess('legacy_role', 'finance'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'view'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'edit'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'print'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'delete'));
        $this->assertFalse(Role::canAccessAction($user, 'rh', 'view'));
    }

    public function test_explicit_view_only_denies_other_actions(): void
    {
        $this->makeRole('viewer', [[
            'module_key' => 'finance', 'category' => 'transactions', 'action' => 'view',
        ]]);
        $user = $this->makeUser(['viewer']);

        $this->assertTrue(Role::canAccessAction($user, 'finance', 'view'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'view', 'transactions'));
        $this->assertFalse(Role::canAccessAction($user, 'finance', 'edit'));
        $this->assertFalse(Role::canAccessAction($user, 'finance', 'delete'));
    }

    public function test_permissions_are_the_union_of_all_user_roles(): void
    {
        $this->makeRole('role_a', [['module_key' => 'finance', 'category' => 'transactions', 'action' => 'view']]);
        $this->makeRole('role_b', [['module_key' => 'finance', 'category' => 'transactions', 'action' => 'edit']]);
        $user = $this->makeUser(['role_a', 'role_b']);

        $this->assertSame(['role_a', 'role_b'], $user->roleNames());
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'view'));
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'edit'));
        $this->assertFalse(Role::canAccessAction($user, 'finance', 'delete'));
    }

    public function test_role_inherits_permissions_from_parent_role(): void
    {
        $this->makeRole('parent_role', [['module_key' => 'rh', 'category' => 'employes', 'action' => 'view']]);
        $this->makeRole('child_role', [], ['parent_role_name' => 'parent_role']);
        $user = $this->makeUser(['child_role']);

        $this->assertTrue(Role::canAccessAction($user, 'rh', 'view'));
        $this->assertFalse(Role::canAccessAction($user, 'rh', 'delete'));
    }

    public function test_scoped_permission_only_matches_agreeing_context(): void
    {
        $this->makeRole('scoped_role', [[
            'module_key' => 'finance', 'category' => 'transactions', 'action' => 'edit',
            'scope_type' => 'department', 'scope_value' => 'Finance',
        ]]);
        $user = $this->makeUser(['scoped_role']);

        $this->assertTrue(Role::canAccessAction($user, 'finance', 'edit', 'transactions', ['department' => 'Finance']));
        $this->assertFalse(Role::canAccessAction($user, 'finance', 'edit', 'transactions', ['department' => 'RH']));
        // Page-level check (no context) still passes, record-level checks use context.
        $this->assertTrue(Role::canAccessAction($user, 'finance', 'edit'));
    }

    public function test_super_admin_bypasses_everything(): void
    {
        $admin = $this->superAdmin();

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue(Role::canAccessAction($admin, 'finance', 'delete'));
        $this->assertTrue(Role::canAccessAction($admin, 'system_params', 'edit'));
    }

    public function test_action_middleware_blocks_create_without_add_permission(): void
    {
        $this->makeRole('finance_viewer', [['module_key' => 'finance', 'category' => 'transactions', 'action' => 'view']]);
        $user = $this->makeUser(['finance_viewer']);
        $this->actingAs($user);

        $this->get(route('admin.finance.create'))->assertForbidden();
    }

    public function test_role_form_creates_granular_permissions(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(RoleForm::class)
            ->set('roleLabel', 'Coordinateur Test')
            ->set('selected', ['finance.transactions.view', 'finance.transactions.edit', 'rh.employes.view'])
            ->call('save')
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::where('label', 'Coordinateur Test')->firstOrFail();
        $this->assertDatabaseHas('role_permissions', [
            'role_name' => $role->name, 'module_key' => 'finance', 'category' => 'transactions', 'action' => 'edit',
        ]);
        $this->assertDatabaseHas('role_permissions', [
            'role_name' => $role->name, 'module_key' => 'rh', 'category' => 'employes', 'action' => 'view',
        ]);
        $this->assertTrue(Role::canAccessAction($role->name, 'finance', 'edit'));
        $this->assertFalse(Role::canAccessAction($role->name, 'finance', 'delete'));
    }

    public function test_colon_route_middleware_grants_action_permission(): void
    {
        $this->makeRole('form_editor', [[
            'module_key' => 'formulaires', 'category' => 'formulaires', 'action' => 'edit',
        ]]);
        $user = $this->makeUser(['form_editor']);

        // Middleware passes (route then 404s because form 999 does not exist).
        $response = $this->actingAs($user)->get('/admin/console/formulaires/999/edit');
        $this->assertNotSame(403, $response->getStatusCode());
    }

    public function test_colon_route_middleware_denies_missing_action_permission(): void
    {
        $this->makeRole('form_viewer', [[
            'module_key' => 'formulaires', 'category' => 'formulaires', 'action' => 'view',
        ]]);
        $user = $this->makeUser(['form_viewer']);

        $this->actingAs($user)->get('/admin/console/formulaires/999/edit')->assertForbidden();
    }

    public function test_role_save_logs_one_summary_entry_with_permission_diff(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(RoleForm::class)
            ->set('roleLabel', 'Role Journal')
            ->set('selected', ['finance.transactions.view'])
            ->call('save');

        $role = Role::where('label', 'Role Journal')->firstOrFail();
        DB::table('audit_logs')->delete();

        Livewire::test(RoleForm::class, ['id' => $role->id])
            ->set('selected', ['finance.transactions.view', 'finance.transactions.edit'])
            ->call('save');

        $logs = AuditLog::where('subject_type', Role::class)->where('subject_id', $role->id)->get();

        $this->assertCount(1, $logs);
        $this->assertSame('update', $logs[0]->action);
        $this->assertStringContainsString('1 permission(s) ajoutée(s)', $logs[0]->description);
        $this->assertSame(['finance.transactions.edit'], $logs[0]->new_values['permissions_added']);
        $this->assertSame(0, AuditLog::where('category', 'permissions')->count());
    }

    public function test_role_with_candidat_edit_can_open_and_update_candidat(): void
    {
        $this->makeRole('candidat_editor', [[
            'module_key' => 'candidats', 'category' => 'profils', 'action' => 'edit',
        ]]);
        $user = $this->makeUser(['candidat_editor']);
        $candidat = $this->makeCandidat(false);

        $this->actingAs($user)->get('/admin/candidats/'.$candidat->id.'/edit')->assertOk();

        Livewire::actingAs($user)
            ->test(ShowCandidat::class, ['id' => $candidat->id])
            ->call('toggleStatus');

        $this->assertTrue((bool) $candidat->fresh()->is_active);
    }

    public function test_role_without_candidat_edit_cannot_open_candidat_edit(): void
    {
        $this->makeRole('candidat_viewer', [[
            'module_key' => 'candidats', 'category' => 'profils', 'action' => 'view',
        ]]);
        $user = $this->makeUser(['candidat_viewer']);
        $candidat = $this->makeCandidat();

        $this->actingAs($user)
            ->get('/admin/candidats/'.$candidat->id.'/edit')
            ->assertForbidden();
    }

    public function test_user_role_assignment_supports_multiple_roles(): void
    {
        $this->makeRole('assign_a');
        $this->makeRole('assign_b');
        $target = $this->makeUser(['assign_a']);
        $this->actingAs($this->superAdmin());

        Livewire::test(UserRoleAssignment::class, ['id' => $target->id])
            ->set('selectedRoles', ['assign_a', 'assign_b'])
            ->set('primaryRole', 'assign_b')
            ->call('save')
            ->assertRedirect(route('admin.users.show', $target->id));

        $fresh = $target->fresh();
        $this->assertSame('assign_b', $fresh->role);
        $this->assertEqualsCanonicalizing(['assign_a', 'assign_b'], $fresh->roleNames());
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'users', 'category' => 'comptes', 'action' => 'assign', 'subject_id' => $target->id,
        ]);
    }
}
