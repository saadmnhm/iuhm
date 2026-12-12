<?php

namespace Tests\Feature\DeveloperNotes;

use App\Livewire\Admin\DeveloperNotes\DeveloperNoteManager;
use App\Livewire\Admin\Notifications\NotificationBell;
use App\Models\DeveloperNote;
use App\Models\DeveloperNoteRead;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\Permissions\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeveloperNoteTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $roleName, array $permissions = [], bool $canAccessAdmin = true): User
    {
        Role::firstOrCreate(
            ['name' => $roleName],
            [
                'label' => ucfirst(str_replace('_', ' ', $roleName)),
                'color' => 'blue',
                'is_system' => false,
                'can_access_admin' => $canAccessAdmin,
            ]
        );

        foreach ($permissions as [$module, $category, $action]) {
            RolePermission::create([
                'role_name' => $roleName,
                'module_key' => $module,
                'category' => $category,
                'action' => $action,
            ]);
        }

        Role::clearPermissionCache();

        $user = User::create([
            'nom' => 'Notes',
            'prenom' => ucfirst($roleName),
            'email' => $roleName.'-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => $roleName,
            'is_active' => true,
        ]);
        $user->syncRoleNames([$roleName]);

        return $user;
    }

    private function note(array $attributes = []): DeveloperNote
    {
        return DeveloperNote::create(array_merge([
            'title' => 'Nouvelle page de suivi',
            'version' => 'v1.2.0',
            'category' => 'feature',
            'body' => 'Une nouvelle page permet de suivre les candidatures en temps réel.',
            'published_at' => now(),
        ], $attributes));
    }

    public function test_published_note_is_unread_until_the_admin_opens_it(): void
    {
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);
        $note = $this->note();

        $this->assertSame(1, DeveloperNote::unreadCountFor($admin));

        DeveloperNote::markReadBy($admin, $note->id);

        $this->assertSame(0, DeveloperNote::unreadCountFor($admin));
        $this->assertDatabaseHas('developer_note_reads', [
            'developer_note_id' => $note->id,
            'user_id' => $admin->id,
        ]);

        $second = $this->note(['title' => 'Deuxième note']);
        $this->assertSame(1, DeveloperNote::unreadCountFor($admin));

        DeveloperNote::markAllReadFor($admin);
        $this->assertSame(0, DeveloperNote::unreadCountFor($admin));
        $this->assertSame(1, DeveloperNoteRead::where('user_id', $admin->id)->where('developer_note_id', $second->id)->count());
    }

    public function test_draft_notes_do_not_create_notifications(): void
    {
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);

        $this->note(['published_at' => null]);
        $this->note(['published_at' => now()->addDay()]);

        $this->assertSame(0, DeveloperNote::unreadCountFor($admin));
    }

    public function test_notification_bell_shows_the_red_dot_and_marks_the_note_read(): void
    {
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);
        $this->actingAs($admin);

        $note = $this->note();

        Livewire::test(NotificationBell::class)
            ->call('toggle')
            ->assertSee($note->title)
            ->assertSee('1 non lue(s)')
            ->assertSee('Nouveau');

        Livewire::test(NotificationBell::class)
            ->call('toggle')
            ->call('openNote', $note->id)
            ->assertSee('Nouvelle page de suivi')
            ->assertSee('Une nouvelle page permet de suivre les candidatures');

        $this->assertDatabaseHas('developer_note_reads', [
            'developer_note_id' => $note->id,
            'user_id' => $admin->id,
        ]);
        $this->assertSame(0, DeveloperNote::unreadCountFor($admin));
    }

    public function test_admin_with_view_only_cannot_publish_but_can_read_notes(): void
    {
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);
        $this->actingAs($admin);

        $note = $this->note();

        Livewire::test(DeveloperNoteManager::class)
            ->assertSee($note->title)
            ->assertViewHas('canAdd', false)
            ->assertViewHas('canPublish', false);
    }

    public function test_developer_with_publish_permission_creates_a_notification(): void
    {
        $developer = $this->makeUser('developer', [
            ['developer_notes', 'notes', 'view'],
            ['developer_notes', 'notes', 'add'],
            ['developer_notes', 'notes', 'edit'],
            ['developer_notes', 'notes', 'publish'],
        ]);
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);

        $this->actingAs($developer);

        Livewire::test(DeveloperNoteManager::class)
            ->call('openCreate')
            ->set('title', 'Filtres avancés des soumissions')
            ->set('version', 'v2.0.0')
            ->set('category', 'improvement')
            ->set('body', 'Les filtres avancés sont maintenant disponibles sur la page des soumissions.')
            ->set('publishNow', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $note = DeveloperNote::where('title', 'Filtres avancés des soumissions')->firstOrFail();
        $this->assertNotNull($note->published_at);
        $this->assertSame($developer->id, $note->created_by);

        // The author sees their own note as read, but other admins get a notification.
        $this->assertSame(0, DeveloperNote::unreadCountFor($developer));
        $this->assertSame(1, DeveloperNote::unreadCountFor($admin));

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'developer_notes',
            'category' => 'notes',
            'action' => 'publish',
        ]);
    }

    public function test_publish_action_turns_a_draft_into_a_notification(): void
    {
        $developer = $this->makeUser('developer', [
            ['developer_notes', 'notes', 'view'],
            ['developer_notes', 'notes', 'publish'],
        ]);
        $admin = $this->makeUser('admin_viewer', [['developer_notes', 'notes', 'view']]);

        $draft = $this->note(['title' => 'Brouillon à publier', 'published_at' => null]);

        $this->actingAs($developer);

        Livewire::test(DeveloperNoteManager::class)
            ->call('publishNote', $draft->id)
            ->assertHasNoErrors();

        $this->assertNotNull($draft->fresh()->published_at);
        $this->assertSame(1, DeveloperNote::unreadCountFor($admin));
        $this->assertSame(0, DeveloperNote::unreadCountFor($developer));
    }

    public function test_user_without_module_permission_is_forbidden(): void
    {
        $user = $this->makeUser('no_notes', []);

        $this->actingAs($user)
            ->get('/admin/console/developer-notes')
            ->assertForbidden();
    }

    public function test_permission_catalog_exposes_the_developer_notes_module(): void
    {
        $grouped = PermissionCatalog::grouped();

        $this->assertArrayHasKey('developer_notes', $grouped['Audit & Système']);
        $this->assertArrayHasKey('notes', $grouped['Audit & Système']['developer_notes']['categories']);
        $this->assertArrayHasKey('publish', $grouped['Audit & Système']['developer_notes']['categories']['notes']['actions']);
    }
}
