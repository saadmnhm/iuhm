<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatically audits create/update/delete on core ERP models.
 * Registered centrally in AppServiceProvider for AuditLog::SUBJECT_MAP keys.
 * Never throws (AuditLog::record already guards every failure path).
 */
class AuditObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'create', null, $this->snapshot($model));
    }

    public function updated(Model $model): void
    {
        $dirty = $model->getChanges();
        unset($dirty['updated_at']);
        if ($dirty === []) {
            return;
        }
        $old = [];
        foreach (array_keys($dirty) as $key) {
            $old[$key] = $model->getOriginal($key);
        }
        $this->record($model, 'update', $old, $dirty);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'delete', $this->snapshot($model), null);
    }

    protected function snapshot(Model $model): array
    {
        $attributes = $model->getAttributes();
        unset($attributes['password'], $attributes['remember_token'], $attributes['created_at'], $attributes['updated_at']);

        return $attributes;
    }

    protected function record(Model $model, string $action, ?array $old, ?array $new): void
    {
        [$module, $category] = AuditLog::SUBJECT_MAP[$model->getMorphClass()] ?? [null, null];
        AuditLog::record($action, $this->describe($model, $action), [
            'module' => $module,
            'category' => $category,
            'subject' => $model,
            'old_values' => $old,
            'new_values' => $new,
            'properties' => ['model' => $model->getMorphClass()],
        ]);
    }

    protected function describe(Model $model, string $action): string
    {
        $label = class_basename($model);
        $ref = $model->getKey();
        // Localized attributes may be arrays (JSON) — only use scalar names.
        $name = null;
        foreach (['name', 'label', 'title', 'reference'] as $attribute) {
            $candidate = $model->getAttribute($attribute);
            if (is_string($candidate) && $candidate !== '') {
                $name = $candidate;
                break;
            }
        }
        if ($action === 'create') {
            return "{$label} créé".($name ? " : {$name}" : " (#{$ref})");
        }
        if ($action === 'delete') {
            return "{$label} supprimé".($name ? " : {$name}" : " (#{$ref})");
        }

        return "{$label} mis à jour".($name ? " : {$name}" : " (#{$ref})");
    }
}
