<?php

namespace Tests\Feature;

use App\Mail\FormSubmittedNotification;
use App\Models\Candidat;
use App\Models\DynamicForm;
use App\Models\DynamicFormSubmission;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WorkflowNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeContext(array $candidatAttributes = []): array
    {
        $form = DynamicForm::create([
            'title' => 'Bilan de compétences',
            'slug' => 'bilan-de-competences',
            'is_active' => true,
        ]);

        $candidat = Candidat::create(array_merge([
            'login' => 'candidat-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane'.uniqid().'@example.com',
            'phone' => '0612345678',
        ], $candidatAttributes));

        return [$form, $candidat];
    }

    public function test_submission_sends_email_to_configured_mailbox_once(): void
    {
        Mail::fake();
        Config::set('params.notifications.workflow.submission_email.value', 'espace.zettat@example.test');
        Config::set('params.notifications.workflow.notify_on_submit.value', true);

        [$form, $candidat] = $this->makeContext();

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'draft',
            'is_submitted' => false,
        ]);

        Mail::assertNothingSent();

        $submission->update([
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        Mail::assertSentCount(1);
        Mail::assertSent(FormSubmittedNotification::class, function (FormSubmittedNotification $mail) {
            return $mail->hasTo('espace.zettat@example.test')
                && $mail->formTitle === 'Bilan de compétences'
                && $mail->candidatName === 'Jane Doe';
        });

        $stages = $submission->fresh()->workflow_stages;
        $this->assertIsArray($stages);
        $this->assertArrayHasKey('submitted_email_sent_at', $stages);

        // Subsequent edits must not resend the submission e-mail.
        $submission->fresh()->update(['review_notes' => 'Note interne']);
        Mail::assertSentCount(1);

        $html = Mail::sent(FormSubmittedNotification::class)->first()->render();
        $this->assertStringContainsString('Bilan de compétences', $html);
        $this->assertStringContainsString('Jane Doe', $html);
    }

    public function test_submission_email_can_be_disabled(): void
    {
        Mail::fake();
        Config::set('params.notifications.workflow.notify_on_submit.value', false);

        [$form, $candidat] = $this->makeContext();

        DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'submitted',
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        Mail::assertNothingSent();
    }

    public function test_approval_unlocks_next_form_and_sends_whatsapp_once(): void
    {
        Mail::fake();
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        Config::set('params.notifications.whatsapp.enabled.value', true);
        Config::set('params.notifications.whatsapp.phone_number_id.value', '123456');
        Config::set('params.notifications.whatsapp.access_token.value', 'test-token');
        Config::set('params.notifications.whatsapp.api_version.value', 'v20.0');
        Config::set('params.notifications.whatsapp.template_name.value', '');
        Config::set('params.notifications.whatsapp.default_country_code.value', '212');

        [$form, $candidat] = $this->makeContext();

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'draft',
            'is_submitted' => false,
        ]);

        $submission->update([
            'status' => 'submitted',
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        $mailCountAfterSubmit = count(Mail::sent(FormSubmittedNotification::class));

        $submission->update(['status' => 'approved']);

        $fresh = $submission->fresh();
        $this->assertTrue((bool) ($fresh->workflow_stages['next_form_allowed'] ?? false));
        $this->assertArrayHasKey('whatsapp_notified_at', $fresh->workflow_stages);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://graph.facebook.com/v20.0/123456/messages'
                && $request['to'] === '212612345678'
                && $request['type'] === 'text'
                && str_contains($request['text']['body'], 'validé')
                && str_contains($request['text']['body'], 'formulaire suivant');
        });

        // Re-saving an already approved submission must not send a duplicate message.
        $fresh->update(['review_notes' => 'Validation finale']);
        Http::assertSentCount(1);
        $this->assertSame($mailCountAfterSubmit, count(Mail::sent(FormSubmittedNotification::class)));
    }

    public function test_whatsapp_falls_back_to_log_without_api_call_when_disabled(): void
    {
        Mail::fake();
        Http::fake();
        Config::set('params.notifications.whatsapp.enabled.value', false);

        [$form, $candidat] = $this->makeContext();

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'status' => 'submitted',
            'is_submitted' => true,
            'submitted_at' => now(),
        ]);

        $submission->update(['status' => 'approved']);

        Http::assertNothingSent();
        $this->assertTrue((bool) ($submission->fresh()->workflow_stages['next_form_allowed'] ?? false));
        $this->assertArrayHasKey('whatsapp_notified_at', $submission->fresh()->workflow_stages);
    }

    public function test_whatsapp_service_normalizes_local_phone_numbers(): void
    {
        Config::set('params.notifications.whatsapp.default_country_code.value', '212');

        $service = app(WhatsAppService::class);

        $this->assertSame('212612345678', $service->normalizePhone('0612345678'));
        $this->assertSame('212612345678', $service->normalizePhone('+212 6 12 34 56 78'));
        $this->assertSame('212612345678', $service->normalizePhone('612345678'));
        $this->assertSame('33612345678', $service->normalizePhone('0033612345678'));
        $this->assertNull($service->normalizePhone('   '));
    }
}
