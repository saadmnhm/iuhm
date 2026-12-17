<?php

namespace App\Services;

use App\Mail\FormSubmittedNotification;
use App\Models\DynamicFormSubmission;
use App\Support\Params;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Coordinates workflow notifications (admin e-mail on submit, WhatsApp on approval).
 * Every failure is logged and swallowed so submissions/approvals never break.
 */
class WorkflowNotificationService
{
    public function __construct(
        protected WhatsAppService $whatsApp,
    ) {}

    public function notifyFormSubmitted(DynamicFormSubmission $submission): bool
    {
        if (! Params::bool('notifications.workflow.notify_on_submit', true)) {
            return false;
        }

        $recipient = trim(Params::string('notifications.workflow.submission_email', 'contact@iuhm.org'));
        if ($recipient === '') {
            Log::warning('[Workflow] Aucune adresse e-mail de réception configurée pour les soumissions.');

            return false;
        }

        try {
            Mail::to($recipient)->send(new FormSubmittedNotification($submission));

            return true;
        } catch (\Throwable $e) {
            Log::warning('[Workflow] Échec de l\'e-mail de soumission.', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function notifyFormApproved(DynamicFormSubmission $submission): bool
    {
        if (! Params::bool('notifications.workflow.whatsapp_on_approval', true)) {
            return false;
        }

        try {
            $candidat = $submission->candidat;
            if (! $candidat) {
                Log::info('[Workflow] Bénéficiaire introuvable pour la notification WhatsApp.', [
                    'submission_id' => $submission->id,
                ]);

                return false;
            }

            $phone = trim((string) ($candidat->phone ?? ''));
            if ($phone === '') {
                Log::info('[Workflow] Bénéficiaire sans numéro de téléphone, WhatsApp ignoré.', [
                    'submission_id' => $submission->id,
                    'candidat_id' => $candidat->id,
                ]);

                return false;
            }

            $formTitle = trim((string) ($submission->form?->title ?? ''));
            $formTitle = $formTitle !== '' ? $formTitle : 'votre formulaire';
            $prenom = trim((string) ($candidat->prenom ?? ''));

            $message = sprintf(
                "Bonjour %s, votre formulaire « %s » a été validé par l'équipe IUHM. Le formulaire suivant est désormais accessible dans votre espace. — Espace Zettat (IUHM)",
                $prenom !== '' ? $prenom : 'cher(e) bénéficiaire',
                $formTitle
            );

            return $this->whatsApp->send($phone, $message, [
                $prenom !== '' ? $prenom : 'cher(e) bénéficiaire',
                $formTitle,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Workflow] Échec de la notification WhatsApp de validation.', [
                'submission_id' => $submission->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
