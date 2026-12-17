<?php

namespace App\Observers;

use App\Models\DynamicFormSubmission;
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
            $unlocked = $this->nextFormAllowed($submission) && empty($originalStages['next_form_allowed']);

            if ($becameApproved || $unlocked) {
                $this->handleApproval($submission, $becameApproved);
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
