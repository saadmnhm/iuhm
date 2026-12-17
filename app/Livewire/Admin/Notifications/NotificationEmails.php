<?php

namespace App\Livewire\Admin\Notifications;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\NotificationEmail;
use App\Services\NotificationService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin', ['header' => 'Gestion des e-mails de notification'])]
class NotificationEmails extends Component
{
    use ChecksPermissions;

    public string $email = '';

    public string $label = '';

    public bool $isActive = true;

    public bool $allEvents = true;

    /** @var array<int, string> */
    public array $events = [];

    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(): void
    {
        $this->ensureCan('notifications', 'view', 'emails');
    }

    public function startCreate(): void
    {
        $this->ensureCan('notifications', 'add', 'emails');

        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->ensureCan('notifications', 'edit', 'emails');

        $record = NotificationEmail::findOrFail($id);

        $this->editingId = $record->id;
        $this->email = $record->email;
        $this->label = (string) ($record->label ?? '');
        $this->isActive = (bool) $record->is_active;
        $selected = is_array($record->events) ? $record->events : [];
        $this->allEvents = $selected === [];
        $this->events = $selected;
        $this->showForm = true;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->editingId ? $this->ensureCan('notifications', 'edit', 'emails') : $this->ensureCan('notifications', 'add', 'emails');

        $definitions = app(NotificationService::class)->events();
        $validEventKeys = array_keys($definitions);

        $validated = $this->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('notification_emails', 'email')->ignore($this->editingId),
            ],
            'label' => 'nullable|string|max:255',
            'isActive' => 'boolean',
            'allEvents' => 'boolean',
            'events' => 'array',
            'events.*' => ['string', Rule::in($validEventKeys)],
        ], [
            'email.required' => 'L\'adresse e-mail est obligatoire.',
            'email.email' => 'Adresse e-mail invalide.',
            'email.unique' => 'Cette adresse e-mail est déjà enregistrée.',
        ]);

        $events = $this->allEvents
            ? null
            : array_values(array_intersect($this->events, $validEventKeys));

        if (! $this->allEvents && $events === []) {
            $this->addError('events', 'Sélectionnez au moins un événement ou activez « Tous les événements ».');

            return;
        }

        $payload = [
            'email' => trim($validated['email']),
            'label' => trim((string) ($validated['label'] ?? '')) ?: null,
            'is_active' => (bool) $this->isActive,
            'events' => $events,
        ];

        if ($this->editingId) {
            NotificationEmail::findOrFail($this->editingId)->update($payload);
            session()->flash('success', 'Adresse e-mail mise à jour.');
        } else {
            NotificationEmail::create($payload);
            session()->flash('success', 'Adresse e-mail ajoutée.');
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $this->ensureCan('notifications', 'edit', 'emails');

        $record = NotificationEmail::findOrFail($id);
        $record->update(['is_active' => ! $record->is_active]);

        session()->flash('success', $record->is_active ? 'Adresse activée.' : 'Adresse désactivée.');
    }

    public function delete(int $id): void
    {
        $this->ensureCan('notifications', 'delete', 'emails');

        NotificationEmail::findOrFail($id)->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }

        session()->flash('success', 'Adresse e-mail supprimée.');
    }

    protected function resetForm(): void
    {
        $this->reset(['email', 'label', 'isActive', 'allEvents', 'events', 'editingId', 'showForm']);
        $this->isActive = true;
        $this->allEvents = true;
        $this->resetErrorBag();
    }

    public function render(NotificationService $notifications)
    {
        return view('livewire.admin.notifications.notification-emails', [
            'emails' => NotificationEmail::orderBy('email')->get(),
            'events' => $notifications->events(),
            'canAdd' => $this->canModuleAction('notifications', 'add', 'emails'),
            'canEdit' => $this->canModuleAction('notifications', 'edit', 'emails'),
            'canDelete' => $this->canModuleAction('notifications', 'delete', 'emails'),
        ]);
    }
}
