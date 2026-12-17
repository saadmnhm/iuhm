<div class="space-y-6">
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-[#04103A]">Gestion des e-mails de notification</h2>
            <p class="mt-1 max-w-3xl text-sm text-slate-500">
                Les adresses enregistrées et activées reçoivent automatiquement les notifications par e-mail.
                Les notifications de soumission de formulaire sont envoyées à <strong>toutes les adresses actives</strong>.
                Vous pouvez aussi limiter une adresse à certains types d'événements.
            </p>
        </div>
        @if($canAdd)
            <button type="button" wire:click="startCreate"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-[#648454] px-4 py-2 text-xs font-semibold text-white hover:bg-[#567246]">
                <i class="ri-add-line"></i> Ajouter une adresse
            </button>
        @endif
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if($showForm)
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="mb-4 text-sm font-bold text-[#04103A]">
                {{ $editingId ? 'Modifier l\'adresse e-mail' : 'Ajouter une adresse e-mail' }}
            </h3>
            <form wire:submit.prevent="save" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Adresse e-mail *</label>
                        <input type="email" wire:model="email" placeholder="equipe@espace-zettat.ma"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Libellé (optionnel)</label>
                        <input type="text" wire:model="label" placeholder="Équipe pédagogique"
                               class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                        @error('label') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-end">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                            Adresse active
                        </label>
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-semibold uppercase tracking-wide text-slate-500">Événements concernés</label>
                    <label class="mb-3 inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                        <input type="checkbox" wire:model.live="allEvents" class="h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                        Tous les événements
                    </label>
                    @if(! $allEvents)
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($events as $eventKey => $event)
                                <label class="flex items-start gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-700 hover:bg-slate-50">
                                    <input type="checkbox" wire:model="events" value="{{ $eventKey }}"
                                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                                    <span>
                                        <span class="block font-semibold">{{ $event['label'] ?? $eventKey }}</span>
                                        <span class="block text-[10px] font-mono text-slate-400">{{ $eventKey }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('events') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#648454] px-4 py-2 text-xs font-semibold text-white hover:bg-[#567246] disabled:opacity-60">
                        <i class="ri-save-3-line"></i> {{ $editingId ? 'Enregistrer' : 'Ajouter' }}
                    </button>
                    <button type="button" wire:click="cancel"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Adresse e-mail</th>
                    <th class="px-4 py-3">Événements</th>
                    <th class="px-4 py-3 text-center">Statut</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($emails as $item)
                    <tr wire:key="mail-{{ $item->id }}">
                        <td class="px-5 py-4">
                            <p class="font-semibold text-[#04103A]">{{ $item->email }}</p>
                            @if($item->label)
                                <p class="text-xs text-slate-500">{{ $item->label }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            @if($item->events === null || $item->events === [])
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">Tous les événements</span>
                            @else
                                <div class="flex flex-wrap gap-1">
                                    @foreach($item->events as $eventKey)
                                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold text-indigo-600">
                                            {{ $events[$eventKey]['label'] ?? $eventKey }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-4 text-center">
                            <button type="button" wire:click="toggleActive({{ $item->id }})" @disabled(! $canEdit)
                                    class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }} disabled:opacity-60">
                                <span class="h-1.5 w-1.5 rounded-full {{ $item->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                {{ $item->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @if($canEdit)
                                    <button type="button" wire:click="edit({{ $item->id }})"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                        <i class="ri-edit-line"></i> Modifier
                                    </button>
                                @endif
                                @if($canDelete)
                                    <button type="button" wire:click="delete({{ $item->id }})"
                                            wire:confirm="Supprimer l'adresse {{ $item->email }} ?"
                                            class="inline-flex items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                        <i class="ri-delete-bin-line"></i> Supprimer
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-16 text-center">
                            <i class="ri-mail-add-line mb-2 block text-4xl text-slate-200"></i>
                            <p class="text-sm font-semibold text-slate-500">Aucune adresse e-mail configurée.</p>
                            <p class="mt-1 text-xs text-slate-400">Ajoutez les adresses qui doivent recevoir les notifications administratives.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
