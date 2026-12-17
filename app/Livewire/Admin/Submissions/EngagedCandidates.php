<?php

namespace App\Livewire\Admin\Submissions;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AdminActivityLog;
use App\Models\AuditLog;
use App\Models\Candidat;
use App\Models\CandidatProjectAgreement;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use App\Models\SubmissionHistory;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\Params;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin', ['header' => 'Candidats engagés'])]
class EngagedCandidates extends Component
{
    use ChecksPermissions;
    use WithPagination;

    public string $search = '';

    public string $accessFilter = 'all';

    public string $projectFilter = 'all';

    protected $paginationTheme = 'tailwind';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAccessFilter(): void
    {
        $this->resetPage();
    }

    public function updatingProjectFilter(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'accessFilter', 'projectFilter']);
        $this->resetPage();
    }

    public function allowFirstForm(int $agreementId): void
    {
        $this->ensureCan('all_submissions', 'edit');

        $agreement = CandidatProjectAgreement::with(['candidat', 'project'])->find($agreementId);
        if (! $agreement || ! $agreement->candidat || ! $agreement->project) {
            session()->flash('error', 'Engagement introuvable ou candidat/projet supprimé.');

            return;
        }

        $submission = ProjectsSubmission::firstOrCreate(
            [
                'candidat_id' => $agreement->candidat_id,
                'programe_id' => $agreement->project_id,
            ],
            [
                'last_activity' => now(),
            ]
        );

        if ($submission->isPositioningInterviewValidated()) {
            session()->flash('success', 'L\'accès au premier formulaire est déjà autorisé pour ce candidat.');

            return;
        }

        $submission->update([
            'positioning_interview_validated_at' => now(),
            'positioning_interview_validated_by' => auth()->id(),
            'positioning_interview_notes' => 'Accès au premier formulaire autorisé depuis la page Candidats engagés.',
        ]);

        SubmissionHistory::log(
            ProjectsSubmission::class,
            $submission->id,
            'positioning_interview_validated',
            null,
            now()->format('d/m/Y H:i'),
            'Accès au premier formulaire autorisé depuis la page Candidats engagés.'
        );

        AuditLog::withoutRecording(function () use ($agreement) {
            AdminActivityLog::log(
                'positioning_interview_validated',
                "Accès au premier formulaire autorisé pour {$agreement->candidat->nom} {$agreement->candidat->prenom} ({$agreement->project->project_name})",
                Candidat::class,
                $agreement->candidat_id
            );
        });

        $this->notifyProfileValidated($agreement, $submission);

        $this->resetPage();
        session()->flash('success', 'Accès au premier formulaire autorisé pour '.$agreement->candidat->nom.' '.$agreement->candidat->prenom.'.');
    }

    public function rejectProfile(int $agreementId, ?string $reason = null): void
    {
        $this->ensureCan('all_submissions', 'edit');

        $agreement = CandidatProjectAgreement::with(['candidat', 'project'])->find($agreementId);
        if (! $agreement || ! $agreement->candidat || ! $agreement->project) {
            session()->flash('error', 'Engagement introuvable ou candidat/projet supprimé.');

            return;
        }

        $submission = ProjectsSubmission::firstOrCreate(
            [
                'candidat_id' => $agreement->candidat_id,
                'programe_id' => $agreement->project_id,
            ],
            ['last_activity' => now()]
        );

        $reason = trim((string) $reason);
        if ($reason === '') {
            $reason = 'Profil non retenu à l\'issue de l\'entretien de positionnement.';
        }

        $submission->update([
            'positioning_interview_validated_at' => null,
            'positioning_interview_validated_by' => null,
            'positioning_interview_notes' => $reason,
            'review_status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $reason,
        ]);

        SubmissionHistory::log(
            ProjectsSubmission::class,
            $submission->id,
            'positioning_interview_rejected',
            null,
            now()->format('d/m/Y H:i'),
            $reason
        );

        AuditLog::withoutRecording(function () use ($agreement, $reason) {
            AdminActivityLog::log(
                'positioning_interview_rejected',
                "Profil refusé pour {$agreement->candidat->nom} {$agreement->candidat->prenom} ({$agreement->project->project_name}) : {$reason}",
                Candidat::class,
                $agreement->candidat_id
            );
        });

        try {
            $candidat = $agreement->candidat;
            $prenom = trim((string) ($candidat->prenom ?? '')) ?: 'cher(e) bénéficiaire';
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Un candidat';

            app(NotificationService::class)->notify('profile.rejected', [
                'title' => 'Profil refusé : '.$name,
                'message' => "Le profil de {$name} n'a pas été retenu après l'entretien de positionnement. Motif : {$reason}",
                'url' => route('admin.candidats.show', $candidat->id),
                'subject' => $submission,
                'dedupe' => 'profile-rejected-'.$submission->id.'-'.now()->format('YmdHis'),
                'candidat' => $candidat,
                'candidate_title' => 'Candidature non retenue',
                'candidate_message' => "Bonjour {$prenom}, après l'étude de votre profil à l'issue de l'entretien de positionnement, votre candidature n'a pas été retenue. Motif : {$reason}",
                'candidate_url' => route('user.project.detail', $agreement->project_id),
            ]);
        } catch (\Throwable) {
        }

        $this->resetPage();
        session()->flash('success', 'Profil refusé pour '.$agreement->candidat->nom.' '.$agreement->candidat->prenom.'.');
    }

    protected function notifyProfileValidated(CandidatProjectAgreement $agreement, ProjectsSubmission $submission): void
    {
        try {
            $candidat = $agreement->candidat;
            $prenom = trim((string) ($candidat->prenom ?? '')) ?: 'cher(e) bénéficiaire';
            $name = trim(($candidat->prenom ?? '').' '.($candidat->nom ?? '')) ?: 'Un candidat';

            app(NotificationService::class)->notify('profile.validated', [
                'title' => 'Profil validé : '.$name,
                'message' => "Le profil de {$name} a été validé après l'entretien de positionnement ({$agreement->project->project_name}). L'accès au bilan de compétences est débloqué.",
                'url' => route('admin.candidats.show', $candidat->id),
                'subject' => $submission,
                'dedupe' => 'profile-validated-'.$submission->id.'-'.now()->format('YmdHis'),
                'candidat' => $candidat,
                'candidate_title' => 'Profil validé — accès au bilan de compétences',
                'candidate_message' => "Bonjour {$prenom}, votre profil a été validé à l'issue de votre entretien de positionnement. Vous pouvez désormais accéder au premier formulaire : le bilan de compétences.",
                'candidate_url' => route('user.project.detail', $agreement->project_id),
            ]);
        } catch (\Throwable) {
        }
    }

    public function disallowFirstForm(int $agreementId): void
    {
        $this->ensureCan('all_submissions', 'edit');

        $agreement = CandidatProjectAgreement::with(['candidat', 'project'])->find($agreementId);
        if (! $agreement || ! $agreement->candidat || ! $agreement->project) {
            session()->flash('error', 'Engagement introuvable ou candidat/projet supprimé.');

            return;
        }

        $submission = ProjectsSubmission::where('candidat_id', $agreement->candidat_id)
            ->where('programe_id', $agreement->project_id)
            ->first();

        if (! $submission || ! $submission->isPositioningInterviewValidated()) {
            session()->flash('success', 'L\'accès au premier formulaire est déjà bloqué pour ce candidat.');

            return;
        }

        $previous = $submission->positioning_interview_validated_at?->format('d/m/Y H:i');

        $submission->update([
            'positioning_interview_validated_at' => null,
            'positioning_interview_validated_by' => null,
            'positioning_interview_notes' => null,
        ]);

        SubmissionHistory::log(
            ProjectsSubmission::class,
            $submission->id,
            'positioning_interview_revoked',
            $previous,
            null,
            'Accès au premier formulaire retiré depuis la page Candidats engagés.'
        );

        AuditLog::withoutRecording(function () use ($agreement) {
            AdminActivityLog::log(
                'positioning_interview_revoked',
                "Accès au premier formulaire retiré pour {$agreement->candidat->nom} {$agreement->candidat->prenom} ({$agreement->project->project_name})",
                Candidat::class,
                $agreement->candidat_id
            );
        });

        $this->resetPage();
        session()->flash('success', 'Accès au premier formulaire retiré pour '.$agreement->candidat->nom.' '.$agreement->candidat->prenom.'.');
    }

    protected function validatedSubmissionsExists(): \Closure
    {
        return function ($query) {
            $query->select(DB::raw(1))
                ->from('project_submissions')
                ->whereColumn('project_submissions.candidat_id', 'candidat_project_agreements.candidat_id')
                ->whereColumn('project_submissions.programe_id', 'candidat_project_agreements.project_id')
                ->whereNotNull('project_submissions.positioning_interview_validated_at');
        };
    }

    protected function buildQuery(): Builder
    {
        $query = CandidatProjectAgreement::query()
            ->with(['candidat', 'project'])
            ->whereHas('candidat')
            ->whereHas('project');

        $term = trim($this->search);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->whereHas('candidat', function (Builder $cq) use ($like) {
                    $cq->where('nom', 'like', $like)
                        ->orWhere('prenom', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('login', 'like', $like)
                        ->orWhere('cin', 'like', $like)
                        ->orWhere('matricule', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                })->orWhereHas('project', function (Builder $pq) use ($like) {
                    $pq->where('project_name', 'like', $like);
                });
            });
        }

        if ($this->projectFilter !== 'all' && $this->projectFilter !== '') {
            $query->where('project_id', (int) $this->projectFilter);
        }

        if ($this->accessFilter === 'allowed') {
            $query->whereExists($this->validatedSubmissionsExists());
        } elseif ($this->accessFilter === 'disallowed') {
            $query->whereNotExists($this->validatedSubmissionsExists());
        }

        return $query;
    }

    public function render()
    {
        $agreements = $this->buildQuery()
            ->orderByDesc('agreed_at')
            ->orderByDesc('id')
            ->paginate(Params::perPage('default', 15));

        $submissions = ProjectsSubmission::query()
            ->whereIn('candidat_id', $agreements->getCollection()->pluck('candidat_id')->unique()->values())
            ->whereIn('programe_id', $agreements->getCollection()->pluck('project_id')->unique()->values())
            ->get()
            ->keyBy(fn (ProjectsSubmission $submission) => $submission->candidat_id.'-'.$submission->programe_id);

        $validatorIds = $submissions->pluck('positioning_interview_validated_by')
            ->filter()
            ->unique()
            ->values();

        $validators = User::whereIn('id', $validatorIds)->get()->keyBy('id');

        $totalCount = CandidatProjectAgreement::whereHas('candidat')->whereHas('project')->count();
        $allowedCount = CandidatProjectAgreement::whereHas('candidat')
            ->whereHas('project')
            ->whereExists($this->validatedSubmissionsExists())
            ->count();

        return view('livewire.admin.submissions.engaged-candidates', [
            'agreements' => $agreements,
            'submissions' => $submissions,
            'validators' => $validators,
            'projects' => ProjectsList::orderBy('project_name')->get(['id', 'project_name']),
            'stats' => [
                'total' => $totalCount,
                'allowed' => $allowedCount,
                'disallowed' => max(0, $totalCount - $allowedCount),
            ],
            'canManage' => $this->canModuleAction('all_submissions', 'edit'),
            'positioningInterviewRequired' => Params::bool('students.workflow.require_positioning_interview', true),
        ]);
    }
}
