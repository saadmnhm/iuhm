<div>
    <div class="px-6 pb-6 pt-8 sm:px-8 sm:pt-10">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-emerald-700">System Configuration</p>
                <h2 class="mt-3 text-3xl font-black tracking-tight text-slate-900 sm:text-4xl">Gestion des rôles utilisateur</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">
                    Chaque rôle regroupe des permissions <strong>Module → Catégorie → Actions</strong>, avec restrictions optionnelles par école, antenne, classe, groupe ou département.
                    Un utilisateur peut cumuler plusieurs rôles : ses permissions sont l'union de tous.
                </p>
            </div>
            @if($canCreate)
                <a href="{{ route('admin.roles.create') }}" wire:navigate class="inline-flex items-center gap-2 self-start rounded-full bg-[#0f1d57] px-5 py-3 text-sm font-semibold text-white shadow-[0_12px_30px_rgba(15,23,42,0.22)] transition hover:bg-[#14256f]">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full border border-white/25 bg-white/10"><i class="ri-user-add-line text-sm"></i></span>
                    Créer un rôle
                </a>
            @endif
        </div>

        @if($successMsg)
            <div class="mt-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                <i class="ri-check-line text-lg text-emerald-600"></i><span>{{ $successMsg }}</span>
                <button wire:click="$set('successMsg', null)" class="ml-auto text-emerald-500 hover:text-emerald-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif
        @if($errorMsg)
            <div class="mt-6 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                <i class="ri-error-warning-line text-lg text-rose-500"></i><span>{{ $errorMsg }}</span>
                <button wire:click="$set('errorMsg', null)" class="ml-auto text-rose-500 hover:text-rose-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif

        <div class="mt-8 flex items-center gap-8 border-b border-slate-200">
            <button type="button" wire:click="setTab('roles')" class="relative pb-4 text-sm font-semibold {{ $tab === 'roles' ? 'text-slate-900' : 'text-slate-400' }} after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full {{ $tab === 'roles' ? 'after:bg-emerald-500' : 'after:bg-transparent' }}">Liste des rôles</button>
            <button type="button" wire:click="setTab('logs')" class="relative pb-4 text-sm font-medium {{ $tab === 'logs' ? 'text-slate-900' : 'text-slate-400' }} after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full {{ $tab === 'logs' ? 'after:bg-emerald-500' : 'after:bg-transparent' }}">Logs d'audit</button>
            @canmodule('activity_logs')
                <a href="{{ route('admin.audit.index') }}" wire:navigate class="pb-4 text-sm font-medium text-slate-400 transition hover:text-slate-900">Journal centralisé →</a>
            @endcanmodule
        </div>
    </div>

    <div class="px-4 pb-8 sm:px-6">
        @if($tab === 'roles')
            <div class="overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-[#0f1d57] text-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Date de création</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Nom du rôle</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Permissions</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Héritage</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Status</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold uppercase tracking-[0.16em]">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-slate-50/50">
                            @forelse($roles as $role)
                                @php
                                    $moduleKeys = $role->permissions->pluck('module_key')->unique()->values();
                                    $permissionLabels = $moduleKeys->map(fn ($key) => $allModules[$key]['label'] ?? $key)->values();
                                    $statusClasses = $role->can_access_admin ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-slate-200 text-slate-500 ring-slate-200';
                                @endphp
                                <tr class="transition hover:bg-white">
                                    <td class="px-6 py-5 text-[15px] font-semibold text-[#45464E]">{{ $role->created_at?->format('d M Y') ?? '—' }}</td>
                                    <td class="px-6 py-5">
                                        <div class="font-bold text-[16px] text-[#04103A]">{{ $role->label }}</div>
                                        <div class="text-xs text-slate-400">{{ $role->name }}@if($role->is_system) · système @endif</div>
                                    </td>
                                    <td class="px-6 py-5">
                                        @foreach($permissionLabels->take(3) as $label)
                                            <span class="mb-1 mr-1 inline-flex h-7 items-center justify-center rounded-full border border-white bg-emerald-200 px-2.5 text-[10px] font-black uppercase tracking-wide text-emerald-800 shadow-sm">{{ \Illuminate\Support\Str::of($label)->replace(['Gestion des ', 'Gestion '], '')->words(2, '')->upper()->substr(0, 3) }}</span>
                                        @endforeach
                                        @if($permissionLabels->count() > 3)
                                            <span class="inline-flex h-7 items-center justify-center rounded-full border border-white bg-slate-100 px-2 text-[11px] font-semibold text-slate-500 shadow-sm">+{{ $permissionLabels->count() - 3 }}</span>
                                        @elseif($permissionLabels->isEmpty())
                                            <span class="text-xs text-slate-400">Aucune</span>
                                        @endif
                                        <div class="mt-1 text-[11px] text-slate-400">{{ $role->permissions_count }} permission(s) détaillée(s)</div>
                                    </td>
                                    <td class="px-6 py-5 text-sm text-slate-500">{{ $role->parent_role_name ?? '—' }}</td>
                                    <td class="px-6 py-5">
                                        <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $statusClasses }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $role->can_access_admin ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $role->can_access_admin ? 'Active' : 'Deactivated' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex items-center justify-center gap-2 text-[#0f1d57]">
                                            @if($canEdit)
                                                <a href="{{ route('admin.roles.edit', $role->id) }}" wire:navigate class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-[#0f1d57]/5 transition hover:bg-[#0f1d57] hover:text-white" title="Modifier"><i class="ri-edit-2-line text-base"></i></a>
                                            @endif
                                            @if($canDelete && !$role->is_system)
                                                <button type="button" wire:click="deleteRole({{ $role->id }})" wire:confirm="Supprimer définitivement ce rôle ? Cette action est réservée aux rôles non assignés." class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-rose-50 text-rose-600 transition hover:bg-rose-600 hover:text-white" title="Supprimer"><i class="ri-delete-bin-2-fill text-base"></i></button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-16 text-center text-sm text-slate-500">Aucun rôle disponible.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-4 border-t border-slate-200 bg-white px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-slate-500">Affichage de {{ $roles->firstItem() ?? 0 }} à {{ $roles->lastItem() ?? 0 }} sur {{ $roles->total() }} rôles</p>
                    <div>{{ $roles->links('vendor.pagination.circle') }}</div>
                </div>
            </div>
        @else
            <div class="overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <div class="border-b border-slate-200 bg-slate-50 p-5">
                    <div class="grid gap-3 md:grid-cols-5">
                        <div class="relative md:col-span-2">
                            <i class="ri-search-line pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" wire:model.live="logsSearch" placeholder="Rechercher…" class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                        </div>
                        <select wire:model.live="logsModuleFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                            <option value="all">Tous les modules</option>
                            @foreach($modules as $moduleName)<option value="{{ $moduleName }}">{{ $moduleName }}</option>@endforeach
                        </select>
                        <select wire:model.live="logsActionFilter" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                            <option value="all">Toutes les actions</option>
                            @foreach($actions as $action)<option value="{{ $action }}">{{ \App\Models\AuditLog::ACTION_LABELS[$action] ?? ucfirst(str_replace('_', ' ', $action)) }}</option>@endforeach
                        </select>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="date" wire:model.live="logsDateFrom" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                            <input type="date" wire:model.live="logsDateTo" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                        </div>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-[#0f1d57] text-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Utilisateur</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Module / Action</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Description</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">IP</th>
                                <th class="px-6 py-4 text-left text-[11px] font-bold uppercase tracking-[0.16em]">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-slate-50/50">
                            @forelse(($logs ?? collect()) as $log)
                                <tr class="transition hover:bg-white">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900">{{ optional($log->user)->name ?? 'Système' }}</div>
                                        <div class="text-xs text-slate-400">{{ optional($log->user)->email ?? '—' }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-700">{{ \App\Models\AuditLog::ACTION_LABELS[$log->action] ?? str_replace('_', ' ', $log->action) }}</span>
                                        @if(!empty($log->module))<div class="mt-1 text-xs text-slate-400">{{ $log->module }} / {{ $log->category }}</div>@endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        {{ $log->description }}
                                        @if(!empty($log->old_values) || !empty($log->new_values))
                                            <details class="mt-1 text-xs"><summary class="cursor-pointer font-semibold text-[#0f1d57]">Avant / Après</summary>
                                                <pre class="mt-1 max-w-xl overflow-x-auto rounded-lg bg-slate-100 p-2">@json(['avant' => $log->old_values, 'après' => $log->new_values])</pre>
                                            </details>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-slate-500">{{ $log->ip_address }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-6 py-16 text-center text-sm text-slate-500">Aucun log trouvé.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-6 py-5"><div>{{ $logs?->links('vendor.pagination.circle') }}</div></div>
            </div>
        @endif
    </div>
</div>
