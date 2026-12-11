<?php

namespace App\Livewire\Admin\Audit;

use App\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Full-width audit log table for a single module (and optionally a category or
 * a specific subject). Designed to live inside a "Logs d'audit" tab on any
 * module page, mirroring the tab found on the users page.
 */
class ModuleAuditLogs extends Component
{
    use WithPagination;

    public string $module = '';

    public ?string $category = null;

    public ?string $subjectType = null;

    public ?int $subjectId = null;

    public int $perPage = 15;

    public string $search = '';

    public string $actionFilter = 'all';

    public string $dateFrom = '';

    public string $dateTo = '';

    protected $paginationTheme = 'tailwind';

    public function mount(
        string $module = '',
        ?string $category = null,
        ?string $subjectType = null,
        $subjectId = null,
        int $perPage = 15,
    ): void {
        $this->module = $module;
        $this->category = $category;
        $this->subjectType = $subjectType;
        $this->subjectId = $subjectId !== null ? (int) $subjectId : null;
        $this->perPage = max(5, min($perPage, 100));
    }

    public function updatingSearch(): void
    {
        $this->resetPage('auditPage');
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage('auditPage');
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage('auditPage');
    }

    public function updatingDateTo(): void
    {
        $this->resetPage('auditPage');
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'actionFilter', 'dateFrom', 'dateTo');
        $this->resetPage('auditPage');
    }

    public function render(): View
    {
        $logs = new LengthAwarePaginator([], 0, $this->perPage, 1, ['pageName' => 'auditPage']);
        $actions = collect();

        if (AuditLog::available()) {
            $query = AuditLog::query()->with('user');

            if ($this->module !== '') {
                $query->where('module', $this->module);
            }
            if ($this->category) {
                $query->where('category', $this->category);
            }
            if ($this->subjectType && $this->subjectId) {
                $query->where('subject_type', $this->subjectType)
                    ->where('subject_id', $this->subjectId);
            }

            if ($this->search !== '') {
                $needle = '%'.$this->search.'%';
                $query->where(function ($q) use ($needle) {
                    $q->where('description', 'like', $needle)
                        ->orWhere('action', 'like', $needle)
                        ->orWhere('category', 'like', $needle)
                        ->orWhereHas('user', function ($u) use ($needle) {
                            $u->where('email', 'like', $needle)
                                ->orWhere('nom', 'like', $needle)
                                ->orWhere('prenom', 'like', $needle);
                        });
                });
            }

            if ($this->actionFilter !== 'all') {
                $query->where('action', $this->actionFilter);
            }
            if ($this->dateFrom !== '') {
                $query->whereDate('created_at', '>=', $this->dateFrom);
            }
            if ($this->dateTo !== '') {
                $query->whereDate('created_at', '<=', $this->dateTo);
            }

            $logs = $query->latest()->paginate($this->perPage, ['*'], 'auditPage');

            $actions = AuditLog::query()
                ->when($this->module !== '', fn ($q) => $q->where('module', $this->module))
                ->distinct()
                ->orderBy('action')
                ->pluck('action')
                ->filter()
                ->values();
        }

        return view('livewire.admin.audit.module-audit-logs', [
            'logs' => $logs,
            'actions' => $actions,
            'moduleLabel' => config('modules.definitions.'.$this->module.'.label', ucfirst(str_replace('_', ' ', $this->module))),
            'centerUrl' => route('admin.audit.index', array_filter([
                'module' => $this->module,
                'category' => $this->category,
            ])),
        ]);
    }
}
