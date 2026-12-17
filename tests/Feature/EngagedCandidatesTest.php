<?php

namespace Tests\Feature;

use App\Livewire\Admin\Submissions\EngagedCandidates;
use App\Models\Candidat;
use App\Models\CandidatProjectAgreement;
use App\Models\ProjectsList;
use App\Models\ProjectsSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EngagedCandidatesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        return User::create([
            'nom' => 'Admin',
            'prenom' => 'Test',
            'email' => 'engaged-admin-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    private function makeCandidat(): Candidat
    {
        return Candidat::create([
            'login' => 'engaged-candidat-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Engaged',
            'prenom' => 'Candidate',
            'email' => 'engaged-'.uniqid().'@example.com',
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function makeProject(): ProjectsList
    {
        return ProjectsList::create([
            'project_name' => 'Projet Engagé',
            'is_active' => true,
        ]);
    }

    public function test_page_lists_engaged_candidate_and_allows_then_disallows_first_form(): void
    {
        $admin = $this->makeAdmin();
        $candidat = $this->makeCandidat();
        $project = $this->makeProject();

        $agreement = CandidatProjectAgreement::create([
            'candidat_id' => $candidat->id,
            'project_id' => $project->id,
            'agreed_at' => now(),
            'project_idea' => 'Une idée de projet locale',
            'how_knew' => 'Via le site',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.candidats.engages'))
            ->assertOk()
            ->assertSee('Candidats engagés')
            ->assertSee('Engaged Candidate')
            ->assertSee('Projet Engagé')
            ->assertSee('Bloqué');

        Livewire::actingAs($admin)
            ->test(EngagedCandidates::class)
            ->assertSee('Autoriser l\'accès', false)
            ->call('allowFirstForm', $agreement->id)
            ->assertSee('Retirer l\'accès', false);

        $submission = ProjectsSubmission::where('candidat_id', $candidat->id)
            ->where('programe_id', $project->id)
            ->first();

        $this->assertNotNull($submission);
        $this->assertTrue($submission->isPositioningInterviewValidated());
        $this->assertSame($admin->id, (int) $submission->positioning_interview_validated_by);

        Livewire::actingAs($admin)
            ->test(EngagedCandidates::class)
            ->call('disallowFirstForm', $agreement->id);

        $this->assertNull($submission->fresh()->positioning_interview_validated_at);
    }

    public function test_user_without_edit_permission_cannot_change_first_form_access(): void
    {
        $viewer = User::create([
            'nom' => 'Viewer',
            'prenom' => 'Only',
            'email' => 'viewer-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $candidat = $this->makeCandidat();
        $project = $this->makeProject();

        $agreement = CandidatProjectAgreement::create([
            'candidat_id' => $candidat->id,
            'project_id' => $project->id,
            'agreed_at' => now(),
        ]);

        $this->actingAs($viewer);

        Livewire::test(EngagedCandidates::class)
            ->call('allowFirstForm', $agreement->id)
            ->assertForbidden();

        $this->assertSame(0, ProjectsSubmission::where('candidat_id', $candidat->id)->count());
    }
}
