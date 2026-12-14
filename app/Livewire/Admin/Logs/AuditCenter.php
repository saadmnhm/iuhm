<?php

namespace App\Livewire\Admin\Logs;

use App\Models\AuditLog;
use App\Support\Params;
use Illuminate\Support\Collection;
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
    public string $userFilter = 'all';

    #[Url]
    public string $subjectTypeFilter = 'all';

    #[Url]
    public ?string $subject_type = null;

    #[Url]
    public ?int $subject_id = null;

    #[Url]
    public string $dateFrom = '';

    #[Url]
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

    public function updatingUserFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSubjectTypeFilter(): void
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
        $this->reset(['search', 'moduleFilter', 'categoryFilter', 'actionFilter', 'statusFilter', 'userFilter', 'subjectTypeFilter', 'dateFrom', 'dateTo']);
        $this->moduleFilter = 'all';
        $this->categoryFilter = 'all';
        $this->actionFilter = 'all';
        $this->statusFilter = 'all';
        $this->userFilter = 'all';
        $this->subjectTypeFilter = 'all';
        $this->clearSubjectFilter();
    }

    public function render(): View
    {
        $logs = collect();
        $modules = collect();
        $categories = collect();
        $actors = collect();
        $subjectTypes = collect();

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
            if ($this->subjectTypeFilter !== 'all') {
                $query->where('subject_type', $this->subjectTypeFilter);
            }
            $this->applyActorFilter($query);
            if ($this->subject_type && $this->subject_id) {
                $query->where('subject_type', $this->subject_type)->where('subject_id', $this->subject_id);
            }
            $query->betweenDates($this->dateFrom, $this->dateTo);
            if ($this->search !== '') {
                $search = $this->search;
                $query->where(function ($q) use ($search) {
                    $q->where('description', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('module', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhere('subject_id', $search)
                        ->orWhereHas('user', fn ($u) => $u->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('candidatUser', fn ($u) => $u->where('nom', 'like', "%{$search}%")->orWhere('prenom', 'like', "%{$search}%")->orWhere('login', 'like', "%{$search}%"));
                });
            }

            $logs = $query->paginate(Params::perPage('large', 20));
            $modules = AuditLog::whereNotNull('module')->distinct()->orderBy('module')->pluck('module');
            $catQuery = AuditLog::whereNotNull('category');
            if ($this->moduleFilter !== 'all') {
                $catQuery->where('module', $this->moduleFilter);
            }
            $categories = $catQuery->distinct()->orderBy('category')->pluck('category');
            $actors = $this->availableActors();
            $subjectTypes = AuditLog::whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type');
        }

        return view('livewire.admin.tools.audit-center', [
            'logs' => $logs,
            'modules' => $modules,
            'categories' => $categories,
            'actors' => $actors,
            'subjectTypes' => $subjectTypes,
            'actions' => AuditLog::available() ? AuditLog::whereNotNull('action')->distinct()->orderBy('action')->pluck('action') : collect(),
        ])->layout('layouts.admin', ['header' => 'Journal d\'audit centralisé']);
    }

    protected function applyActorFilter($query): void
    {
        $query->actor($this->userFilter);
    }

    /** Actor options: distinct user_type/user_id pairs with human labels. */
    protected function availableActors(): Collection
    {
        return AuditLog::actorOptions();
    }
}
