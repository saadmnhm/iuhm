<?php

namespace App\Livewire\Admin\Project;

use App\Livewire\Concerns\ManagesGallery;
use App\Livewire\Concerns\ManagesSeo;
use App\Models\AdminActivityLog;
use App\Models\Project;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProjectForm extends Component
{
    use ManagesGallery, ManagesSeo, WithFileUploads;

    public $projectId = null;

    public bool $editMode = false;

    public $title;

    public $title_ar;

    public $short_description;

    public $short_description_ar;

    public $description;

    public $description_ar;

    public $featured_image;

    public $newImage;

    public $slug;

    public $status;

    public $location;

    public $partner;

    public $tags_input;

    public $external_link;

    public $sort_order;

    public $is_published = false;

    protected $paginationTheme = 'tailwind';

    protected function rules()
    {
        return array_merge([
            'title' => 'required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'short_description' => 'nullable|string|max:500',
            'short_description_ar' => 'nullable|string|max:500',
            'description' => 'required|string',
            'description_ar' => 'nullable|string',
            'featured_image' => 'nullable|string|max:255',
            'newImage' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:' . \App\Support\Params::int('documents.upload.image_max_kb', 2048),
            'status' => 'nullable|string|max:50',
            'location' => 'nullable|string|max:255',
            'partner' => 'nullable|string|max:255',
            'tags_input' => 'nullable|string|max:500',
            'external_link' => 'nullable|url|max:255',
            'sort_order' => 'nullable|integer',
            'is_published' => 'boolean',
        ], $this->seoRules('projects', $this->projectId), $this->galleryRules());
    }

    public function mount($id = 'new')
    {
        if ($id && $id !== 'new') {
            $this->editMode = true;

            // The edit link passes the numeric ID, but accept a slug too.
            $project = is_numeric($id)
                ? Project::findOrFail($id)
                : Project::where('slug', $id)->firstOrFail();

            $this->projectId = $project->id;
            $this->title = is_array($project->title) ? ($project->title['fr'] ?? $project->title['ar'] ?? (array_values($project->title)[0] ?? '')) : ($project->title ?? '');
            $this->title_ar = is_array($project->title) ? ($project->title['ar'] ?? '') : '';
            $this->short_description = is_array($project->short_description) ? ($project->short_description['fr'] ?? $project->short_description['ar'] ?? (array_values($project->short_description)[0] ?? '')) : ($project->short_description ?? '');
            $this->short_description_ar = is_array($project->short_description) ? ($project->short_description['ar'] ?? '') : '';
            $this->description = is_array($project->description) ? ($project->description['fr'] ?? $project->description['ar'] ?? (array_values($project->description)[0] ?? '')) : ($project->description ?? '');
            $this->description_ar = is_array($project->description) ? ($project->description['ar'] ?? '') : '';
            $this->slug = $project->slug;
            $this->featured_image = $project->featured_image;
            $this->status = $project->status;
            $this->location = $project->location;
            $this->partner = $project->partner;
            $this->tags_input = $project->tags ? implode(', ', $project->tags) : '';
            $this->external_link = $project->external_link;
            $this->sort_order = $project->sort_order;
            $this->is_published = $project->is_published;
            $this->loadGallery($project);
            $this->loadSeo($project);
        } else {
            $this->editMode = false;
            $this->status = 'planned';
            $this->sort_order = 0;
            $this->slugTouched = false;
            $this->seoTitleTouched = false;
        }
    }

    public function save()
    {
        // Safety net: if the form was opened as "new" but the submitted slug
        // already belongs to a project, treat it as an update instead of
        // silently creating a duplicate.
        if (! $this->projectId && filled($this->slug)) {
            $existing = Project::where('slug', $this->slug)->first();
            if ($existing) {
                $this->projectId = $existing->id;
                $this->editMode = true;
            }
        }

        $project = $this->projectId ? Project::find($this->projectId) : null;

        $this->prepareSeoSlug(Project::class, $project);
        $this->validate();

        $data = [
            'title' => ['fr' => $this->title, 'ar' => $this->title_ar ?: null],
            'description' => ['fr' => $this->description, 'ar' => $this->description_ar ?: null],
            'short_description' => ['fr' => $this->short_description, 'ar' => $this->short_description_ar ?: null],
            'slug' => $this->slug ?: Project::generateSlug($this->title),
            'featured_image' => $this->featured_image ?: null,
            'status' => $this->status ?: 'planned',
            'location' => $this->location ?: null,
            'partner' => $this->partner ?: null,
            'tags' => $this->tags_input ? array_map('trim', explode(',', $this->tags_input)) : null,
            'external_link' => $this->external_link ?: null,
            'sort_order' => $this->sort_order ?: 0,
            'is_published' => $this->is_published,
        ];

        $data['published_at'] = $this->is_published
            ? ($project?->published_at ?? now())
            : null;

        if ($this->newImage) {
            $filename = uniqid('project_').'.'.$this->newImage->getClientOriginalExtension();
            $this->newImage->storeAs('project', $filename, 'uploads');
            $data['featured_image'] = 'uploads/project/'.$filename;

            $project?->deleteStoredMedia($project->featured_image);
        }

        $data['gallery'] = $this->processGalleryUploads('project');

        $data = array_merge($data, $this->seoAttributes(Project::class, $project));

        try {
            if ($project) {
                $project->update($data);
                $this->editMode = true;
                $this->projectId = $project->id;

                $title = $project->getLocalized('title') ?: ('Projet #'.$project->id);
                AdminActivityLog::log('project_updated', "Updated project: {$title}", Project::class, $project->id);

                if ($this->newImage) {
                    $this->featured_image = $data['featured_image'];
                    $this->newImage = null;
                }

                $this->syncGalleryState($data['gallery'] ?? [], $project);

                $this->dispatch('alert', [
                    'type' => 'success',
                    'title' => 'Succès',
                    'message' => 'Projet mis à jour avec succès!',
                ]);

                return;
            }

            $data['author_id'] = auth()->id();
            $project = Project::create($data);

            $this->syncGalleryState($data['gallery'] ?? [], $project);

            $title = $project->getLocalized('title') ?: ('Projet #'.$project->id);
            AdminActivityLog::log('project_created', "Created project: {$title}", Project::class, $project->id);

            // Redirect to the edit URL so a reload or later save updates this
            // project instead of creating another one from the /new URL.
            session()->flash('success', 'Projet créé avec succès!');

            return redirect()->route('admin.project.form', ['id' => $project->id]);

        } catch (\Exception $e) {
            report($e);

            $this->dispatch('alert', [
                'type' => 'error',
                'title' => 'Erreur',
                'message' => 'Une erreur est survenue lors de l\'enregistrement.',
            ]);
        }
    }

    public function resetForm()
    {
        return redirect()->route('admin.project.index');
    }

    public function removeImage(): void
    {
        $project = $this->projectId ? Project::find($this->projectId) : null;

        if ($project && filled($project->featured_image)) {
            $project->deleteStoredMedia($project->featured_image);
            $project->update(['featured_image' => null]);
        }

        $this->featured_image = null;
        $this->newImage = null;
        $this->resetValidation('newImage');

        $this->dispatch('alert', [
            'type' => 'success',
            'title' => 'Succès',
            'message' => 'Image de couverture supprimée.',
        ]);
    }

    public function render()
    {
        $seo = $this->seoEditorState([
            'content' => $this->description,
            'excerpt' => $this->short_description,
            'image' => $this->newImage ? $this->newImage->temporaryUrl() : $this->seoMediaUrl($this->featured_image),
            'base_url' => url('projects'),
            'section' => 'Projets',
        ]);

        return view('livewire.admin.project.project-form', ['seo' => $seo])
            ->layout('layouts.admin', ['header' => 'Gestion des Projets']);
    }
}
