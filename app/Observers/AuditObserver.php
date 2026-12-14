<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically audits create/update/delete/restore on core ERP models.
 * Registered centrally in AppServiceProvider for AuditLog::subjects() keys.
 * Never throws (AuditLog::record already guards every failure path).
 *
 * Special cases:
 *  - password changes become "password_change" without storing the hash,
 *  - is_active flips become "activate"/"deactivate",
 *  - assignment-only updates become "assign",
 *  - noisy attributes (timestamps, login counters, tokens) are ignored.
 */
class AuditObserver
{
    /** Fields whose change alone means "assignment" rather than "update". */
    protected const ASSIGNMENT_FIELDS = ['reviewed_by', 'assigned_to', 'assigned_user_id'];

    /** Fields whose change is reported as a status change. */
    protected const STATUS_FIELDS = ['status', 'review_status', 'workflow_status'];

    public function created(Model $model): void
    {
        $this->record($model, 'create', null, $this->snapshot($model));
    }

    public function updated(Model $model): void
    {
        $changes = $model->getChanges();
        foreach (AuditLog::ignoredAttributes() as $attribute) {
            unset($changes[$attribute]);
        }

        // Never store password hashes; keep a clear action instead.
        if ($model->wasChanged('password')) {
            unset($changes['password']);
            $this->record(
                $model,
                'password_change',
                null,
                null,
                ['model' => $model->getMorphClass(), 'subject_label' => $this->subjectLabel($model)],
                'Mot de passe modifié : '.$this->subjectLabel($model)
            );
        }

        // Account activation/deactivation.
        if ($model->wasChanged('is_active')) {
            unset($changes['is_active']);
            $active = (bool) $model->getAttribute('is_active');
            $this->record(
                $model,
                $active ? 'activate' : 'deactivate',
                null,
                null,
                ['model' => $model->getMorphClass(), 'subject_label' => $this->subjectLabel($model), 'is_active' => $active],
                ($active ? 'Compte activé : ' : 'Compte désactivé : ').$this->subjectLabel($model)
            );
        }

        if ($changes === []) {
            return;
        }

        $old = [];
        foreach (array_keys($changes) as $key) {
            $old[$key] = $model->getOriginal($key);
        }

        $properties = [
            'model' => $model->getMorphClass(),
            'subject_label' => $this->subjectLabel($model),
            'changed_fields' => array_keys($changes),
        ];

        foreach (self::STATUS_FIELDS as $statusField) {
            if (array_key_exists($statusField, $changes)) {
                $properties['status_change'] = [
                    'field' => $statusField,
                    'old' => $old[$statusField] ?? null,
                    'new' => $changes[$statusField],
                ];
                break;
            }
        }

        $action = 'update';
        if (array_diff(array_keys($changes), self::ASSIGNMENT_FIELDS) === []) {
            $action = 'assign';
        }

        $this->record($model, $action, $old, $changes, $properties);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'delete', $this->snapshot($model), null);
    }

    public function restored(Model $model): void
    {
        $this->record($model, 'restore', null, $this->snapshot($model));
    }

    protected function snapshot(Model $model): array
    {
        $attributes = $model->getAttributes();

        foreach (AuditLog::ignoredAttributes() as $attribute) {
            unset($attributes[$attribute]);
        }

        return $attributes;
    }

    protected function record(
        Model $model,
        string $action,
        ?array $old,
        ?array $new,
        array $properties = [],
        ?string $description = null
    ): void {
        [$module, $category] = AuditLog::subjects()[$model->getMorphClass()] ?? [null, null];

        AuditLog::record($action, $description ?? $this->describe($model, $action, $new), [
            'module' => $module,
            'category' => $category,
            'subject' => $model,
            'old_values' => $old,
            'new_values' => $new,
            'properties' => array_merge(['model' => $model->getMorphClass()], $properties),
        ]);
    }

    protected function describe(Model $model, string $action, ?array $changed = null): string
    {
        $label = class_basename($model);
        $ref = $model->getKey();
        $name = $this->subjectLabel($model);
        $suffix = $name !== '' ? ' : '.$name : ($ref ? " (#{$ref})" : '');

        return match ($action) {
            'create' => "{$label} créé{$suffix}",
            'delete' => "{$label} supprimé{$suffix}",
            'restore' => "{$label} restauré{$suffix}",
            'assign' => "{$label} — attribution mise à jour{$suffix}",
            default => $this->describeUpdate($label, $suffix, $changed),
        };
    }

    protected function describeUpdate(string $label, string $suffix, ?array $changed): string
    {
        $changed = array_values(array_diff(array_keys($changed ?? []), ['updated_at']));
        if ($changed === []) {
            return "{$label} mis à jour{$suffix}";
        }

        $fields = implode(', ', array_slice($changed, 0, 5));

        return "{$label} mis à jour{$suffix} ({$fields})";
    }

    /** Best-effort human label for the affected record. */
    protected function subjectLabel(Model $model): string
    {
        foreach (['name', 'label', 'title', 'project_name', 'reference', 'code', 'email', 'login'] as $attribute) {
            $candidate = $model->getAttribute($attribute);
            if (is_string($candidate) && trim($candidate) !== '') {
                return $candidate;
            }
        }

        $firstName = $model->getAttribute('prenom');
        $lastName = $model->getAttribute('nom');
        if (is_string($lastName) && trim($lastName) !== '') {
            $full = trim($lastName.' '.(is_string($firstName) ? $firstName : ''));

            return $full;
        }

        $key = $model->getKey();

        return $key ? '#'.$key : '';
    }
}
