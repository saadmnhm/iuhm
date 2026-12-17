<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CandidatExportController;
use App\Models\Candidat;
use App\Models\DynamicForm;
use App\Models\DynamicFormAnswer;
use App\Models\DynamicFormField;
use App\Models\DynamicFormStep;
use App\Models\DynamicFormSubmission;
use App\Models\ProjectsList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class CandidatPdfExportTest extends TestCase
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
            'phone' => '0612345678',
            'cv_path' => 'candidat-documents/1/cv.pdf',
            'cin_document_path' => 'candidat-documents/1/cin.pdf',
        ]);
    }

    private function makeFormWithSubmission(Candidat $candidat, string $status = 'approved'): array
    {
        $form = DynamicForm::create([
            'title' => 'Bilan de compétences',
            'slug' => 'bilan-'.uniqid(),
            'is_active' => true,
        ]);

        $step = DynamicFormStep::create([
            'dynamic_form_id' => $form->id,
            'title' => 'Étape 1',
            'step_number' => 1,
        ]);

        $field = DynamicFormField::create([
            'dynamic_form_step_id' => $step->id,
            'label' => 'Votre projet',
            'field_key' => 'projet',
            'type' => 'textarea',
            'is_required' => true,
        ]);

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'programe_id' => null,
            'status' => $status,
            'is_submitted' => $status !== 'draft',
            'submitted_at' => $status !== 'draft' ? now() : null,
        ]);

        DynamicFormAnswer::create([
            'dynamic_form_submission_id' => $submission->id,
            'dynamic_form_field_id' => $field->id,
            'field_key' => 'projet',
            'value' => 'Devenir entrepreneur',
        ]);

        return [$form, $submission];
    }

    private function pdfContent($response): string
    {
        if ($response instanceof StreamedResponse) {
            return $response->streamedContent();
        }

        return (string) $response->getContent();
    }

    public function test_single_submission_pdf_exports_completed_form(): void
    {
        $candidat = $this->makeCandidat();
        [, $submission] = $this->makeFormWithSubmission($candidat);

        $response = app(CandidatExportController::class)->exportSingle($candidat->id, $submission->id);

        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $this->pdfContent($response));
    }

    public function test_all_submissions_pdf_includes_forms_without_programme_and_excludes_drafts(): void
    {
        $candidat = $this->makeCandidat();
        [$completedForm, $completed] = $this->makeFormWithSubmission($candidat, 'approved');
        [$draftForm] = $this->makeFormWithSubmission($candidat, 'draft');

        $response = app(CandidatExportController::class)->exportAll($candidat->id);
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $this->pdfContent($response));

        $submissions = DynamicFormSubmission::with(['form.steps.fields', 'answers', 'candidat'])
            ->where('candidat_id', $candidat->id)
            ->whereIn('status', ['submitted', 'in_review', 'approved', 'rejected'])
            ->get();

        $this->assertCount(1, $submissions);
        $this->assertSame($completed->id, $submissions->first()->id);
        $this->assertSame($completedForm->id, $submissions->first()->dynamic_form_id);
        $this->assertNotContains($draftForm->id, $submissions->pluck('dynamic_form_id')->all());

        $view = $this->view('admin.exports.candidat-all-submissions-pdf', [
            'candidat' => $candidat,
            'submissions' => $submissions,
        ]);
        $view->assertSee('Jane Doe');
        $view->assertSee('Bilan de compétences');
        $view->assertSee('Devenir entrepreneur');
    }

    public function test_project_pdf_route_and_export_work(): void
    {
        $this->assertTrue(Route::has('admin.projects.export.pdf'));

        $project = ProjectsList::create([
            'project_name' => 'Projet Test',
            'description' => 'Description du projet',
            'is_active' => true,
        ]);

        $response = app(CandidatExportController::class)->exportProject($project->id);
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $this->pdfContent($response));
    }
}
