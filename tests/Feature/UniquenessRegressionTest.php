<?php

namespace Tests\Feature;

use App\Livewire\Admin\Address\AddressManager;
use App\Livewire\Admin\Formulaire\FormulaireBuilder;
use App\Livewire\Admin\User\UserManagement;
use App\Livewire\Newsletter\SubscribeForm;
use App\Models\AssociationParameter;
use App\Models\Candidat;
use App\Models\DynamicForm;
use App\Models\DynamicFormStep;
use App\Models\DynamicFormSubmission;
use App\Models\Material;
use App\Models\MoroccoLocation;
use App\Models\Newsletter;
use App\Models\ProjectsList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class UniquenessRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function makeCandidat(array $overrides = []): Candidat
    {
        return Candidat::create(array_merge([
            'login' => 'candidat-'.uniqid(),
            'password' => bcrypt('password'),
            'nom' => 'Doe',
            'prenom' => 'Jane',
            'email' => 'candidat-'.uniqid().'@example.com',
            'is_active' => true,
        ], $overrides));
    }

    private function makeAdmin(): User
    {
        return User::create([
            'nom' => 'Admin',
            'prenom' => 'Test',
            'email' => 'admin-'.uniqid().'@example.com',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    public function test_registration_succeeds_when_soft_deleted_candidate_still_owns_the_email_as_login(): void
    {
        Mail::fake();

        $old = $this->makeCandidat([
            'login' => 'sawlanana@gmail.com',
            'email' => 'old-account@example.com',
        ]);
        $old->delete();

        $response = $this->post(route('user.register.post'), [
            'nom' => 'Saad',
            'prenom' => 'Med2',
            'email' => 'sawlanana@gmail.com',
            'password' => 'secret123',
            'phone' => '0612345678',
        ]);

        $response->assertRedirect(route('user.verification.notice'));

        $new = Candidat::where('email', 'sawlanana@gmail.com')->firstOrFail();
        $this->assertSame('sawlanana@gmail.com-1', $new->login);
        $this->assertDatabaseHas('candidat', [
            'id' => $old->id,
            'login' => 'sawlanana@gmail.com',
        ]);
        $this->assertSoftDeleted('candidat', ['id' => $old->id]);
    }

    public function test_registration_succeeds_when_live_candidate_owns_the_email_as_login(): void
    {
        Mail::fake();

        $this->makeCandidat([
            'login' => 'sawlanana@gmail.com',
            'email' => 'another-account@example.com',
        ]);

        $response = $this->post(route('user.register.post'), [
            'nom' => 'Saad',
            'prenom' => 'Med2',
            'email' => 'sawlanana@gmail.com',
            'password' => 'secret123',
            'phone' => '0612345678',
        ]);

        $response->assertRedirect(route('user.verification.notice'));

        $new = Candidat::where('email', 'sawlanana@gmail.com')->firstOrFail();
        $this->assertSame('sawlanana@gmail.com-1', $new->login);
    }

    public function test_admin_candidate_creation_avoids_soft_deleted_login_collision(): void
    {
        $admin = $this->makeAdmin();

        $old = $this->makeCandidat([
            'login' => 'john',
            'email' => 'john-old@example.com',
        ]);
        $old->delete();

        $this->actingAs($admin);

        Livewire::test(UserManagement::class)
            ->call('submitUser', [
                'userType' => 'candidat',
                'nom' => 'John',
                'prenom' => 'Doe',
                'email' => 'john@example.com',
                'phone' => '0612345678',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
                'is_active' => true,
            ])
            ->assertHasNoErrors()
            ->assertDispatched('user-modal-close');

        $created = Candidat::where('email', 'john@example.com')->firstOrFail();
        $this->assertSame('john-1', $created->login);
    }

    public function test_email_change_keeps_login_in_sync_and_avoids_collisions(): void
    {
        $candidat = $this->makeCandidat([
            'login' => 'legacy@example.com',
            'email' => 'legacy@example.com',
        ]);

        $other = $this->makeCandidat([
            'login' => 'new@example.com',
            'email' => 'other@example.com',
        ]);
        $other->delete();

        $this->assertSame('new@example.com-1', $candidat->loginForEmailChange('new@example.com'));

        $custom = $this->makeCandidat([
            'login' => 'custom-login',
            'email' => 'custom@example.com',
        ]);
        $this->assertNull($custom->loginForEmailChange('changed@example.com'));
    }

    public function test_model_slug_generators_avoid_soft_deleted_collisions(): void
    {
        $firstForm = DynamicForm::create(['title' => 'Même Formulaire']);
        $firstForm->delete();
        $secondForm = DynamicForm::create(['title' => 'Même Formulaire']);

        $this->assertNotSame($firstForm->slug, $secondForm->slug);
        $this->assertSame('meme-formulaire-2', $secondForm->slug);

        $firstProject = ProjectsList::create(['project_name' => 'Projet Commun', 'is_active' => true]);
        $firstProject->delete();
        $secondProject = ProjectsList::create(['project_name' => 'Projet Commun', 'is_active' => true]);

        $this->assertNotSame($firstProject->slug, $secondProject->slug);
        $this->assertSame('projet-commun-2', $secondProject->slug);
    }

    public function test_form_builder_saves_unique_slug_and_reorders_steps_without_unique_errors(): void
    {
        $existing = DynamicForm::create([
            'title' => 'Existing',
            'slug' => 'same-slug',
            'is_active' => true,
        ]);

        $component = Livewire::test(FormulaireBuilder::class)
            ->set('title', 'Nouveau formulaire')
            ->set('slug', 'same-slug')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $created = DynamicForm::where('title', 'Nouveau formulaire')->firstOrFail();
        $this->assertSame('same-slug-2', $created->slug);
        $this->assertSame(route('admin.formulaires.edit', $created->id), $component->effects['redirect']);

        $form = DynamicForm::create([
            'title' => 'Reorder',
            'slug' => 'reorder-'.uniqid(),
            'is_active' => true,
        ]);

        $step1 = DynamicFormStep::create([
            'dynamic_form_id' => $form->id,
            'title' => 'Étape 1',
            'step_number' => 1,
            'sort_order' => 1,
        ]);
        $step2 = DynamicFormStep::create([
            'dynamic_form_id' => $form->id,
            'title' => 'Étape 2',
            'step_number' => 2,
            'sort_order' => 2,
        ]);
        $step3 = DynamicFormStep::create([
            'dynamic_form_id' => $form->id,
            'title' => 'Étape 3',
            'step_number' => 3,
            'sort_order' => 3,
        ]);

        Livewire::test(FormulaireBuilder::class, ['id' => $form->id])
            ->call('moveStep', $step3->id, 'up')
            ->call('moveStep', $step1->id, 'down');

        $this->assertSame(1, $step3->fresh()->step_number);
        $this->assertSame(2, $step1->fresh()->step_number);
        $this->assertSame(3, $step2->fresh()->step_number);
    }

    public function test_duplicate_morocco_location_is_rejected_cleanly(): void
    {
        $this->actingAs($this->makeAdmin());

        $component = Livewire::test(AddressManager::class)
            ->call('openModal')
            ->set('region', 'Région Test Unicité')
            ->set('city', 'Ville Test Unicité')
            ->set('prefecture', 'Préfecture Test Unicité')
            ->call('save')
            ->assertHasNoErrors();

        $component
            ->call('openModal')
            ->set('region', 'Région Test Unicité')
            ->set('city', 'Ville Test Unicité')
            ->set('prefecture', 'Préfecture Test Unicité')
            ->call('save')
            ->assertHasErrors(['prefecture']);

        $this->assertSame(1, MoroccoLocation::where([
            'region' => 'Région Test Unicité',
            'city' => 'Ville Test Unicité',
            'prefecture' => 'Préfecture Test Unicité',
        ])->count());
    }

    public function test_material_reference_skips_soft_deleted_and_gapped_references(): void
    {
        $first = Material::create([
            'reference' => 'MAT-00001',
            'name' => 'Premier matériel',
        ]);
        $first->delete();

        $second = Material::create([
            'reference' => Material::generateReference(),
            'name' => 'Deuxième matériel',
        ]);

        $this->assertSame('MAT-00002', $second->reference);

        Material::create(['reference' => 'MAT-00003', 'name' => 'Troisième']);

        $nextReference = Material::generateReference();
        $this->assertSame('MAT-00004', $nextReference);
    }

    public function test_dynamic_form_submission_restores_soft_deleted_row_for_same_context(): void
    {
        $candidat = $this->makeCandidat();
        $form = DynamicForm::create([
            'title' => 'Formulaire de test',
            'slug' => 'formulaire-test',
            'is_active' => true,
        ]);
        $projectA = ProjectsList::create(['project_name' => 'Projet A', 'is_active' => true]);
        $projectB = ProjectsList::create(['project_name' => 'Projet B', 'is_active' => true]);

        $submission = DynamicFormSubmission::create([
            'dynamic_form_id' => $form->id,
            'candidat_id' => $candidat->id,
            'programe_id' => $projectA->id,
            'current_step' => 1,
            'is_submitted' => false,
        ]);
        $submission->delete();

        $restored = DynamicFormSubmission::findOrCreateForContext(
            $form->id,
            $candidat->id,
            $projectA->id,
            ['current_step' => 2]
        );

        $this->assertSame($submission->id, $restored->id);
        $this->assertFalse($restored->trashed());
        $this->assertSame(2, $restored->current_step);
        $this->assertSame(1, DynamicFormSubmission::withTrashed()
            ->where('dynamic_form_id', $form->id)
            ->where('candidat_id', $candidat->id)
            ->where('programe_id', $projectA->id)
            ->count());

        $otherProjectSubmission = DynamicFormSubmission::findOrCreateForContext(
            $form->id,
            $candidat->id,
            $projectB->id,
            ['current_step' => 1]
        );

        $this->assertNotSame($restored->id, $otherProjectSubmission->id);
        $this->assertSame($projectB->id, $otherProjectSubmission->programe_id);
    }

    public function test_association_parameter_updates_revive_soft_deleted_rows(): void
    {
        $parameter = AssociationParameter::create([
            'key' => 'dev_access_lock_enabled',
            'category' => 'security',
            'label' => 'Lock',
            'value' => '0',
        ]);
        $parameter->delete();

        $updated = AssociationParameter::updateOrCreateValue('dev_access_lock_enabled', [
            'value' => '1',
        ]);

        $this->assertSame($parameter->id, $updated->id);
        $this->assertFalse($updated->trashed());
        $this->assertSame('1', $updated->value);
        $this->assertSame(1, AssociationParameter::withTrashed()
            ->where('key', 'dev_access_lock_enabled')
            ->count());
    }

    public function test_newsletter_subscription_revives_soft_deleted_subscriber(): void
    {
        $subscriber = Newsletter::create(['email' => 'returning@example.com', 'is_active' => true]);
        $subscriber->delete();

        Livewire::test(SubscribeForm::class)
            ->set('email', 'returning@example.com')
            ->call('subscribe')
            ->assertHasNoErrors()
            ->assertSet('success', true);

        $restored = Newsletter::withTrashed()->where('email', 'returning@example.com')->firstOrFail();
        $this->assertFalse($restored->trashed());
        $this->assertTrue($restored->is_active);

        Livewire::test(SubscribeForm::class)
            ->set('email', 'returning@example.com')
            ->call('subscribe')
            ->assertHasErrors(['email']);
    }
}
