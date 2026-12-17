<?php

namespace App\Observers;

use App\Models\DynamicFormSubmission;
use App\Services\NotificationService;
use App\Services\WorkflowNotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Reacts to submission lifecycle transitions:
 *  - submitted  -> notify the Espace Zettat mailbox (once per submission)
 *  - approved / next_form_allowed -> unlock next form + WhatsApp the beneficiary
 *
 * Notification failures and missing legacy schema columns never break the
 * calling workflow. Marker timestamps are stored in workflow_stages and saved
 * quietly to avoid recursive observer calls.
 */
class DynamicFormSubmissionObserver
{
    public function __construct(
        protected WorkflowNotificationService $notifications,
    ) {}

    public function created(DynamicFormSubmission $submission): void
    {
        $this->safely(function () use ($submission) {
            if (! $this->supportsWorkflowStages($submission)) {
                return;
            }

            $isSubmitted = (bool) $submission->is_submitted || $submission->status === 'submitted';
            if ($isSubmitted) {
                $this->notifySubmittedOnce($submission);
            }

            if ($submission->status === 'approved' || $this->nextFormAllowed($submission)) {
                $this->handleApproval($submission, true);
            }

            if ($submission->status === 'approved') {
                $this->notifyPlatformApproved($submission);
            } elseif ($submission->status === 'rejected') {
                $this->notifyPlatformRejected($submission);
            }
        });
    }

    public function updated(DynamicFormSubmission $submission): void
    {
        $this->safely(function () use ($submission) {
            if (! $this->supportsWorkflowStages($submission)) {
                return;
            }

            $originalIsSubmitted = (bool) $submission->getOriginal('is_submitted');
            $originalStatus = $submission->getOriginal('status');
            $originalStages = $this->normalizeStages($submission->getOriginal('workflow_stages'));

            $nowSubmitted = (bool) $submission->is_submitted || $submission->status === 'submitted';
            $becameSubmitted = $nowSubmitted && (
                (! $originalIsSubmitted && (bool) $submission->is_submitted)
                || ($submission->status === 'submitted' && $originalStatus !== 'submitted' && ! $originalIsSubmitted)
            );

            if ($becameSubmitted) {
                $this->notifySubmittedOnce($submission);
            }

            $becameApproved = $submission->status === 'approved' && $originalStatus !== 'approved';
            $becameRejected = $submission->status === 'rejected' && $originalStatus !== 'rejected';
            $unlocked = $this->nextFormAllowed($submission) && empty($originalStages['next_form_allowed']);

            if ($becameApproved || $unlocked) {
                $this->handleApproval($submission, $becameApproved);
            }

            if ($becameApproved) {
                $this->notifyPlatformApproved($submission);
            }

            if ($becameRejected) {
                $this->notifyPlatformRejected($submission);
            }
        });
    }

    protected function notifySubmittedOnce(DynamicFormSubmission $submission): void
    {
        $stages = $this->normalizeStages($submission->workflow_stages);
        if (! empty($stages['submitted_email_sent_at'])) {
            return;
        }

        $handled = $this->notifications->notifyFormSubmitted($submission);
        if ($handled) {
            $this->persistStage($submission, 'submitted_email_sent_at', now()->toIso8601String());
        }

        $this->notifyPlatformSubmitted($submission);
    }

    protected function notifyPlatformSubmitted(DynamicFormSubmission $submission): void
    {
        $stages = $this->normalizeStages($submission->workflow_stages);
        if (! empty($stages['platform_notified_at'])) {
            return;
        }

        $service = app(NotificationService::class);
        $formTitle = $this->formTitle($submission);
        $candidateName = $this->candidateName($submission);
        $url = $this->submissionUrl($submission);

        $service->notify('form.submitted', [
            'title' => 'Nouveau formulaire soumis : '.$formTitle,
            'message' => $candidateName.' a soumis le formulaire « '.$formTitle.' ».',
            'url' => $url,
            'subject' => $submission,
            'dedupe' => 'form.submitted',
        ]);

        $service->notify('form.pending', [
            'title' => 'Formulaire en attente de validation : '.$formTitle,
            'message' => 'Le formulaire « '.$formTitle.' » soumis par '.$candidateName.' attend une validation administrative.',
            'url' => $url,
            'subject' => $submission,
            'dedupe' => 'form.pending',
        ]);

        $service->notify('step.completed', [
            'title' => 'Étape terminée : '.$formTitle,
            'message' => $candidateName.' a terminé l\'étape « '.$formTitle.' ».',
            'url' => $url,
            'subject' => $submission,
            'dedupe' => 'step.completed',
        ]);

        if ($service->eventDefinition('form.submitted') !== null) {
            $this->persistStage($submission, 'platform_notified_at', now()->toIso8601String());
        }
    }

    protected function notifyPlatformApproved(DynamicFormSubmission $submission): void
    {
        $formTitle = $this->formTitle($submission);
        $candidateName = $this->candidateName($submission);
        $candidat = $submission->candidat;
        $prenom = trim((string) ($candidat?->prenom ?? '')) ?: 'cher(e) bénéficiaire';

        app(NotificationService::class)->notify('form.approved', [
            'title' => 'Formulaire approuvé : '.$formTitle,
            'message' => $candidateName.' — le formulaire « '.$formTitle.' » a été approuvé.',
            'url' => $this->submissionUrl($submission),
            'subject' => $submission,
            'dedupe' => 'form.approved',
            'candidat' => $candidat,
            'candidate_title' => 'Formulaire approuvé : '.$formTitle,
            'candidate_message' => "Bonjour {$prenom}, votre formulaire « {$formTitle} » a été validé. Vous pouvez poursuivre votre parcours.",
            'candidate_url' => $this->candidateProjectUrl($submission),
        ]);
    }

    protected function notifyPlatformRejected(DynamicFormSubmission $submission): void
    {
        $formTitle = $this->formTitle($submission);
        $candidateName = $this->candidateName($submission);
        $candidat = $submission->candidat;
        $prenom = trim((string) ($candidat?->prenom ?? '')) ?: 'cher(e) bénéficiaire';
        $notes = trim((string) ($submission->review_notes ?? ''));

        $candidateMessage = "Bonjour {$prenom}, votre formulaire « {$formTitle} » a été refusé.";
        if ($notes !== '') {
            $candidateMessage .= " Corrections à apporter : {$notes}";
        }

        app(NotificationService::class)->notify('form.rejected', [
            'title' => 'Formulaire refusé : '.$formTitle,
            'message' => $candidateName.' — le formulaire « '.$formTitle.' » a été refusé.'.($notes !== '' ? ' Motif : '.$notes : ''),
            'url' => $this->submissionUrl($submission),
            'subject' => $submission,
            'dedupe' => 'form.rejected',
            'candidat' => $candidat,
            'candidate_title' => 'Formulaire refusé : '.$formTitle,
            'candidate_message' => $candidateMessage,
            'candidate_url' => $this->candidateProjectUrl($submission),
        ]);
    }

    protected function formTitle(DynamicFormSubmission $submission): string
    {
        $title = trim((string) ($submission->form?->title ?? ''));

        return $title !== '' ? $title : 'Formulaire';
    }

    protected function candidateName(DynamicFormSubmission $submission): string
    {
        $candidat = $submission->candidat;
        $name = trim(($candidat?->prenom ?? '').' '.($candidat?->nom ?? ''));

        return $name !== '' ? $name : 'Un bénéficiaire';
    }

    protected function submissionUrl(DynamicFormSubmission $submission): ?string
    {
        try {
            return route('admin.formulaires.submission.detail', $submission->id);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function candidateProjectUrl(DynamicFormSubmission $submission): ?string
    {
        if (! $submission->programe_id) {
            return null;
        }

        try {
            return route('user.project.detail', $submission->programe_id);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function handleApproval(DynamicFormSubmission $submission, bool $becameApproved): void
    {
        if ($becameApproved && ! $this->nextFormAllowed($submission)) {
            $this->persistStage($submission, 'next_form_allowed', true);
        }

        $stages = $this->normalizeStages($submission->workflow_stages);
        if (! empty($stages['whatsapp_notified_at'])) {
            return;
        }

        $this->notifications->notifyFormApproved($submission);
        $this->persistStage($submission, 'whatsapp_notified_at', now()->toIso8601String());
    }

    protected function persistStage(DynamicFormSubmission $submission, string $key, mixed $value): void
    {
        try {
            $stages = $this->normalizeStages($submission->workflow_stages);
            $stages[$key] = $value;
            $submission->workflow_stages = $stages;
            $submission->saveQuietly();
        } catch (\Throwable $e) {
            Log::warning('[Workflow] Impossible d\'enregistrer le marqueur de notification.', [
                'submission_id' => $submission->id,
                'stage' => $key,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function nextFormAllowed(DynamicFormSubmission $submission): bool
    {
        $stages = $this->normalizeStages($submission->workflow_stages);

        return (bool) ($stages['next_form_allowed'] ?? false);
    }

    protected function normalizeStages(mixed $stages): array
    {
        if (is_array($stages)) {
            return $stages;
        }

        if (is_string($stages) && trim($stages) !== '') {
            $decoded = json_decode($stages, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    protected function supportsWorkflowStages(DynamicFormSubmission $submission): bool
    {
        return Schema::hasColumn($submission->getTable(), 'workflow_stages');
    }

    protected function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            Log::warning('[Workflow] Erreur observateur de soumission ignorée.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
