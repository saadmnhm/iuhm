{{--
    Tab-style audit panel for module pages that do not already expose a tab bar.
    Usage: @include('livewire.admin.partials.module-audit-panel', ['module' => 'finance'])
--}}
@php
    $module = $module ?? null;
    $label = $label ?? "Logs d'audit";
@endphp

<div x-data="{ auditOpen: false }" class="mt-6">
    <div class="flex items-center gap-6 border-b border-gray-200">
        <button type="button" @click="auditOpen = !auditOpen"
                class="relative pb-4 text-sm font-semibold text-slate-400 transition hover:text-slate-900"
                :class="auditOpen && 'text-slate-900'">
            <i class="ri-history-line mr-2"></i>{{ $label }}
            <span class="absolute inset-x-0 bottom-0 h-0.5 rounded-full bg-emerald-500 transition-opacity" :class="auditOpen ? 'opacity-100' : 'opacity-0'"></span>
        </button>
        <a href="{{ route('admin.audit.index', array_filter(['module' => $module])) }}" wire:navigate
           class="pb-4 text-sm font-medium text-slate-400 transition hover:text-slate-900">Journal centralisé →</a>
    </div>

    <div x-show="auditOpen" x-cloak class="mt-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <livewire:admin.audit.module-audit-logs :module="$module" />
    </div>
</div>
