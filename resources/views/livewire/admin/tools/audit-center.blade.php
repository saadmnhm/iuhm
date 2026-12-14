<div class="px-4 pb-8 pt-6 sm:px-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-emerald-700">Audit centralisé</p>
            <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Journal d'audit</h2>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Toutes les actions importantes de l'application, filtrables par module, catégorie, action, utilisateur ou enregistrement. Les valeurs avant/après sont consultables par ligne. Aucun mot de passe ni jeton n'est jamais stocké.</p>
        </div>
        <a href="{{ route('admin.activity.logs') }}" wire:navigate class="text-sm font-semibold text-[#0f1d57] hover:underline">Anciens logs d'activité →</a>
    </div>

    @if($subject_type && $subject_id)
        <div class="mt-4 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <i class="ri-filter-line"></i>
            <span>Filtré sur l'enregistrement <strong>{{ class_basename($subject_type) }} #{{ $subject_id }}</strong></span>
            <button wire:click="clearSubjectFilter" class="ml-auto font-bold hover:underline">Retirer le filtre</button>
        </div>
    @endif

    <div class="mt-6 overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
        <div class="border-b border-slate-200 bg-slate-50 p-5">
            <div class="grid gap-3 md:grid-cols-3 xl:grid-cols-4">
                <div class="relative xl:col-span-2">
                    <i class="ri-search-line pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher (description, utilisateur…)" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                </div>
                <select wire:model.live="moduleFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Tous les modules</option>
                    @foreach($modules as $module)<option value="{{ $module }}">{{ $module }}</option>@endforeach
                </select>
                <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Toutes les catégories</option>
                    @foreach($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach
                </select>
                <select wire:model.live="actionFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Toutes les actions</option>
                    @foreach($actions as $action)<option value="{{ $action }}">{{ \App\Models\AuditLog::ACTION_LABELS[$action] ?? $action }}</option>@endforeach
                </select>
                <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Tous les statuts</option>
                    <option value="success">Succès</option>
                    <option value="denied">Accès refusé</option>
                    <option value="failed">Échec</option>
                </select>
                <select wire:model.live="userFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Tous les utilisateurs</option>
                    @foreach($actors as $actor)<option value="{{ $actor['value'] }}">{{ $actor['label'] }}</option>@endforeach
                </select>
                <select wire:model.live="subjectTypeFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="all">Tous les enregistrements</option>
                    @foreach($subjectTypes as $type)<option value="{{ $type }}">{{ class_basename($type) }}</option>@endforeach
                </select>
                <div class="grid grid-cols-2 gap-3 md:col-span-2 xl:col-span-2">
                    <input type="date" wire:model.live="dateFrom" aria-label="Date de début" class="rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <input type="date" wire:model.live="dateTo" aria-label="Date de fin" class="rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                </div>
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <button wire:click="resetFilters" class="text-xs font-bold text-[#0f1d57] hover:underline"><i class="ri-restart-line mr-1"></i>Réinitialiser les filtres</button>
                <p class="text-xs font-semibold text-slate-500">{{ method_exists($logs, 'total') ? $logs->total() : 0 }} entrée(s) — journal immuable (aucune modification ni suppression possible).</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-[#0f1d57] text-white">
                    <tr>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Date</th>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Utilisateur</th>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Module / Catégorie</th>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Action</th>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Description</th>
                        <th class="px-5 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">IP / Appareil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-slate-50/50">
                    @forelse($logs as $log)
                        <tr class="transition hover:bg-white" x-data="{ open: false }">
                            <td class="px-5 py-4 whitespace-nowrap text-sm text-slate-500">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $log->actor_name }}</div>
                                <div class="text-xs text-slate-400">{{ $log->user_type }}{{ $log->user_id ? ' #'.$log->user_id : '' }}</div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">{{ $log->module_label }}<div class="text-xs text-slate-400">{{ $log->category_label }}</div></td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ in_array($log->status, ['denied', 'failed'], true) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $log->action_label }}</span>
                                <div class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">{{ $log->status_label }}</div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-600">
                                <button type="button" @click="open = !open" class="text-left hover:text-[#0f1d57]">{{ $log->description }}</button>
                                <div x-show="open" x-collapse>
                                    <p class="mt-1 text-xs text-slate-400">Enregistrement : <strong>{{ $log->subject_label }}</strong></p>
                                    @if(!empty($log->old_values) || !empty($log->new_values))
                                        <div class="mt-2 grid gap-2 text-xs sm:grid-cols-2">
                                            <div class="rounded-lg bg-slate-100 p-2"><p class="font-bold text-slate-500">Avant</p><pre class="mt-1 overflow-x-auto">@json($log->old_values)</pre></div>
                                            <div class="rounded-lg bg-slate-100 p-2"><p class="font-bold text-slate-500">Après</p><pre class="mt-1 overflow-x-auto">@json($log->new_values)</pre></div>
                                        </div>
                                    @endif
                                    @if(!empty($log->properties))
                                        <p class="mt-2 text-xs text-slate-400">Métadonnées : <code>{{ json_encode($log->properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></p>
                                    @endif
                                    @if($log->subject_type)<p class="mt-1 text-xs text-slate-400">Type : {{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</p>@endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-500">
                                <div>{{ $log->ip_address ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $log->device_label }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-16 text-center text-sm text-slate-500">Aucun log pour ces filtres.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-6 py-5"><div>{{ $logs->links() }}</div></div>
    </div>
</div>
