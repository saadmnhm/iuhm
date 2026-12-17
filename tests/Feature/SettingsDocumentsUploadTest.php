<?php

namespace Tests\Feature;

use App\Livewire\Front\Dashboard\Settings;
use App\Models\Candidat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsDocumentsUploadTest extends TestCase
{
    use RefreshDatabase;

    private array $uploadedPaths = [];

    protected function tearDown(): void
    {
        foreach (array_filter($this->uploadedPaths) as $path) {
            $clean = ltrim(str_starts_with($path, 'uploads/') ? substr($path, 8) : $path, '/');
            $full = base_path('uploads/'.$clean);
            if (is_file($full)) {
                @unlink($full);
            }
        }

        parent::tearDown();
    }

    private function makeCandidat(array $overrides = []): Candidat
    {
        return Candidat::create(array_merge([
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
            'cv_path' => null,
            'cin_document_path' => null,
        ], $overrides));
    }

    public function test_cv_and_cin_copy_are_mandatory_when_missing(): void
    {
        $candidat = $this->makeCandidat();
        $this->actingAs($candidat, 'candidat');

        Livewire::test(Settings::class)
            ->call('updateProfile')
            ->assertHasErrors(['new_cv', 'new_cin_document'])
            ->assertSee('Le CV est obligatoire.')
            ->assertSee('La copie de la CIN est obligatoire.');
    }

    public function test_candidate_can_upload_cv_and_cin_copy_to_complete_profile(): void
    {
        $candidat = $this->makeCandidat();
        $this->actingAs($candidat, 'candidat');

        $cv = UploadedFile::fake()->create('mon-cv.pdf', 100, 'application/pdf');
        $cin = UploadedFile::fake()->image('cin.jpg');

        $component = Livewire::test(Settings::class)
            ->set('new_cv', $cv)
            ->set('new_cin_document', $cin)
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertDispatched('profile-updated');

        $fresh = $candidat->fresh();
        $this->uploadedPaths = [$fresh->cv_path, $fresh->cin_document_path];

        $this->assertNotNull($fresh->cv_path);
        $this->assertNotNull($fresh->cin_document_path);
        $this->assertStringStartsWith('candidat-documents/'.$candidat->id.'/', $fresh->cv_path);
        $this->assertStringStartsWith('candidat-documents/'.$candidat->id.'/', $fresh->cin_document_path);
        $this->assertFileExists(base_path('uploads/'.$fresh->cv_path));
        $this->assertFileExists(base_path('uploads/'.$fresh->cin_document_path));
        $this->assertTrue($fresh->isProfileComplete());
    }

    public function test_existing_documents_do_not_need_to_be_reuploaded(): void
    {
        $candidat = $this->makeCandidat([
            'cv_path' => 'candidat-documents/existing/cv.pdf',
            'cin_document_path' => 'candidat-documents/existing/cin.pdf',
        ]);
        $this->actingAs($candidat, 'candidat');

        Livewire::test(Settings::class)
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertDispatched('profile-updated');

        $this->assertSame('candidat-documents/existing/cv.pdf', $candidat->fresh()->cv_path);
        $this->assertSame('candidat-documents/existing/cin.pdf', $candidat->fresh()->cin_document_path);
    }
}
