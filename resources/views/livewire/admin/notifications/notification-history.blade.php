<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Envois enregistrés</p>
            <p class="mt-1 text-2xl font-bold text-[#04103A]">{{ $stats['total'] }}</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-emerald-700">Envoyés</p>
            <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $stats['sent'] }}</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-rose-700">Échecs</p>
            <p class="mt-1 text-2xl font-bold text-rose-800">{{ $stats['failed'] }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Recherche</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Destinataire, titre, message…"
                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Événement</label>
                <select wire:model.live="eventFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                    <option value="all">Tous</option>
                    @foreach($events as $key => $event)
                        <option value="{{ $key }}">{{ $event['label'] ?? $key }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Canal</label>
                <select wire:model.live="channelFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                    <option value="all">Tous</option>
                    <option value="in_app">Application</option>
                    <option value="mail">E-mail</option>
                    <option value="whatsapp">WhatsApp</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Statut</label>
                <select wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                    <option value="all">Tous</option>
                    <option value="sent">Envoyé</option>
                    <option value="failed">Échec</option>
                    <option value="skipped">Ignoré</option>
                </select>
            </div>
        </div>
        @if($search !== '' || $eventFilter !== 'all' || $channelFilter !== 'all' || $statusFilter !== 'all')
            <button type="button" wire:click="resetFilters" class="mt-3 text-xs font-semibold text-[#0f1d57] hover:underline">
                Réinitialiser les filtres
            </button>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Date et heure</th>
                        <th class="px-4 py-3">Événement / notification</th>
                        <th class="px-4 py-3">Canal</th>
                        <th class="px-4 py-3">Destinataire</th>
                        <th class="px-4 py-3">Statut</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deliveries as $delivery)
                        @php $notification = $delivery->notification; @endphp
                        <tr wire:key="delivery-{{ $delivery->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">
                                {{ $delivery->created_at?->format('d/m/Y') }}<br>
                                <span class="text-slate-400">{{ $delivery->created_at?->format('H:i:s') }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-500">
                                    {{ $notification?->eventLabel() }}
                                </span>
                                <p class="mt-1 font-semibold text-[#04103A]">{{ $notification?->title }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs font-semibold text-slate-600">{{ $delivery->channelLabel() }}</td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $delivery->recipient }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold
                                    @if($delivery->status === 'sent') bg-emerald-50 text-emerald-700
                                    @elseif($delivery->status === 'failed') bg-rose-50 text-rose-700
                                    @else bg-slate-100 text-slate-600 @endif">
                                    {{ $delivery->statusLabel() }}
                                </span>
                                @if($delivery->error)
                                    <p class="mt-1 max-w-xs break-words text-[11px] text-rose-600">{{ \Illuminate\Support\Str::limit($delivery->error, 160) }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center">
                                <i class="ri-file-list-3-line mb-2 block text-4xl text-slate-200"></i>
                                <p class="text-sm font-semibold text-slate-500">Aucun envoi enregistré.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($deliveries->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $deliveries->links() }}
            </div>
        @endif
    </div>
</div>
