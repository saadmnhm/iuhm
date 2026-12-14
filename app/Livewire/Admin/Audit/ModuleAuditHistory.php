<?php

namespace App\Livewire\Admin\Audit;

use App\Models\AuditLog;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Compact audit history filtered by module/category/subject.
 * Embed anywhere: <livewire:admin.audit.module-audit-history module="finance" subject-type="..." :subject-id="$id" />
 */
class ModuleAuditHistory extends Component
{
    public ?string $module = null;

    public ?string $category = null;

    public ?string $subjectType = null;

    public ?int $subjectId = null;

    public int $limit = 10;

    public function mount(?string $module = null, ?string $category = null, ?string $subjectType = null, $subjectId = null, int $limit = 10): void
    {
        $this->module = $module;
        $this->category = $category;
        $this->subjectType = $subjectType;
        $this->subjectId = $subjectId !== null ? (int) $subjectId : null;
        $this->limit = max(1, min($limit, 50));
    }

    public function render(): View
    {
        $logs = collect();
        if (AuditLog::available()) {
            $query = AuditLog::with(['user', 'candidatUser'])->latest();
            if ($this->module) {
                $query->where('module', $this->module);
            }
            if ($this->category) {
                $query->where('category', $this->category);
            }
            if ($this->subjectType && $this->subjectId) {
                $query->where('subject_type', $this->subjectType)->where('subject_id', $this->subjectId);
            }
            $logs = $query->take($this->limit)->get();
        }

        return view('livewire.admin.audit.module-audit-history', [
            'logs' => $logs,
            'centerUrl' => route('admin.audit.index', array_filter([
                'module' => $this->module,
                'category' => $this->category,
                'subject_type' => $this->subjectType,
                'subject_id' => $this->subjectId,
            ])),
        ]);
    }
}
