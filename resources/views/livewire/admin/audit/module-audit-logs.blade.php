<div>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold text-[#04103A]">Logs d'audit — module {{ $moduleLabel }}</h3>
            <p class="text-sm text-gray-500">Actions enregistrées sur ce module (créations, modifications, suppressions, validations…), automatiquement filtrées.</p>
        </div>
        <a href="{{ $centerUrl }}" wire:navigate class="text-sm font-semibold text-[#0f1d57] hover:underline">Journal centralisé complet →</a>
    </div>

    <div class="mt-4 grid gap-3 md:grid-cols-5">
        <div class="relative md:col-span-2">
            <i class="ri-search-line pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher (description, utilisateur…)" class="w-full rounded-full border border-gray-300 bg-white py-3 pl-11 pr-4 text-sm outline-none focus:border-[#0f1d57]">
        </div>
        <select wire:model.live="actionFilter" class="rounded-full border border-gray-300 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
            <option value="all">Toutes les actions</option>
            @foreach($actions as $action)
                <option value="{{ $action }}">{{ \App\Models\AuditLog::ACTION_LABELS[$action] ?? ucfirst(str_replace('_', ' ', $action)) }}</option>
            @endforeach
        </select>
        <select wire:model.live="userFilter" class="rounded-full border border-gray-300 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
            <option value="all">Tous les utilisateurs</option>
            @foreach($actors as $actor)
                <option value="{{ $actor['value'] }}">{{ $actor['label'] }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-2 gap-3">
            <input type="date" wire:model.live="dateFrom" aria-label="Date de début" class="rounded-full border border-gray-300 bg-white px-3 py-3 text-sm outline-none focus:border-[#0f1d57]">
            <input type="date" wire:model.live="dateTo" aria-label="Date de fin" class="rounded-full border border-gray-300 bg-white px-3 py-3 text-sm outline-none focus:border-[#0f1d57]">
        </div>
    </div>

    <div class="mt-4 overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="bg-[#04103A]">
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white rounded-tl-[10px]">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white">Utilisateur</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white">Action</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white">Description</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase text-white rounded-tr-[10px]">IP / Appareil</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($logs as $log)
                    <tr class="hover:bg-gray-50" wire:key="module-log-{{ $module }}-{{ $log->id }}">
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            <div class="text-sm font-semibold text-[#04103A]">{{ $log->actor_name }}</div>
                            <div class="text-xs text-gray-400">{{ $log->user_type }}{{ $log->user_id ? ' #'.$log->user_id : '' }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ in_array($log->status, ['denied', 'failed'], true) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">{{ $log->action_label }}</span>
                            <div class="mt-1 text-xs text-gray-400">{{ $log->module_label }}@if($log->category) / {{ $log->category_label }}@endif</div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            {{ $log->description }}
                            @if($log->subject_type)
                                <div class="mt-1 text-xs text-gray-400">Enregistrement : <strong>{{ $log->subject_label }}</strong></div>
                            @endif
                            @if(!empty($log->old_values) || !empty($log->new_values))
                                <details class="mt-1 text-xs">
                                    <summary class="cursor-pointer font-semibold text-[#0f1d57]">Avant / Après</summary>
                                    <pre class="mt-1 max-w-xl overflow-x-auto rounded-lg bg-gray-100 p-2">@json(['avant' => $log->old_values, 'après' => $log->new_values])</pre>
                                </details>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            <div>{{ $log->ip_address ?? '—' }}</div>
                            <div class="text-xs text-gray-400">{{ $log->device_label }}</div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-gray-500">Aucun log d'audit pour ce module.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-gray-600">
        <p>Affichage de {{ $logs->firstItem() ?? 0 }} à {{ $logs->lastItem() ?? 0 }} sur {{ $logs->total() }} logs</p>
        <div>{{ $logs->links('vendor.pagination.circle') }}</div>
    </div>
</div>
