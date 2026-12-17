<?php

namespace Tests\Feature\Notifications;

use App\Livewire\Admin\Notifications\NotificationCenter;
use App\Livewire\Admin\Notifications\NotificationEmails;
use App\Livewire\Admin\Notifications\NotificationSettings;
use App\Livewire\Admin\Submissions\EngagedCandidates;
use App\Livewire\Front\Notifications\CandidateBell;
use App\Mail\PlatformNotificationMail;
use App\Models\Candidat;
use App\Models\CandidatProjectAgreement;
use App\Models\DynamicForm;
use App\Models\DynamicFormSubmission;
use App\Models\NotificationEmail;
use App\Models\NotificationPreference;
use App\Models\PlatformNotification;
use App\Models\PlatformNotificationDelivery;
use App\Models\PlatformNotificationRecipient;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use App\Models\Role;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(string $role = 'super_admin'): User
    {
        return User::create([
            'nom' => 'Admin',
            'prenom' => 'Test',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function makeCandidat(array $overrides = []): Candidat
    {
        return Candidat::create(array_merge([
            'login' => 'candidat-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane'.uniqid().'@example.com',
            'phone' => '0612345678',
            'email_verified_at' => now(),
            'is_active' => true,
        ], $overrides));
    }

    private function makeForm(string $title = 'Bilan de compétences'): DynamicForm
    {
        return DynamicForm::create([
            'title' => $title,
            'slug' => 'form-'.uniqid(),
            'is_active' => true,
        ]);
    }

    public function test_form_submission_notifies_admins_and_all_active_emails_once(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();
        $form = $this->makeForm();

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'draft',
            'is_submitted' => false,
        ]);

        NotificationEmail::create(['email' => 'one@example.test', 'is_active' => true]);
        NotificationEmail::create(['email' => 'two@example.test', 'is_active' => true, 'events' => ['candidat.registered']]);
        NotificationEmail::create(['email' => 'three@example.test', 'is_active' => true]);
        NotificationEmail::create(['email' => 'inactive@example.test', 'is_active' => false]);

        $submission->update(['is_submitted' => true, 'submitted_at' => now(), 'status' => 'submitted']);

        $notification = PlatformNotification::where('event_key', 'form.submitted')->firstOrFail();
        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $notification->id,
            'recipient_type' => 'user',
            'recipient_id' => $admin->id,
        ]);

        $mails = Mail::sent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => $mail->platformNotification->event_key === 'form.submitted');
        $recipients = $mails->map(fn (PlatformNotificationMail $mail) => $mail->to[0]['address'])->sort()->values()->all();

        $this->assertContains('one@example.test', $recipients);
        $this->assertContains('two@example.test', $recipients);
        $this->assertContains('three@example.test', $recipients);
        $this->assertContains($admin->email, $recipients);
        $this->assertNotContains('inactive@example.test', $recipients);

        // Dedupe: re-saving must not create or resend anything.
        $countBefore = PlatformNotification::where('event_key', 'form.submitted')->count();
        $mailsBefore = count(Mail::sent(PlatformNotificationMail::class));
        $submission->fresh()->update(['review_notes' => 'Note interne']);
        $this->assertSame($countBefore, PlatformNotification::where('event_key', 'form.submitted')->count());
        $this->assertSame($mailsBefore, count(Mail::sent(PlatformNotificationMail::class)));

        // Other events of the submission lifecycle were also generated.
        $this->assertDatabaseHas('platform_notifications', ['event_key' => 'form.pending']);
        $this->assertDatabaseHas('platform_notifications', ['event_key' => 'step.completed']);
    }

    public function test_admin_preferences_disable_channels_independently(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();
        $form = $this->makeForm('Formulaire A');

        NotificationPreference::create([
            'user_id' => $admin->id,
            'event_key' => 'form.submitted',
            'in_app' => false,
            'mail' => true,
            'whatsapp' => false,
        ]);

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'submitted',
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        $notification = PlatformNotification::where('event_key', 'form.submitted')->firstOrFail();

        $this->assertDatabaseMissing('platform_notification_recipients', [
            'platform_notification_id' => $notification->id,
            'recipient_type' => 'user',
            'recipient_id' => $admin->id,
        ]);
        $this->assertTrue(Mail::sent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => $mail->platformNotification->event_key === 'form.submitted' && $mail->hasTo($admin->email))->isNotEmpty());

        // Now the reverse: application enabled, e-mail disabled.
        $notification->recipients()->delete();
        PlatformNotificationDelivery::where('platform_notification_id', $notification->id)->delete();
        $notification->delete();

        NotificationPreference::where('user_id', $admin->id)->where('event_key', 'form.submitted')->update([
            'in_app' => true,
            'mail' => false,
        ]);

        $form2 = $this->makeForm('Formulaire B');
        DynamicFormSubmission::create([
            'dynamic_form_id' => $form2->id,
            'candidat_id' => $candidat->id,
            'status' => 'submitted',
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        $notification2 = PlatformNotification::where('event_key', 'form.submitted')->firstOrFail();
        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $notification2->id,
            'recipient_type' => 'user',
            'recipient_id' => $admin->id,
        ]);
        $this->assertTrue(Mail::sent(PlatformNotificationMail::class, fn (PlatformNotificationMail $mail) => $mail->platformNotification->id === $notification2->id && $mail->hasTo($admin->email))->isEmpty());
    }

    public function test_notification_emails_can_be_created_edited_toggled_and_deleted(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        Livewire::test(NotificationEmails::class)
            ->call('startCreate')
            ->set('email', 'team@example.test')
            ->set('label', 'Équipe')
            ->call('save')
            ->assertHasNoErrors();

        $record = NotificationEmail::where('email', 'team@example.test')->firstOrFail();
        $this->assertTrue($record->is_active);
        $this->assertNull($record->events);

        Livewire::test(NotificationEmails::class)
            ->call('edit', $record->id)
            ->set('email', 'team2@example.test')
            ->set('allEvents', false)
            ->set('events', ['form.submitted', 'candidat.registered'])
            ->call('save')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertSame('team2@example.test', $record->email);
        $this->assertSame(['form.submitted', 'candidat.registered'], $record->events);

        Livewire::test(NotificationEmails::class)
            ->call('toggleActive', $record->id);
        $this->assertFalse($record->fresh()->is_active);

        Livewire::test(NotificationEmails::class)
            ->call('delete', $record->id);
        $this->assertDatabaseMissing('notification_emails', ['id' => $record->id]);

        // Duplicate validation
        NotificationEmail::create(['email' => 'dup@example.test', 'is_active' => true]);
        Livewire::test(NotificationEmails::class)
            ->call('startCreate')
            ->set('email', 'dup@example.test')
            ->call('save')
            ->assertHasErrors(['email']);
    }

    public function test_notification_settings_are_persisted_per_user_in_database(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        Livewire::test(NotificationSettings::class)
            ->assertSee('Paramètres des notifications')
            ->set('preferences.form__submitted.in_app', false)
            ->set('preferences.form__submitted.mail', false)
            ->call('save');

        $pref = NotificationPreference::where('user_id', $admin->id)
            ->where('event_key', 'form.submitted')
            ->firstOrFail();

        $this->assertFalse($pref->in_app);
        $this->assertFalse($pref->mail);
        $this->assertFalse($pref->whatsapp);
    }

    public function test_profile_validation_notifies_candidate_via_app_mail_and_whatsapp(): void
    {
        Mail::fake();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);
        Config::set('params.notifications.whatsapp.enabled.value', true);
        Config::set('params.notifications.whatsapp.phone_number_id.value', '123456');
        Config::set('params.notifications.whatsapp.access_token.value', 'test-token');
        Config::set('params.notifications.whatsapp.template_name.value', '');
        Config::set('params.notifications.whatsapp.default_country_code.value', '212');

        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();
        $project = ProjectsList::create(['project_name' => 'Projet Test', 'is_active' => true]);
        $agreement = CandidatProjectAgreement::create([
            'candidat_id' => $candidat->id,
            'project_id' => $project->id,
            'agreed_at' => now(),
            'project_idea' => 'Une idée de projet',
            'how_knew' => 'Via le site',
        ]);

        Livewire::actingAs($admin)
            ->test(EngagedCandidates::class)
            ->call('allowFirstForm', $agreement->id);

        $notification = PlatformNotification::where('event_key', 'profile.validated')->firstOrFail();

        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $notification->id,
            'recipient_type' => 'candidat',
            'recipient_id' => $candidat->id,
        ]);
        $this->assertDatabaseHas('platform_notification_deliveries', [
            'platform_notification_id' => $notification->id,
            'channel' => 'in_app',
            'recipient' => $candidat->email,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('platform_notification_deliveries', [
            'platform_notification_id' => $notification->id,
            'channel' => 'mail',
            'recipient' => $candidat->email,
            'status' => 'sent',
        ]);
        $this->assertDatabaseHas('platform_notification_deliveries', [
            'platform_notification_id' => $notification->id,
            'channel' => 'whatsapp',
            'recipient' => $candidat->phone,
            'status' => 'sent',
        ]);

        Http::assertSentCount(1);
    }

    public function test_profile_rejection_notifies_candidate_with_reason(): void
    {
        Mail::fake();

        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();
        $project = ProjectsList::create(['project_name' => 'Projet Test', 'is_active' => true]);
        $agreement = CandidatProjectAgreement::create([
            'candidat_id' => $candidat->id,
            'project_id' => $project->id,
            'agreed_at' => now(),
        ]);

        Livewire::actingAs($admin)
            ->test(EngagedCandidates::class)
            ->call('rejectProfile', $agreement->id, 'Dossier incomplet');

        $notification = PlatformNotification::where('event_key', 'profile.rejected')->firstOrFail();
        $this->assertStringContainsString('Dossier incomplet', $notification->message);

        $submission = ProjectsSubmission::where('candidat_id', $candidat->id)->firstOrFail();
        $this->assertSame('rejected', $submission->review_status);
        $this->assertNull($submission->positioning_interview_validated_at);
        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $notification->id,
            'recipient_type' => 'candidat',
            'recipient_id' => $candidat->id,
        ]);
    }

    public function test_mail_failure_is_recorded_in_history(): void
    {
        $this->makeAdmin();
        NotificationEmail::create(['email' => 'fail@example.test', 'is_active' => true]);

        Mail::shouldReceive('to')->andReturnSelf();
        Mail::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));

        app(NotificationService::class)->notify('candidat.registered', [
            'title' => 'Nouveau candidat inscrit',
            'message' => 'Test échec',
        ]);

        $delivery = PlatformNotificationDelivery::where('channel', 'mail')
            ->where('recipient', 'fail@example.test')
            ->firstOrFail();

        $this->assertSame('failed', $delivery->status);
        $this->assertStringContainsString('SMTP down', $delivery->error);
    }

    public function test_notification_center_marks_notifications_read_and_unread(): void
    {
        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();

        app(NotificationService::class)->notify('candidat.registered', [
            'title' => 'Nouveau candidat inscrit',
            'message' => 'Jane Doe vient de s\'inscrire.',
            'url' => route('admin.candidats.show', $candidat->id),
            'subject' => $candidat,
        ]);

        $recipient = PlatformNotificationRecipient::where('recipient_type', 'user')
            ->where('recipient_id', $admin->id)
            ->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(NotificationCenter::class)
            ->assertSee('Nouveau candidat inscrit')
            ->call('markAsRead', $recipient->id);

        $this->assertNotNull($recipient->fresh()->read_at);

        Livewire::test(NotificationCenter::class)
            ->call('markAsUnread', $recipient->id);

        $this->assertNull($recipient->fresh()->read_at);

        $this->get(route('admin.notifications.index'))->assertOk()->assertSee('Centre de notifications');
    }

    public function test_candidate_receives_in_app_notifications(): void
    {
        $candidat = $this->makeCandidat();

        app(NotificationService::class)->notify('profile.validated', [
            'title' => 'Profil validé',
            'message' => 'Vous pouvez accéder au bilan de compétences.',
            'subject' => $candidat,
            'candidat' => $candidat,
            'candidate_title' => 'Profil validé — accès au bilan de compétences',
            'candidate_message' => 'Vous pouvez accéder au bilan de compétences.',
            'candidate_url' => route('user.notifications'),
            'dedupe' => 'test-validated',
        ]);

        $this->actingAs($candidat, 'candidat');

        $this->get(route('user.notifications'))
            ->assertOk()
            ->assertSee('Profil validé — accès au bilan de compétences');

        Livewire::test(CandidateBell::class)
            ->call('toggle')
            ->assertSee('Profil validé — accès au bilan de compétences')
            ->assertSee('Nouveau');
    }

    public function test_form_approval_and_rejection_notify_candidate(): void
    {
        Mail::fake();

        $candidat = $this->makeCandidat();
        $form = $this->makeForm('Formulaire X');

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'draft',
            'is_submitted' => false,
        ]);

        $submission->update(['status' => 'submitted', 'is_submitted' => true, 'submitted_at' => now()]);
        $submission->update(['status' => 'approved']);

        $approved = PlatformNotification::where('event_key', 'form.approved')->firstOrFail();
        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $approved->id,
            'recipient_type' => 'candidat',
            'recipient_id' => $candidat->id,
        ]);

        $submission->fresh()->update([
            'status' => 'rejected',
            'review_notes' => 'Merci de compléter la section 2.',
        ]);

        $rejected = PlatformNotification::where('event_key', 'form.rejected')->firstOrFail();
        $this->assertStringContainsString('Merci de compléter la section 2.', $rejected->message);
        $this->assertDatabaseHas('platform_notification_recipients', [
            'platform_notification_id' => $rejected->id,
            'recipient_type' => 'candidat',
            'recipient_id' => $candidat->id,
        ]);
    }

    public function test_notifications_routes_require_permission(): void
    {
        $user = User::create([
            'nom' => 'NoAccess',
            'prenom' => 'User',
            'email' => 'noaccess-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // Users without admin access are redirected by AdminMiddleware.
        $this->actingAs($user)
            ->get(route('admin.notifications.index'))
            ->assertRedirect();

        // An admin role without the notifications module gets a 403.
        Role::firstOrCreate(
            ['name' => 'notifications_denied'],
            [
                'label' => 'Notifications denied',
                'color' => 'blue',
                'is_system' => false,
                'can_access_admin' => true,
            ]
        );
        Role::clearPermissionCache();

        $restricted = User::create([
            'nom' => 'Restricted',
            'prenom' => 'User',
            'email' => 'restricted-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'notifications_denied',
            'is_active' => true,
        ]);
        $restricted->syncRoleNames(['notifications_denied']);

        $this->actingAs($restricted)
            ->get(route('admin.notifications.index'))
            ->assertForbidden();

        $admin = $this->makeAdmin();
        $this->actingAs($admin)
            ->get(route('admin.notifications.settings'))
            ->assertOk()
            ->assertSee('Paramètres des notifications');
    }
}
