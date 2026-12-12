<?php

namespace Tests\Feature\Params;

use App\Livewire\Admin\Settings\ParamsManager;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\Params;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Tests\TestCase;

class ParamsManagerTest extends TestCase
{
    use RefreshDatabase;

    private string $originalGeneralFile;

    private mixed $originalValue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalGeneralFile = file_get_contents(config_path('params/general.php'));
        $this->originalValue = Config::get('params.general.pagination.default.value');
    }

    protected function tearDown(): void
    {
        file_put_contents(config_path('params/general.php'), $this->originalGeneralFile);
        Config::set('params.general.pagination.default.value', $this->originalValue);
        parent::tearDown();
    }

    private function makeUserWithRole(string $roleName, bool $canAccessAdmin = true, array $permissions = []): User
    {
        Role::firstOrCreate(['name' => $roleName], [
            'label' => ucfirst($roleName),
            'color' => 'blue',
            'can_access_admin' => $canAccessAdmin,
            'is_system' => false,
        ]);

        foreach ($permissions as [$module, $category, $action]) {
            RolePermission::create([
                'role_name' => $roleName,
                'module_key' => $module,
                'category' => $category,
                'action' => $action,
            ]);
        }
        Role::clearPermissionCache($roleName);

        $user = User::create([
            'nom' => 'Params',
            'prenom' => 'Tester',
            'email' => 'params-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => $roleName,
            'is_active' => true,
        ]);
        $user->syncRoleNames([$roleName]);

        return $user;
    }

    public function test_params_page_is_forbidden_without_permission(): void
    {
        $user = $this->makeUserWithRole('limited_params', true, [
            ['finance', 'transactions', 'view'],
        ]);
        $this->actingAs($user);

        $this->get(route('admin.params.index'))->assertForbidden();
    }

    public function test_params_page_only_exposes_boolean_flags(): void
    {
        $admin = $this->makeUserWithRole('super_admin', true, []);
        $admin->syncRoleNames(['super_admin']);
        $this->actingAs($admin);

        $component = Livewire::test(ParamsManager::class);
        $component->assertSee('Paramètres système');

        $entries = collect($component->get('entries'));

        // Every rendered parameter is a boolean activation flag.
        $this->assertTrue($entries->isNotEmpty());
        $this->assertTrue($entries->every(fn ($entry) => $entry['type'] === 'boolean'));

        // Operational values are intentionally not editable on this page.
        $this->assertFalse($entries->contains(fn ($entry) => $entry['key'] === 'general.pagination.default'));
        $this->assertFalse($entries->contains(fn ($entry) => $entry['key'] === 'finance.references.revenue_prefix'));
        $this->assertFalse($entries->contains(fn ($entry) => $entry['key'] === 'general.localisation.default_locale'));

        // The activate / deactivate radio values are exposed.
        $index = $entries->search(fn ($entry) => $entry['key'] === 'general.audit.enabled');
        $this->assertNotFalse($index);
        $this->assertSame('1', $component->get("entries.{$index}.value"));
    }

    public function test_boolean_param_can_be_toggled_with_radio_value(): void
    {
        $admin = $this->makeUserWithRole('super_admin', true, []);
        $admin->syncRoleNames(['super_admin']);
        $this->actingAs($admin);

        $component = Livewire::test(ParamsManager::class);
        $index = collect($component->get('entries'))
            ->search(fn ($entry) => $entry['key'] === 'general.audit.enabled');
        $this->assertNotFalse($index);
        // Radio representation: '1' = Oui/Activer, '0' = Non/Désactiver.
        $this->assertSame('1', $component->get("entries.{$index}.value"));

        $component
            ->set("entries.{$index}.value", '0')
            ->call('save');

        $this->assertFalse(Params::bool('general.audit.enabled', true));
        $data = require config_path('params/general.php');
        $this->assertFalse($data['categories']['audit']['parameters']['enabled']['value']);
    }

    public function test_params_export_downloads_json(): void
    {
        $admin = $this->makeUserWithRole('super_admin', true, []);
        $admin->syncRoleNames(['super_admin']);
        $this->actingAs($admin);

        $response = $this->get(route('admin.params.export'))->assertOk();
        $data = json_decode($response->streamedContent(), true);
        $this->assertSame(15, $data['general.pagination.default'] ?? null);
    }
}
