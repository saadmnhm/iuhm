<?php

namespace App\Livewire\Admin\DeveloperNotes;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AuditLog;
use App\Models\DeveloperNote;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * /admin/console/developer-notes
 *
 * Developers publish short notes about newly deployed features. Published
 * notes appear in the admin notification bell until each administrator has
 * opened them (red-dot indicator).
 */
#[Layout('layouts.admin', ['header' => 'Notes développeur'])]
class DeveloperNoteManager extends Component
{
    use ChecksPermissions;
    use WithPagination;

    public string $tab = 'notes';

    public string $search = '';

    public string $statusFilter = 'all';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $version = '';

    public string $category = 'feature';

    public string $body = '';

    public bool $publishNow = true;

    public bool $formPublished = false;

    public ?int $viewingId = null;

    public ?string $successMsg = null;

    public ?string $errorMsg = null;

    public function mount(): void
    {
        $this->ensureCan('developer_notes', 'view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['notes', 'audit'], true) ? $tab : 'notes';
        $this->resetPage();
    }

    public function openCreate(): void
    {
        $this->ensureCan('developer_notes', 'add');
        $this->resetForm();
        $this->editingId = null;
        $this->formPublished = false;
        $this->publishNow = true;
        $this->showForm = true;
        $this->successMsg = $this->errorMsg = null;
    }

    public function edit(int $id): void
    {
        $this->ensureCan('developer_notes', 'edit');

        $note = DeveloperNote::findOrFail($id);
        $this->editingId = $note->id;
        $this->title = $note->title;
        $this->version = (string) $note->version;
        $this->category = $note->category ?: 'feature';
        $this->body = $note->body;
        $this->formPublished = $note->published_at !== null;
        $this->publishNow = $note->published_at === null;
        $this->showForm = true;
        $this->successMsg = $this->errorMsg = null;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->ensureCan('developer_notes', $this->editingId ? 'edit' : 'add');

        $validated = $this->validate([
            'title' => 'required|string|max:180',
            'version' => 'nullable|string|max:60',
            'category' => 'required|string|in:'.implode(',', array_keys(DeveloperNote::CATEGORIES)),
            'body' => 'required|string|max:20000',
            'publishNow' => 'boolean',
        ]);

        $note = $this->editingId
            ? DeveloperNote::findOrFail($this->editingId)
            : new DeveloperNote;

        if (! $note->exists) {
            $note->created_by = auth()->id();
        }

        $note->fill([
            'title' => trim($validated['title']),
            'version' => filled($validated['version'] ?? null) ? trim((string) $validated['version']) : null,
            'category' => $validated['category'],
            'body' => trim($validated['body']),
        ]);

        $justPublished = false;
        if ($this->publishNow && $note->published_at === null) {
            $note->published_at = now();
            $justPublished = true;
        }

        $note->save();

        if ($justPublished) {
            AuditLog::record('publish', "Note développeur publiée : {$note->title}", [
                'module' => 'developer_notes',
                'category' => 'notes',
                'subject' => $note,
            ]);
            DeveloperNote::markReadBy(auth()->user(), $note->id);
        }

        $this->successMsg = $justPublished
            ? 'Note enregistrée et publiée : elle apparaît désormais dans les notifications des administrateurs.'
            : 'Note enregistrée.';
        $this->errorMsg = null;
        $this->showForm = false;
        $this->resetForm();
        $this->resetPage();
    }

    public function publishNote(int $id): void
    {
        $this->ensureCan('developer_notes', 'publish');

        $note = DeveloperNote::findOrFail($id);
        if ($note->published_at === null) {
            $note->published_at = now();
            $note->save();

            AuditLog::record('publish', "Note développeur publiée : {$note->title}", [
                'module' => 'developer_notes',
                'category' => 'notes',
                'subject' => $note,
            ]);
            DeveloperNote::markReadBy(auth()->user(), $note->id);

            $this->successMsg = 'Note publiée : elle apparaît désormais dans les notifications des administrateurs.';
        }
        $this->errorMsg = null;
    }

    public function unpublishNote(int $id): void
    {
        $this->ensureCan('developer_notes', 'publish');

        $note = DeveloperNote::findOrFail($id);
        if ($note->published_at !== null) {
            $note->published_at = null;
            $note->save();

            AuditLog::record('update', "Note développeur dépubliée : {$note->title}", [
                'module' => 'developer_notes',
                'category' => 'notes',
                'subject' => $note,
            ]);

            $this->successMsg = 'Note dépubliée : elle ne s’affiche plus dans les notifications.';
        }
        $this->errorMsg = null;
    }

    public function deleteNote(int $id): void
    {
        $this->ensureCan('developer_notes', 'delete');

        $note = DeveloperNote::findOrFail($id);
        $title = $note->title;
        $note->reads()->delete();
        $note->delete();

        $this->successMsg = "Note « {$title} » supprimée.";
        $this->errorMsg = null;
        $this->resetPage();
    }

    public function openNote(int $id): void
    {
        $this->viewingId = $id;
        DeveloperNote::markReadBy(auth()->user(), $id);
    }

    public function closeNote(): void
    {
        $this->viewingId = null;
    }

    public function markAllRead(): void
    {
        DeveloperNote::markAllReadFor(auth()->user());
        $this->successMsg = 'Toutes les notes sont marquées comme lues.';
    }

    protected function resetForm(): void
    {
        $this->reset('title', 'version', 'body', 'editingId');
        $this->category = 'feature';
        $this->publishNow = true;
        $this->formPublished = false;
    }

    public function render(): View
    {
        $user = auth()->user();
        $userId = $user?->getKey() ?? 0;

        $query = DeveloperNote::query()
            ->with('author')
            ->withCount(['reads as read_by_me' => function ($reads) use ($userId) {
                $reads->where('user_id', $userId);
            }]);

        if ($this->search !== '') {
            $needle = '%'.$this->search.'%';
            $query->where(function ($q) use ($needle) {
                $q->where('title', 'like', $needle)
                    ->orWhere('body', 'like', $needle)
                    ->orWhere('version', 'like', $needle);
            });
        }

        match ($this->statusFilter) {
            'published' => $query->whereNotNull('published_at'),
            'draft' => $query->whereNull('published_at'),
            'unread' => $query->published()->unreadBy($user),
            default => null,
        };

        $notes = $query->latest('created_at')->paginate(10);

        $viewingNote = $this->viewingId
            ? DeveloperNote::with('author')->find($this->viewingId)
            : null;

        return view('livewire.admin.developer-notes.developer-note-manager', [
            'notes' => $notes,
            'viewingNote' => $viewingNote,
            'categories' => DeveloperNote::CATEGORIES,
            'unreadCount' => DeveloperNote::unreadCountFor($user),
            'canAdd' => $this->canModuleAction('developer_notes', 'add'),
            'canEdit' => $this->canModuleAction('developer_notes', 'edit'),
            'canDelete' => $this->canModuleAction('developer_notes', 'delete'),
            'canPublish' => $this->canModuleAction('developer_notes', 'publish'),
        ]);
    }
}
