<?php

namespace Tests\Feature\Audit;

use App\Livewire\Admin\Audit\ModuleAuditLogs;
use App\Livewire\Admin\Logs\AuditCenter;
use App\Models\AuditLog;
use App\Models\Candidat;
use App\Models\Contact;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class CentralAuditSystemTest extends TestCase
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

    private function makeUser(string $prenom, string $nom = 'Utilisateur'): User
    {
        return User::create([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => strtolower($prenom).'-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    public function test_successful_login_and_logout_are_audited(): void
    {
        $user = $this->superAdmin();

        event(new Login('web', $user, true));

        $login = AuditLog::where('action', 'login')->latest('id')->first();
        $this->assertNotNull($login);
        $this->assertSame('users', $login->module);
        $this->assertSame('authentification', $login->category);
        $this->assertSame('web', $login->user_type);
        $this->assertSame($user->id, $login->user_id);
        $this->assertSame(User::class, $login->subject_type);
        $this->assertSame($user->id, $login->subject_id);
        $this->assertTrue($login->properties['remember']);

        event(new Logout('web', $user));

        $logout = AuditLog::where('action', 'logout')->latest('id')->first();
        $this->assertNotNull($logout);
        $this->assertSame('users', $logout->module);
        $this->assertSame($user->id, $logout->user_id);
    }

    public function test_failed_login_keeps_identifier_but_never_the_password(): void
    {
        event(new Failed('web', null, [
            'email' => 'intrus@example.com',
            'password' => 'top-secret-value',
        ]));

        $log = AuditLog::where('action', 'login_failed')->first();

        $this->assertNotNull($log);
        $this->assertSame('users', $log->module);
        $this->assertSame('failed', $log->status);
        $this->assertSame('intrus@example.com', $log->properties['identifier']);

        $payload = json_encode([
            $log->description,
            $log->properties,
            $log->old_values,
            $log->new_values,
        ]);
        $this->assertStringNotContainsString('top-secret-value', (string) $payload);
    }

    public function test_password_reset_event_is_audited(): void
    {
        $user = $this->superAdmin();

        event(new PasswordReset($user));

        $log = AuditLog::where('action', 'password_reset')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('users', $log->module);
        $this->assertSame('web', $log->user_type);
        $this->assertSame($user->id, $log->user_id);
    }

    public function test_candidat_login_is_audited_in_the_candidats_module(): void
    {
        $candidat = Candidat::create([
            'login' => 'candidat-'.uniqid(),
            'password' => 'password',
            'nom' => 'Benali',
            'prenom' => 'Sara',
            'is_active' => true,
        ]);

        event(new Login('candidat', $candidat, false));

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'candidats',
            'category' => 'authentification',
            'action' => 'login',
            'user_type' => 'candidat',
            'user_id' => $candidat->id,
        ]);
    }

    public function test_password_change_is_audited_without_any_hash(): void
    {
        $user = $this->superAdmin();

        $user->update(['password' => 'brand-new-secret']);

        $log = AuditLog::where('action', 'password_change')
            ->where('subject_type', User::class)
            ->where('subject_id', $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertNull($log->old_values);
        $this->assertNull($log->new_values);

        $payload = json_encode([
            $log->description,
            $log->properties,
            $log->old_values,
            $log->new_values,
        ]);
        $this->assertStringNotContainsString('brand-new-secret', (string) $payload);
        $this->assertStringNotContainsString((string) $user->fresh()->password, (string) $payload);
    }

    public function test_account_activation_and_deactivation_are_audited(): void
    {
        $user = $this->superAdmin();

        $user->update(['is_active' => false]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'deactivate',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);

        $user->update(['is_active' => true]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'activate',
            'subject_type' => User::class,
            'subject_id' => $user->id,
        ]);
    }

    public function test_contact_changes_are_mapped_to_the_contact_module(): void
    {
        $contact = Contact::create([
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'message' => 'Bonjour',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'contact',
            'category' => 'messages',
            'action' => 'create',
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
        ]);

        $contact->update(['is_read' => true]);

        $update = AuditLog::where('subject_type', Contact::class)
            ->where('subject_id', $contact->id)
            ->where('action', 'update')
            ->latest('id')
            ->first();

        $this->assertNotNull($update);
        $this->assertTrue((bool) $update->new_values['is_read']);
    }

    public function test_audit_logs_cannot_be_updated(): void
    {
        $this->actingAs($this->superAdmin());
        $log = AuditLog::record('create', 'Entrée immuable', ['module' => 'users']);
        $this->assertNotNull($log);

        $this->expectException(\RuntimeException::class);
        $log->update(['description' => 'Tentative de modification']);
    }

    public function test_audit_logs_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $log = AuditLog::record('create', 'Entrée immuable', ['module' => 'users']);
        $this->assertNotNull($log);

        $this->expectException(\RuntimeException::class);
        $log->delete();
    }

    public function test_pruning_removes_only_expired_logs(): void
    {
        $fresh = AuditLog::record('create', 'Entrée récente', ['module' => 'users']);
        $this->assertNotNull($fresh);

        DB::table('audit_logs')->insert([
            'user_type' => 'system',
            'action' => 'other',
            'description' => 'Entrée ancienne',
            'status' => 'success',
            'created_at' => now()->subDays(400),
            'updated_at' => now()->subDays(400),
        ]);

        $deleted = AuditLog::pruneOlderThan(365);

        $this->assertSame(1, $deleted);
        $this->assertDatabaseHas('audit_logs', ['id' => $fresh->id]);
        $this->assertDatabaseMissing('audit_logs', ['description' => 'Entrée ancienne']);
    }

    public function test_audit_center_filters_by_actor_and_subject_type(): void
    {
        $adminA = $this->superAdmin();
        $adminB = $this->makeUser('Bruno');
        $this->actingAs($adminA);

        AuditLog::record('update', 'Action de A sur finance', [
            'module' => 'finance',
            'user_type' => 'web',
            'user_id' => $adminA->id,
        ]);
        AuditLog::record('update', 'Action de B sur finance', [
            'module' => 'finance',
            'user_type' => 'web',
            'user_id' => $adminB->id,
        ]);

        Livewire::test(AuditCenter::class)
            ->set('userFilter', 'web:'.$adminB->id)
            ->assertSee('Action de B sur finance')
            ->assertDontSee('Action de A sur finance');

        $contact = Contact::create([
            'name' => 'Contact filtre',
            'email' => 'filtre@example.com',
            'message' => 'Bonjour',
        ]);

        Livewire::test(AuditCenter::class)
            ->set('subjectTypeFilter', Contact::class)
            ->assertSee('Contact filtre')
            ->assertDontSee('Action de A sur finance');

        $this->assertNotNull($contact);
        $this->assertNotNull($adminA);
    }

    public function test_module_audit_logs_filters_by_actor(): void
    {
        $adminA = $this->superAdmin();
        $adminB = $this->makeUser('Bruno');
        $this->actingAs($adminA);

        AuditLog::record('update', 'Action de A sur finance', [
            'module' => 'finance',
            'user_type' => 'web',
            'user_id' => $adminA->id,
        ]);
        AuditLog::record('update', 'Action de B sur finance', [
            'module' => 'finance',
            'user_type' => 'web',
            'user_id' => $adminB->id,
        ]);

        Livewire::test(ModuleAuditLogs::class, ['module' => 'finance'])
            ->set('userFilter', 'web:'.$adminB->id)
            ->assertSee('Action de B sur finance')
            ->assertDontSee('Action de A sur finance');

        $this->assertNotNull($adminA);
    }
}
