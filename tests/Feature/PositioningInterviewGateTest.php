<?php

namespace Tests\Feature;

use App\Livewire\Front\Programe\ProjectConditionAgreement;
use App\Livewire\Front\Programe\ProjectDetail;
use App\Livewire\Front\Programe\ProjectFormulaireView;
use App\Models\Candidat;
use App\Models\CandidatProjectAgreement;
use App\Models\DynamicForm;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Livewire\Livewire;
use Tests\TestCase;

class PositioningInterviewGateTest extends TestCase
{
    use RefreshDatabase;

    private function makeCandidat(): Candidat
    {
        return Candidat::create([
            'login' => 'candidat-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'jane'.uniqid().'@example.com',
            'cin' => 'CIN'.uniqid(),
            'date_naissance' => '2000-01-01',
            'phone' => '0612345678',
            'gender' => 'femme',
            'niveau_etude' => 'Licence',
            'specialite' => 'Informatique',
            'selected_region' => 'Casablanca-Settat',
            'selected_city' => 'Casablanca',
            'selected_prefecture' => 'Anfa',
            'address_detail' => '12 rue test',
        ]);
    }

    private function makeProjectWithForm(): array
    {
        $project = ProjectsList::create([
            'project_name' => 'Projet Test',
            'description' => 'Description',
            'is_active' => true,
        ]);

        $form = DynamicForm::create([
            'title' => 'Bilan de compétences',
            'slug' => 'bilan-'.uniqid(),
            'is_active' => true,
        ]);

        $project->formulaires()->attach($form->id, [
            'order' => 1,
            'status' => 'active',
            'is_required' => true,
        ]);

        return [$project, $form];
    }

    private function agree(Candidat $candidat, ProjectsList $project): ProjectsSubmission
    {
        CandidatProjectAgreement::create([
            'candidat_id' => $candidat->id,
            'project_id' => $project->id,
            'agreed_at' => now(),
            'project_idea' => 'Une idée de projet',
            'how_knew' => 'Via le site',
        ]);

        return ProjectsSubmission::firstOrCreate(
            ['candidat_id' => $candidat->id, 'programe_id' => $project->id],
            ['last_activity' => now()]
        );
    }

    public function test_accepting_engagement_creates_project_submission_and_flags_interview_required(): void
    {
        $candidat = $this->makeCandidat();
        $project = ProjectsList::create(['project_name' => 'Projet Test', 'is_active' => true]);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(ProjectConditionAgreement::class, ['id' => $project->id])
            ->set('acceptConditions', true)
            ->set('projectIdea', 'Un projet de développement local')
            ->set('howKnew', 'Via les réseaux sociaux')
            ->call('agreeAndContinue')
            ->assertRedirect(route('user.project.detail', $project->id))
            ->assertSessionHas('interview_required', true);

        $projectSubmission = ProjectsSubmission::where('candidat_id', $candidat->id)
            ->where('programe_id', $project->id)
            ->first();

        $this->assertNotNull($projectSubmission);
        $this->assertFalse($projectSubmission->isPositioningInterviewValidated());
    }

    public function test_first_form_is_locked_until_positioning_interview_is_validated(): void
    {
        [$project] = $this->makeProjectWithForm();
        $candidat = $this->makeCandidat();
        $projectSubmission = $this->agree($candidat, $project);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(ProjectDetail::class, ['id' => $project->id])
            ->assertSet('interviewRequired', true)
            ->assertSee('Entretien de positionnement obligatoire')
            ->call('startFormulaire', 0)
            ->assertDispatched('alert');

        $projectSubmission->update([
            'positioning_interview_validated_at' => now(),
        ]);

        $this->assertTrue($projectSubmission->fresh()->isPositioningInterviewValidated());

        Livewire::test(ProjectDetail::class, ['id' => $project->id])
            ->assertSet('interviewRequired', false)
            ->assertDontSee('Entretien de positionnement obligatoire')
            ->call('startFormulaire', 0)
            ->assertRedirect();
    }

    public function test_disabling_parameter_grants_direct_access_to_first_form(): void
    {
        Config::set('params.students.workflow.require_positioning_interview.value', false);

        [$project, $form] = $this->makeProjectWithForm();
        $candidat = $this->makeCandidat();
        $this->agree($candidat, $project);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(ProjectDetail::class, ['id' => $project->id])
            ->assertSet('interviewRequired', false)
            ->call('startFormulaire', 0)
            ->assertRedirect();

        Livewire::test(ProjectFormulaireView::class, [
            'projectId' => $project->id,
            'formulaireSlug' => $form->slug,
            'order' => 1,
        ])->assertSet('formulaire.id', $form->id);
    }

    public function test_disabling_parameter_skips_interview_required_flash_after_agreement(): void
    {
        Config::set('params.students.workflow.require_positioning_interview.value', false);

        $candidat = $this->makeCandidat();
        $project = ProjectsList::create(['project_name' => 'Projet Test', 'is_active' => true]);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(ProjectConditionAgreement::class, ['id' => $project->id])
            ->set('acceptConditions', true)
            ->set('projectIdea', 'Un projet de développement local')
            ->set('howKnew', 'Via les réseaux sociaux')
            ->call('agreeAndContinue')
            ->assertRedirect(route('user.project.detail', $project->id))
            ->assertSessionMissing('interview_required');
    }

    public function test_formulaire_view_redirects_until_interview_is_validated(): void
    {
        [$project, $form] = $this->makeProjectWithForm();
        $candidat = $this->makeCandidat();
        $projectSubmission = $this->agree($candidat, $project);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(ProjectFormulaireView::class, [
            'projectId' => $project->id,
            'formulaireSlug' => $form->slug,
            'order' => 1,
        ])->assertRedirect(route('user.project.detail', $project->id));

        $projectSubmission->update([
            'positioning_interview_validated_at' => now(),
        ]);

        Livewire::test(ProjectFormulaireView::class, [
            'projectId' => $project->id,
            'formulaireSlug' => $form->slug,
            'order' => 1,
        ])->assertSet('formulaire.id', $form->id);
    }
}
