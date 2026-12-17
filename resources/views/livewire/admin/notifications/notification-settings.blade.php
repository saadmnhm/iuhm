<div class="space-y-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-[#04103A]">Paramètres des notifications</h2>
                <p class="mt-1 max-w-3xl text-sm text-slate-500">
                    Choisissez, pour chaque type d'événement, les canaux que vous souhaitez recevoir personnellement.
                    Les canaux sont indépendants : désactiver l'e-mail ne désactive pas la notification dans l'application.
                    Vos préférences sont enregistrées en base de données et conservées après déconnexion.
                </p>
            </div>
            @if($canEdit)
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button type="button" wire:click="resetDefaults"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        <i class="ri-refresh-line"></i> Valeurs par défaut
                    </button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#648454] px-4 py-2 text-xs font-semibold text-white hover:bg-[#567246] disabled:opacity-60">
                        <i class="ri-save-3-line"></i> Enregistrer
                    </button>
                </div>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Événement</th>
                    <th class="px-4 py-3 text-center">Application</th>
                    <th class="px-4 py-3 text-center">E-mail</th>
                    <th class="px-4 py-3 text-center">WhatsApp</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($events as $eventKey => $event)
                    @php($encodedKey = \App\Livewire\Admin\Notifications\NotificationSettings::encodeKey($eventKey))
                    <tr wire:key="pref-{{ $eventKey }}">
                        <td class="px-5 py-4">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                                    <i class="{{ $event['icon'] ?? 'ri-notification-3-line' }}"></i>
                                </span>
                                <div>
                                    <p class="font-semibold text-[#04103A]">{{ $event['label'] ?? $eventKey }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $event['description'] ?? '' }}</p>
                                    <p class="mt-1 text-[10px] font-mono text-slate-400">{{ $eventKey }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 text-center">
                            <input type="checkbox" wire:model="preferences.{{ $encodedKey }}.in_app" @disabled(! $canEdit)
                                   class="h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                        </td>
                        <td class="px-4 py-4 text-center">
                            <input type="checkbox" wire:model="preferences.{{ $encodedKey }}.mail" @disabled(! $canEdit)
                                   class="h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                        </td>
                        <td class="px-4 py-4 text-center">
                            <input type="checkbox" wire:model="preferences.{{ $encodedKey }}.whatsapp" @disabled(! $canEdit)
                                   class="h-4 w-4 rounded border-slate-300 text-[#648454] focus:ring-[#648454]">
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4 text-xs leading-6 text-sky-900">
        <i class="ri-information-line mr-1"></i>
        Les adresses e-mail configurées dans <a href="{{ route('admin.notifications.emails') }}" wire:navigate class="font-semibold underline">Gestion des e-mails de notification</a>
        reçoivent les alertes de leur propre périmètre. Pour les nouveaux formulaires soumis, toutes les adresses actives sont notifiées automatiquement.
    </div>
</div>
