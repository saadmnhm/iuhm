<?php

namespace App\Livewire\Admin\Logs;

use App\Models\AuditLog;
use App\Support\Params;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Centralized audit log viewer (audit_logs) with module/category/action
 * filters and before/after comparison. Legacy page /admin/activity-logs
 * remains available for backward compatibility.
 */
class AuditCenter extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $moduleFilter = 'all';

    #[Url]
    public string $categoryFilter = 'all';

    #[Url]
    public string $actionFilter = 'all';

    #[Url]
    public string $statusFilter = 'all';

    #[Url]
    public ?string $subject_type = null;

    #[Url]
    public ?int $subject_id = null;

    public string $dateFrom = '';

    public string $dateTo = '';

    protected $paginationTheme = 'tailwind';

    public function mount(): void
    {
        $this->moduleFilter = (string) (request()->query('module') ?: $this->moduleFilter);
        $this->categoryFilter = (string) (request()->query('category') ?: $this->categoryFilter);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingModuleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function clearSubjectFilter(): void
    {
        $this->subject_type = null;
        $this->subject_id = null;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'moduleFilter', 'categoryFilter', 'actionFilter', 'statusFilter', 'dateFrom', 'dateTo']);
        $this->moduleFilter = 'all';
        $this->categoryFilter = 'all';
        $this->actionFilter = 'all';
        $this->statusFilter = 'all';
        $this->clearSubjectFilter();
    }

    public function render(): View
    {
        $logs = collect();
        $modules = collect();
        $categories = collect();

        if (AuditLog::available()) {
            $query = AuditLog::with(['user', 'candidatUser'])->latest();

            if ($this->moduleFilter !== 'all') {
                $query->where('module', $this->moduleFilter);
            }
            if ($this->categoryFilter !== 'all') {
                $query->where('category', $this->categoryFilter);
            }
            if ($this->actionFilter !== 'all') {
                $query->where('action', $this->actionFilter);
            }
            if ($this->statusFilter !== 'all') {
                $query->where('status', $this->statusFilter);
            }
            if ($this->subject_type && $this->subject_id) {
                $query->where('subject_type', $this->subject_type)->where('subject_id', $this->subject_id);
            }
            if ($this->dateFrom !== '') {
                $query->whereDate('created_at', '>=', $this->dateFrom);
            }
            if ($this->dateTo !== '') {
                $query->whereDate('created_at', '<=', $this->dateTo);
            }
            if ($this->search !== '') {
                $search = $this->search;
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            }

            $logs = $query->paginate(Params::perPage('large', 20));
            $modules = AuditLog::whereNotNull('module')->distinct()->orderBy('module')->pluck('module');
            $catQuery = AuditLog::whereNotNull('category');
            if ($this->moduleFilter !== 'all') {
                $catQuery->where('module', $this->moduleFilter);
            }
            $categories = $catQuery->distinct()->orderBy('category')->pluck('category');
        }

        return view('livewire.admin.tools.audit-center', [
            'logs' => $logs,
            'modules' => $modules,
            'categories' => $categories,
            'actions' => AuditLog::available() ? AuditLog::whereNotNull('action')->distinct()->orderBy('action')->pluck('action') : collect(),
        ])->layout('layouts.admin', ['header' => 'Journal d\'audit centralisé']);
    }
}
