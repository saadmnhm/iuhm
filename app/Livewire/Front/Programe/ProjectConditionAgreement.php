<?php

namespace App\Livewire\Front\Programe;

use App\Models\CandidatProjectAgreement;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use App\Support\Params;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectConditionAgreement extends Component
{
    public int $projectId;
    public ?ProjectsList $project = null;
    public bool $acceptConditions = false;
    public string $projectIdea = '';
    public string $howKnew = '';

    public function mount($id): void
    {
        $this->projectId = (int) $id;
        $this->project = ProjectsList::findOrFail($this->projectId);
    }

    public function agreeAndContinue()
    {
        $this->validate([
            'acceptConditions' => 'accepted',
            'projectIdea' => 'required|string|min:10|max:4000',
            'howKnew' => 'required|string|min:5|max:1000',
        ], [
            'acceptConditions.accepted' => 'Vous devez accepter les conditions pour continuer.',
            'projectIdea.required' => 'Veuillez saisir l\'idée de votre projet.',
            'projectIdea.min' => 'L\'idée doit contenir au moins 10 caractères.',
            'howKnew.required' => 'Veuillez préciser comment vous avez connu ce projet/organisme.',
            'howKnew.min' => 'Veuillez détailler un peu plus comment vous nous avez connus.',
        ]);

        $candidatId = Auth::guard('candidat')->id();

        CandidatProjectAgreement::updateOrCreate(
            [
                'candidat_id' => $candidatId,
                'project_id' => $this->projectId,
            ],
            [
                'agreed_at' => now(),
                'agreed_ip' => request()->ip(),
                'project_idea' => $this->projectIdea,
                'how_knew' => $this->howKnew,
            ]
        );

        ProjectsSubmission::firstOrCreate(
            [
                'candidat_id' => $candidatId,
                'programe_id' => $this->projectId,
            ],
            [
                'last_activity' => now(),
            ]
        );

        $redirect = redirect()->route('user.project.detail', $this->projectId);

        if (Params::bool('students.workflow.require_positioning_interview', true)) {
            return $redirect
                ->with('interview_required', true)
                ->with('success', 'Engagement accepté. Un entretien de positionnement en présentiel avec l\'équipe est obligatoire avant d\'accéder au premier formulaire.');
        }

        return $redirect->with('success', 'Engagement accepté. Vous pouvez maintenant accéder au premier formulaire.');
    }

    public function render()
    {
        return view('livewire.candidat.programe.project-condition-agreement', [
            'candidat' => Auth::guard('candidat')->user()
        ])->layout('layouts.app', ['title' => 'Conditions du projet']);
    }
}
