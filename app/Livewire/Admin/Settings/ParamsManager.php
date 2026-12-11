<?php

namespace App\Livewire\Admin\Settings;

use App\Livewire\Concerns\ChecksPermissions;
use App\Models\AuditLog;
use App\Services\ParameterService;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * /admin/console/params — centralized parameter manager.
 * Parameters are stored in config/params/*.php (PHP arrays). Values are
 * validated against the catalog and written safely (var_export, backups,
 * cache invalidation). Only users with system_params edit permission may save.
 */
class ParamsManager extends Component
{
    use ChecksPermissions;
    use WithFileUploads;

    public string $search = '';

    public string $moduleFilter = 'all';

    /** Flat list of entries; wire:model uses numeric indexes (dots in keys). */
    public array $entries = [];

    public $importFile;

    public ?string $successMsg = null;

    public ?string $errorMsg = null;

    public function mount(): void
    {
        $this->ensureCan('system_params', 'view');
        $this->loadEntries();
    }

    protected function loadEntries(): void
    {
        $this->entries = [];
        foreach (app(ParameterService::class)->definitions() as $key => $definition) {
            $current = app(ParameterService::class)->get($key);
            $this->entries[] = [
                'key' => $key,
                'file' => $definition['file'],
                'module_label' => $definition['module_label'],
                'category' => $definition['category'],
                'category_label' => $definition['category_label'],
                'label' => $definition['label'],
                'description' => $definition['description'] ?? '',
                'type' => $definition['type'],
                'options' => $definition['options'] ?? [],
                'default' => $definition['default'],
                'value' => $this->toInput($definition['type'], $current),
                'current' => $current,
            ];
        }
    }

    protected function toInput(string $type, mixed $value): mixed
    {
        return match ($type) {
            'array', 'json' => json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            // Radio-friendly representation for boolean (activate/deactivate) params.
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            default => $value,
        };
    }

    protected function fromInput(array $entry): mixed
    {
        $value = $entry['value'];

        return match ($entry['type']) {
            'array', 'json' => is_string($value) ? json_decode($value, true) : $value,
            'integer' => is_numeric($value) ? (int) $value : $value,
            'decimal' => is_numeric($value) ? (float) $value : $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => is_string($value) ? trim($value) : $value,
        };
    }

    protected function isModified(array $entry): bool
    {
        $current = app(ParameterService::class)->get($entry['key']);
        $input = $this->fromInput($entry);

        return $current != $input;
    }

    public function save(): void
    {
        $this->ensureCan('system_params', 'edit');
        $this->successMsg = $this->errorMsg = null;

        $changed = [];
        $oldValues = [];
        foreach ($this->entries as $entry) {
            if ($this->isModified($entry)) {
                $changed[$entry['key']] = $this->fromInput($entry);
                $oldValues[$entry['key']] = $entry['current'];
            }
        }

        if ($changed === []) {
            $this->successMsg = 'Aucune modification à enregistrer.';

            return;
        }

        try {
            app(ParameterService::class)->setMany($changed);
        } catch (\InvalidArgumentException $e) {
            $errors = json_decode($e->getMessage(), true);
            if (is_array($errors)) {
                foreach ($errors as $key => $message) {
                    $index = collect($this->entries)->search(fn ($entry) => $entry['key'] === $key);
                    if ($index !== false) {
                        $this->addError("entries.{$index}.value", $message);
                    }
                }
            }
            $this->errorMsg = 'Certaines valeurs sont invalides (voir le détail sous chaque paramètre).';

            return;
        }

        AuditLog::record('update', count($changed).' paramètre(s) système modifié(s)', [
            'module' => 'system_params',
            'category' => 'parametres',
            'old_values' => $oldValues,
            'new_values' => $changed,
        ]);

        $this->loadEntries();
        $this->successMsg = 'Paramètres enregistrés. Le cache de configuration a été invalidé, les changements sont actifs.';
    }

    public function resetValues(): void
    {
        $this->loadEntries();
        $this->successMsg = $this->errorMsg = null;
        $this->resetErrorBag();
    }

    public function restoreDefault(int $index): void
    {
        $this->ensureCan('system_params', 'edit');
        $entry = $this->entries[$index] ?? null;
        if (! $entry) {
            return;
        }
        $previous = app(ParameterService::class)->get($entry['key']);
        app(ParameterService::class)->restoreDefault($entry['key']);
        AuditLog::record('restore', "Paramètre restauré à sa valeur par défaut : {$entry['key']}", [
            'module' => 'system_params',
            'category' => 'parametres',
            'old_values' => [$entry['key'] => $previous],
            'new_values' => [$entry['key'] => $entry['default']],
        ]);
        $this->loadEntries();
        $this->successMsg = "Valeur par défaut restaurée pour {$entry['key']}.";
    }

    public function restoreCategory(string $file, string $category): void
    {
        $this->ensureCan('system_params', 'edit');
        $count = app(ParameterService::class)->restoreCategory($file, $category);
        AuditLog::record('restore', "{$count} paramètre(s) restauré(s) ({$file}.{$category})", [
            'module' => 'system_params',
            'category' => 'parametres',
        ]);
        $this->loadEntries();
        $this->successMsg = "{$count} paramètre(s) restauré(s) à leurs valeurs par défaut.";
    }

    public function importParams(): void
    {
        $this->ensureCan('system_params', 'import');
        $this->validate([
            'importFile' => ['required', 'file', 'max:5120'],
        ], ['importFile.required' => 'Choisissez un fichier JSON à importer.']);

        $data = json_decode($this->importFile->get(), true);
        if (! is_array($data)) {
            $this->errorMsg = 'Fichier JSON invalide.';

            return;
        }

        $result = app(ParameterService::class)->import($data);
        if ($result['errors'] !== []) {
            $lines = [];
            foreach ($result['errors'] as $key => $error) {
                $lines[] = "{$key} : {$error}";
            }
            $this->errorMsg = 'Import refusé, aucune valeur appliquée : '.implode(' · ', $lines);

            return;
        }

        AuditLog::record('import', $result['applied'].' paramètre(s) importé(s)', [
            'module' => 'system_params',
            'category' => 'parametres',
            'new_values' => $data,
        ]);
        $this->importFile = null;
        $this->loadEntries();
        $this->successMsg = "Import terminé : {$result['applied']} paramètre(s) appliqué(s), cache invalidé.";
    }

    public function render(): View
    {
        $visible = collect($this->entries)
            ->map(fn (array $entry, int $index) => array_merge($entry, ['idx' => $index, 'modified' => $this->isModified($entry)]));

        $needle = mb_strtolower(trim($this->search));
        if ($needle !== '') {
            $visible = $visible->filter(fn (array $entry) => str_contains(mb_strtolower($entry['key'].' '.$entry['label'].' '.$entry['description']), $needle));
        }
        if ($this->moduleFilter !== 'all') {
            $visible = $visible->filter(fn (array $entry) => $entry['file'] === $this->moduleFilter);
        }

        $grouped = $visible
            ->groupBy('module_label')
            ->map(fn ($byCategory) => $byCategory->groupBy('category_label'));

        $modules = collect($this->entries)->pluck('module_label', 'file')->unique();

        return view('livewire.admin.settings.params-manager', [
            'grouped' => $grouped,
            'modules' => $modules,
            'modifiedCount' => (int) $visible->where('modified', true)->count(),
            'canEdit' => auth()->user()?->canAccessModule('system_params', 'edit') ?? false,
            'canImport' => auth()->user()?->canAccessModule('system_params', 'import') ?? false,
        ])->layout('layouts.admin', ['header' => 'Paramètres Système']);
    }
}
