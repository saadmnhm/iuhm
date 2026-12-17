<?php

namespace App\Livewire\Admin\Candidat;

use App\Models\AdminActivityLog;
use App\Models\Candidat;
use App\Models\CandidatEvaluationGrid;
use App\Models\CandidatFormulaireOrder;
use App\Models\DynamicFormSubmission;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use App\Models\SubmissionHistory;
use App\Models\User;
use App\Services\FormSubmissionService;
use App\Services\NotificationService;
use App\Support\Params;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class CandidatSubmissions extends Component
{
    private const SUBMISSION_STATUS_VALUES = ['draft', 'submitted', 'in_review', 'approved', 'rejected'];

    public $candidat;

    public $candidatId;

    public $candidatSubmissions;

    public $projectId;

    public $project;

    public $is_evaluated;

    public $statistics = [];

    public $submissions = [];

    public $dynamicSubmissions = []; // Changed to array to prevent overwriting

    public array $customOrders = [];

    public array $globalOrders = [];

    public array $lockedOrders = [];

    // Candidat-level review modal
    public bool $showReviewModal = false;

    public string $reviewStatus = 'in_review';

    public ?int $reviewerId = null;

    public string $reviewNotes = '';

    public array $admins = [];

    // Fiche modal
    public bool $showFicheModal = false;

    public string $formationRanking = '';

    public string $positioningInterviewNotes = '';

    // Submission workflow modal
    public bool $showWorkflowModal = false;

    public ?int $workflowSubmissionId = null;

    public string $workflowStatus = 'in_review';

    public string $workflowComment = '';

    public bool $stageFormationValidated = false;

    public bool $stageCandidateInFormation = false;

    public bool $stageAdministrativeValidated = false;

    public bool $workflowIsLastForm = false;

    public bool $workflowAlreadyAllowed = false;

    public array $workflowHistory = [];

    public function mount($id, $projectId = null)
    {
        $this->candidatId = $id;
        $this->candidat = Candidat::with('reviewer')->findOrFail($id);
        $this->formationRanking = (string) ($this->candidat->formation_ranking ?? '');

        // Optimized: Select nom and prenom, and map to a 'name' key so the frontend array structure remains identical
        $this->admins = User::select('id', 'nom', 'prenom')
            ->orderBy('nom')
            ->get()
            ->map(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => trim($user->nom.' '.$user->prenom),
                ];
            })
            ->toArray();

        // Get project from URL when provided and valid for this candidat; fallback to first available
        $requestedProjectId = $projectId !== null ? (int) $projectId : null;

        $projectExistsForCandidat = false;
        if ($requestedProjectId) {
            $projectExistsForCandidat = DynamicFormSubmission::where('candidat_id', $id)
                ->where('programe_id', $requestedProjectId)
                ->exists();
        }

        if ($projectExistsForCandidat) {
            $this->projectId = $requestedProjectId;
        } else {
            $firstSubmission = DynamicFormSubmission::where('candidat_id', $id)
                ->whereNotNull('programe_id')
                ->first();
            $firstProjectSubmission = $firstSubmission ? null : ProjectsSubmission::where('candidat_id', $id)
                ->whereNotNull('programe_id')
                ->first();
            $this->projectId = $firstSubmission->programe_id ?? $firstProjectSubmission->programe_id ?? null;
        }

        $this->project = $this->projectId
            ? ProjectsList::with('formulaires')->findOrFail($this->projectId)
            : null;

        if ($this->projectId) {
            $this->candidatSubmissions = ProjectsSubmission::firstOrCreate(
                [
                    'candidat_id' => $this->candidatId,
                    'programe_id' => $this->projectId,
                ],
                [
                    'review_status' => 'in_review',
                ]
            );
        } else {
            $this->candidatSubmissions = null;
        }

        // Legacy form submissions
        $formService = app(FormSubmissionService::class);
        $this->submissions = $formService->getCandidatSubmissions($this->candidatId);

        // Populate form data using the single source of truth
        $this->loadFormData();
    }

    public function openReviewModal(): void
    {
        $this->reviewerId = $this->candidatSubmissions->reviewed_by ?: auth()->id();
        $this->reviewStatus = $this->candidatSubmissions->review_status ?? 'in_review';
        $this->reviewNotes = $this->candidatSubmissions->review_notes ?? '';
        $this->showReviewModal = true;
    }

    public function updateFormSubmissionStatus(int $submissionId, string $status): void
    {
        $allowedStatuses = ['in_review', 'approved', 'rejected'];

        if (! in_array($status, $allowedStatuses, true)) {
            session()->flash('error', 'Statut invalide.');

            return;
        }

        $submission = DynamicFormSubmission::findOrFail($submissionId);
        $submission->update([
            'status' => $status,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
            'review_notes' => $submission->review_notes,
        ]);

        $this->loadFormData();
        session()->flash('success', 'Statut mis à jour avec succès.');
    }

    public function submitReview(): void
    {
        $this->reviewStatus = $this->reviewStatus ?: 'in_review';
        $this->reviewerId = $this->reviewerId ?: auth()->id();

        $this->validate([
            'reviewStatus' => 'required|in:in_review,approved,rejected',
            'reviewerId' => 'nullable|integer|exists:users,id',
        ]);

        $oldStatus = $this->candidatSubmissions->review_status;
        $oldReviewer = $this->candidatSubmissions->reviewed_by;

        try {
            $this->candidatSubmissions->update([
                'reviewed_by' => $this->reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $this->reviewNotes ?: null,
                'review_status' => $this->reviewStatus,
            ]);

            // Log history
            if ($oldStatus !== $this->reviewStatus) {
                SubmissionHistory::log(Candidat::class, $this->candidat->id, 'status_changed', $oldStatus, $this->reviewStatus, $this->reviewNotes);
            }
            if ($oldReviewer != $this->reviewerId) {
                $reviewer = User::find($this->reviewerId);
                $reviewerName = $reviewer ? trim($reviewer->nom.' '.$reviewer->prenom) : 'N/A';
                SubmissionHistory::log(Candidat::class, $this->candidat->id, 'reviewer_assigned', null, $reviewerName, null);
            }

            $this->candidatSubmissions->refresh();
            $this->candidat = Candidat::with('reviewer')->findOrFail($this->candidatId);
            $this->loadFormData();

            AdminActivityLog::log(
                'candidat_review_submitted',
                "Submitted review for candidat: {$this->candidat->nom} {$this->candidat->prenom} (status: {$this->reviewStatus})",
                Candidat::class,
                $this->candidat->id
            );

            $this->showReviewModal = false;
            session()->flash('success', 'Révision assignée avec succès.');
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Impossible d’enregistrer la révision. Veuillez réessayer.');
        }
    }

    public function saveComment(): void
    {
        $this->validate([
            'workflowSubmissionId' => 'required|integer|exists:dynamic_form_submissions,id',
            'workflowComment' => 'required|string|min:3|max:2000',
        ], [
            'workflowComment.required' => 'Un commentaire est obligatoire.',
        ]);

        $submission = DynamicFormSubmission::findOrFail($this->workflowSubmissionId);
        $oldComment = $submission->review_notes;

        $submission->update([
            'review_notes' => $this->workflowComment,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
        ]);

        SubmissionHistory::log(
            DynamicFormSubmission::class,
            $submission->id,
            'submission_updated',
            (string) $oldComment,
            (string) $this->workflowComment,
            $this->workflowComment
        );

        $this->loadFormData();
        $this->candidatSubmissions->refresh();

        session()->flash('success', 'Commentaire enregistré.');
    }

    public function loadFormData(): void
    {
        if (! $this->project) {
            return;
        }

        // Optimized: Fetch custom orders once and key by formulaire_id
        $customOrdersMap = CandidatFormulaireOrder::where('candidat_id', $this->candidatId)
            ->where('programe_id', $this->projectId)
            ->get()
            ->keyBy('formulaire_id');

        // Optimized: Fetch all relevant submissions once (Fixing N+1)
        $submissions = DynamicFormSubmission::with('reviewer')
            ->where('programe_id', $this->projectId)
            ->where('candidat_id', $this->candidatId)
            ->get();

        $submissionsMap = $submissions->keyBy('dynamic_form_id');
        $submissionIds = $submissions->pluck('id')->filter()->values()->all();

        // Fetch history for each submission once
        $submissionHistories = SubmissionHistory::where('subject_type', DynamicFormSubmission::class)
            ->whereIn('subject_id', $submissionIds)
            ->with('changedByUser')
            ->latest()
            ->get()
            ->groupBy('subject_id');

        // Optimized: Fetch programe_formulaire data once
        $programeFormulaires = DB::table('programe_formulaire')
            ->where('programe_id', $this->projectId)
            ->orderByDesc('updated_at')
            ->get()
            ->groupBy('formulaire_id');

        $statusLabels = [
            'draft' => 'Brouillon',
            'submitted' => 'Soumis',
            'in_review' => 'En révision',
            'approved' => 'Approuvé',
            'rejected' => 'Rejeté',
        ];

        $attachedForm = [];
        $submissionsByFormulaire = [];

        foreach ($this->project->formulaires as $formulaire) {
            $sub = $submissionsMap->get($formulaire->id);

            // Store the program formulaires specifically for this iteration
            $this->dynamicSubmissions[$formulaire->id] = $programeFormulaires->get($formulaire->id) ?? collect();

            $count = $sub ? 1 : 0;
            $completed = $sub && in_array($sub->status, Params::get('students.workflow.locked_statuses', ['submitted', 'in_review', 'approved'])) ? 1 : 0;

            $submissionsByFormulaire[] = [
                'id' => $formulaire->id,
                'title' => $formulaire->title,
                'icon' => $formulaire->icon,
                'color' => $formulaire->color,
                'total' => $count,
                'completed' => $completed,
                'is_active' => $formulaire->pivot->status === 'active',
            ];

            $effectiveOrder = $customOrdersMap->has($formulaire->id)
                ? (int) $customOrdersMap->get($formulaire->id)->order
                : (int) $formulaire->pivot->order;

            $this->globalOrders[$formulaire->id] = (int) $formulaire->pivot->order;
            $this->customOrders[$formulaire->id] = $effectiveOrder;
            $this->lockedOrders[$formulaire->id] = (bool) (
                ($sub?->is_submitted ?? false)
                || in_array($sub?->status, Params::get('students.workflow.locked_statuses', ['submitted', 'in_review', 'approved']), true)
            );

            $attachedForm[] = [
                'id' => $formulaire->id,
                'submission_id' => $sub?->id,
                'title' => $formulaire->title,
                'icon' => $formulaire->icon,
                'color' => $formulaire->color,
                'order' => $effectiveOrder,
                'global_order' => (int) $formulaire->pivot->order,
                'has_custom_order' => $customOrdersMap->has($formulaire->id),
                'completed' => $completed,
                'is_active' => $formulaire->pivot->status,
                'actual_status' => $sub?->status,
                'is_submitted' => $sub?->is_submitted ?? 0,
                'status_label' => $sub?->status
                    ? ($statusLabels[$sub->status] ?? ucfirst($sub->status))
                    : 'Non soumis',
                'programe' => ['project_name' => $this->project->project_name ?? 'N/A'],
                'created_at' => $sub?->created_at?->format('d/m/Y H:i'),
                'submitted_at' => $sub?->submitted_at?->format('d/m/Y H:i'),
                'review_notes' => $sub?->review_notes,
                'history' => collect($submissionHistories->get($sub?->id ?? 0) ?? [])->map(function ($h) {
                    return [
                        'by' => $h->changedByUser ? trim($h->changedByUser->nom.' '.$h->changedByUser->prenom) : 'Système',
                        'at' => $h->created_at?->format('d/m/Y H:i'),
                        'notes' => $h->notes,
                        'action' => $h->action,
                    ];
                })->values()->toArray(),
                'all_stages_validated' => $this->allWorkflowStagesValidated($sub?->workflow_stages),
                'next_form_allowed' => $this->isNextFormAllowed($sub?->workflow_stages),
            ];
        }

        $attachedForm = collect($attachedForm)
            ->sortBy([['order', 'asc'], ['global_order', 'asc'], ['id', 'asc']])
            ->values()
            ->toArray();

        $attachedForm = $this->addFormPositionFlags($attachedForm);

        $this->statistics = [
            'by_formulaire' => $submissionsByFormulaire,
            'form_attached' => $attachedForm,
        ];
    }

    protected function addFormPositionFlags(array $attachedForm): array
    {
        $activeForms = collect($attachedForm)
            ->where('is_active', 'active')
            ->values();

        $lastFormId = $activeForms->isNotEmpty()
            ? (int) ($activeForms->last()['id'] ?? 0)
            : null;

        return collect($attachedForm)
            ->map(function (array $form) use ($lastFormId) {
                $isLastForm = $lastFormId !== null && (int) ($form['id'] ?? 0) === $lastFormId;
                $nextAllowed = (bool) ($form['next_form_allowed'] ?? false);

                $form['is_last_form'] = $isLastForm;
                $form['can_authorize_next'] = ! $isLastForm && ! $nextAllowed;

                return $form;
            })
            ->toArray();
    }

    public function saveCustomOrders(): void
    {
        if (! $this->projectId || ! $this->project) {
            session()->flash('success', 'Aucun projet disponible pour configurer l\'ordre.');

            return;
        }

        $allowedFormIds = $this->project->formulaires->pluck('id')->map(fn ($id) => (int) $id)->toArray();

        DB::transaction(function () use ($allowedFormIds) {
            foreach ($allowedFormIds as $formId) {
                if (($this->lockedOrders[$formId] ?? false) === true) {
                    continue;
                }

                $value = $this->customOrders[$formId] ?? $this->globalOrders[$formId] ?? 1;
                $order = max(1, (int) $value);
                $globalOrder = (int) ($this->globalOrders[$formId] ?? 1);

                if ($order === $globalOrder) {
                    CandidatFormulaireOrder::where('candidat_id', $this->candidatId)
                        ->where('programe_id', $this->projectId)
                        ->where('formulaire_id', $formId)
                        ->delete();

                    continue;
                }

                CandidatFormulaireOrder::updateOrCreate(
                    [
                        'candidat_id' => $this->candidatId,
                        'programe_id' => $this->projectId,
                        'formulaire_id' => $formId,
                    ],
                    [
                        'order' => $order,
                    ]
                );
            }
        });

        $this->loadFormData();
        session()->flash('success', 'Ordre personnalisé enregistré avec succès (hors formulaires déjà soumis).');
    }

    public function validatePositioningInterview(): void
    {
        if (! $this->projectId || ! $this->candidatSubmissions) {
            session()->flash('error', 'Aucun projet associé à ce candidat.');

            return;
        }

        $this->validate([
            'positioningInterviewNotes' => 'nullable|string|max:2000',
        ]);

        $notes = trim($this->positioningInterviewNotes) ?: null;

        $this->candidatSubmissions->update([
            'positioning_interview_validated_at' => now(),
            'positioning_interview_validated_by' => auth()->id(),
            'positioning_interview_notes' => $notes,
        ]);

        SubmissionHistory::log(
            ProjectsSubmission::class,
            $this->candidatSubmissions->id,
            'positioning_interview_validated',
            null,
            now()->format('d/m/Y H:i'),
            $notes ?: 'Entretien de positionnement validé.'
        );

        AdminActivityLog::log(
            'positioning_interview_validated',
            "Entretien de positionnement validé pour le candidat : {$this->candidat->nom} {$this->candidat->prenom}",
            Candidat::class,
            $this->candidat->id
        );

        try {
            $candidat = $this->candidat;
            $prenom = trim((string) ($candidat->prenom ?? '')) ?: 'cher(e) bénéficiaire';
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Un candidat';

            app(NotificationService::class)->notify('profile.validated', [
                'title' => 'Profil validé : '.$name,
                'message' => "Le profil de {$name} a été validé après l'entretien de positionnement. L'accès au bilan de compétences est débloqué.",
                'url' => route('admin.candidats.show', $candidat->id),
                'subject' => $this->candidatSubmissions,
                'dedupe' => 'profile-validated-'.$this->candidatSubmissions->id.'-'.now()->format('YmdHis'),
                'candidat' => $candidat,
                'candidate_title' => 'Profil validé — accès au bilan de compétences',
                'candidate_message' => "Bonjour {$prenom}, votre profil a été validé à l'issue de votre entretien de positionnement. Vous pouvez désormais accéder au premier formulaire : le bilan de compétences.",
                'candidate_url' => route('user.project.detail', $this->projectId),
            ]);
        } catch (\Throwable) {
        }

        $this->candidatSubmissions->refresh();
        $this->positioningInterviewNotes = '';
        session()->flash('success', 'Entretien de positionnement validé. Le candidat peut accéder au premier formulaire.');
    }

    public function openFicheModal(): void
    {
        $this->showFicheModal = true;
    }

    public function toggleFormationReview(): void
    {
        if ($this->candidatSubmissions) {
            $this->candidatSubmissions->update([
                'require_formation_review' => ! $this->candidatSubmissions->require_formation_review,
            ]);
            $this->candidatSubmissions->refresh();

            $status = $this->candidatSubmissions->require_formation_review ? 'activée' : 'désactivée';
            session()->flash('message', "La demande d'avis de formation a été $status.");
            $this->dispatch('close-modal');
        }
    }

    public function saveCandidatSettings(): void
    {
        $this->validate([
            'formationRanking' => 'nullable|string|max:5000',
        ]);

        $this->candidat->update([
            'formation_ranking' => $this->formationRanking ?: null,
        ]);

        $this->candidat = Candidat::with('reviewer')->findOrFail($this->candidatId);
        session()->flash('success', 'Paramètres du candidat enregistrés avec succès.');
    }

    protected function allWorkflowStagesValidated($workflowStages): bool
    {
        $stages = is_array($workflowStages) ? $workflowStages : [];

        return (bool) (($stages['formation_validated'] ?? false)
            && ($stages['candidate_in_formation'] ?? false)
            && ($stages['administrative_validated'] ?? false));
    }

    protected function isNextFormAllowed($workflowStages): bool
    {
        $stages = is_array($workflowStages) ? $workflowStages : [];

        return (bool) ($stages['next_form_allowed'] ?? false);
    }

    public function openWorkflowModal(int $submissionId): void
    {
        $submission = DynamicFormSubmission::findOrFail($submissionId);

        $stages = is_array($submission->workflow_stages) ? $submission->workflow_stages : [];
        $this->workflowSubmissionId = $submission->id;
        $currentStatus = (string) ($submission->status ?? 'in_review');
        $this->workflowStatus = in_array($currentStatus, self::SUBMISSION_STATUS_VALUES, true)
            ? $currentStatus
            : 'in_review';
        $this->workflowComment = '';
        $this->stageFormationValidated = (bool) ($stages['formation_validated'] ?? false);
        $this->stageCandidateInFormation = (bool) ($stages['candidate_in_formation'] ?? false);
        $this->stageAdministrativeValidated = (bool) ($stages['administrative_validated'] ?? false);

        $currentForm = collect($this->statistics['form_attached'] ?? [])
            ->first(fn ($f) => (int) ($f['submission_id'] ?? 0) === (int) $submissionId);
        $this->workflowIsLastForm = (bool) ($currentForm['is_last_form'] ?? false);
        $this->workflowAlreadyAllowed = (bool) ($currentForm['next_form_allowed'] ?? false);

        $this->workflowHistory = SubmissionHistory::forSubject(DynamicFormSubmission::class, $submissionId)
            ->map(function ($h) {
                return [
                    'action' => $h->action,
                    'old' => $h->old_value,
                    'new' => $h->new_value,
                    'notes' => $h->notes,
                    'by' => $h->changedByUser ? trim($h->changedByUser->nom.' '.$h->changedByUser->prenom) : 'Système',
                    'at' => $h->created_at?->format('d/m/Y H:i'),
                ];
            })->toArray();

        $this->showWorkflowModal = true;
    }

    public function saveWorkflowProgress(): void
    {
        $this->validate([
            'workflowSubmissionId' => 'required|integer|exists:dynamic_form_submissions,id',
            'workflowStatus' => 'required|in:draft,submitted,in_review,approved,rejected',
            'workflowComment' => 'required|string|min:3|max:2000',
        ], [
            'workflowComment.required' => 'Un commentaire est obligatoire à chaque changement.',
        ]);

        try {
            $submission = DynamicFormSubmission::findOrFail($this->workflowSubmissionId);
            $oldStatus = $submission->status;
            $existingStages = is_array($submission->workflow_stages) ? $submission->workflow_stages : [];
            $nextFormAllowed = $oldStatus === $this->workflowStatus
                ? (bool) ($existingStages['next_form_allowed'] ?? false)
                : false;

            $newWorkflowStages = array_merge($existingStages, [
                'formation_validated' => $this->stageFormationValidated,
                'candidate_in_formation' => $this->stageCandidateInFormation,
                'administrative_validated' => $this->stageAdministrativeValidated,
                'next_form_allowed' => $nextFormAllowed,
            ]);

            if ($this->workflowStatus === 'approved') {
                $newWorkflowStages['next_form_allowed'] = true;
            }

            $updatePayload = [
                'status' => $this->workflowStatus,
                'workflow_stages' => $newWorkflowStages,
                'review_notes' => $this->workflowComment,
                'reviewed_at' => now(),
                'reviewed_by' => auth()->id(),
            ];

            if ($this->workflowStatus === 'rejected') {
                $updatePayload['is_submitted'] = false;
            }

            $submission->update($updatePayload);

            if ($oldStatus !== $this->workflowStatus) {
                SubmissionHistory::log(
                    DynamicFormSubmission::class,
                    $submission->id,
                    'status_changed',
                    (string) $oldStatus,
                    (string) $this->workflowStatus,
                    $this->workflowComment
                );
            } else {
                SubmissionHistory::log(
                    DynamicFormSubmission::class,
                    $submission->id,
                    'submission_updated',
                    null,
                    null,
                    $this->workflowComment
                );
            }

            $this->loadFormData();
            ProjectsSubmission::syncFinishedStatusFor((int) $submission->candidat_id, (int) $submission->programe_id);
            $this->candidatSubmissions->refresh();
            $this->showWorkflowModal = false;
            $this->workflowComment = '';
            session()->flash('success', 'Étapes / statut mis à jour.');
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Impossible d’enregistrer la mise à jour du statut.');
        }
    }

    public function allowNextFormulaire(int $submissionId): void
    {
        $submission = DynamicFormSubmission::findOrFail($submissionId);

        $currentForm = collect($this->statistics['form_attached'] ?? [])
            ->first(fn ($f) => (int) ($f['submission_id'] ?? 0) === (int) $submissionId);

        if ((bool) ($currentForm['is_last_form'] ?? false)) {
            session()->flash('error', 'Ce formulaire est le dernier. Aucun passage suivant à autoriser.');

            return;
        }

        if ((bool) ($currentForm['next_form_allowed'] ?? false)) {
            session()->flash('error', 'Le passage au formulaire suivant est déjà autorisé pour ce formulaire.');

            return;
        }

        $stages = is_array($submission->workflow_stages) ? $submission->workflow_stages : [];

        $allValidated = (bool) (($stages['formation_validated'] ?? false)
            && ($stages['candidate_in_formation'] ?? false)
            && ($stages['administrative_validated'] ?? false));

        if (! $allValidated) {
            session()->flash('error', 'Toutes les étapes doivent être validées avant d\'autoriser le passage au formulaire suivant.');

            return;
        }

        $oldStatus = $submission->status;
        $workflowStages = is_array($submission->workflow_stages) ? $submission->workflow_stages : [];

        $submission->update([
            'status' => $submission->status,
            'is_submitted' => $submission->is_submitted,
            'reviewed_at' => now(),
            'reviewed_by' => auth()->id(),
            'review_notes' => $this->workflowComment ?: 'Validation finale: autorisation de passage au formulaire suivant.',
            'workflow_stages' => array_merge($workflowStages, [
                'formation_validated' => (bool) ($workflowStages['formation_validated'] ?? false),
                'candidate_in_formation' => (bool) ($workflowStages['candidate_in_formation'] ?? false),
                'administrative_validated' => (bool) ($workflowStages['administrative_validated'] ?? false),
                'next_form_allowed' => true,
            ]),
        ]);

        SubmissionHistory::log(
            DynamicFormSubmission::class,
            $submission->id,
            'submission_updated',
            (string) $oldStatus,
            (string) $submission->status,
            'Validation finale de toutes les étapes. Passage au formulaire suivant autorisé.'
        );

        $this->loadFormData();
        ProjectsSubmission::syncFinishedStatusFor((int) $submission->candidat_id, (int) $submission->programe_id);
        $this->candidatSubmissions->refresh();
        if ($this->showWorkflowModal && $this->workflowSubmissionId === $submissionId) {
            $this->openWorkflowModal($submissionId);
        }

        session()->flash('success', 'Formulaire validé: le candidat peut passer au suivant.');
    }

    public function render()
    {
        $is_evaluated = CandidatEvaluationGrid::where('candidat_id', $this->candidatId)
            ->where('project_id', $this->projectId)
            ->exists();

        $this->is_evaluated = $is_evaluated;

        return view('livewire.admin.projects.candidat.candidat-submissions', [
            'positioningInterviewRequired' => Params::bool('students.workflow.require_positioning_interview', true),
        ])
            ->layout('layouts.admin', [
                'header' => 'Soumissions de '.$this->candidat->nom.' '.$this->candidat->prenom.($this->project ? " - {$this->project->project_name}" : ''),
                'is_evaluated' => $is_evaluated,
            ]);
    }
}
