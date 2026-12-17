<div class="space-y-6">
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-[#04103A]">Centre de notifications</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $unreadCount }} non lue(s) sur {{ $totalCount }} notification(s).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.notifications.settings') }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                <i class="ri-notification-badge-line"></i> Paramètres
            </a>
            <a href="{{ route('admin.notifications.emails') }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                <i class="ri-mail-settings-line"></i> E-mails
            </a>
            <a href="{{ route('admin.notifications.history') }}" wire:navigate
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                <i class="ri-file-list-3-line"></i> Historique
            </a>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllAsRead"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#648454] px-3 py-2 text-xs font-semibold text-white hover:bg-[#567246]">
                    <i class="ri-check-double-line"></i> Tout marquer comme lu
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Recherche</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Titre, message, événement…"
                       class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Événement</label>
                <select wire:model.live="eventFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                    <option value="all">Tous les événements</option>
                    @foreach($events as $key => $event)
                        <option value="{{ $key }}">{{ $event['label'] ?? $key }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">Statut</label>
                <select wire:model.live="statusFilter" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm focus:border-[#648454] focus:outline-none">
                    <option value="all">Toutes</option>
                    <option value="unread">Non lues</option>
                    <option value="read">Lues</option>
                </select>
            </div>
        </div>
        @if($search !== '' || $eventFilter !== 'all' || $statusFilter !== 'all')
            <button type="button" wire:click="resetFilters" class="mt-3 text-xs font-semibold text-[#0f1d57] hover:underline">
                Réinitialiser les filtres
            </button>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="divide-y divide-slate-100">
            @forelse($recipients as $recipient)
                @php
                    $notification = $recipient->notification;
                    $isUnread = $recipient->read_at === null;
                    $eventLabel = $notification?->eventLabel();
                @endphp
                <div wire:key="notif-row-{{ $recipient->id }}" class="flex flex-col gap-3 px-5 py-4 transition {{ $isUnread ? 'bg-sky-50/40' : 'bg-white' }} sm:flex-row sm:items-start sm:gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $notification?->levelClasses() ?? 'border-slate-200 bg-slate-50 text-slate-500' }}">
                        <i class="{{ $notification?->icon ?? 'ri-notification-3-line' }} text-lg"></i>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-500">{{ $eventLabel }}</span>
                            @if($isUnread)
                                <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-rose-600">Non lue</span>
                            @endif
                        </div>
                        <h3 class="mt-1 text-sm font-bold text-[#04103A]">{{ $notification?->title }}</h3>
                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $notification?->message }}</p>
                        <p class="mt-1 text-[11px] text-slate-400">{{ $notification?->created_at?->format('d/m/Y à H:i') }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if($notification?->url)
                            <a href="{{ $notification->url }}"
                               wire:click.prevent="openNotification({{ $recipient->id }})"
                               class="inline-flex items-center gap-1 rounded-lg bg-[#04103A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0f1d57]">
                                <i class="ri-external-link-line"></i> Ouvrir le dossier
                            </a>
                        @endif
                        @if($canEdit)
                            @if($isUnread)
                                <button type="button" wire:click="markAsRead({{ $recipient->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                    <i class="ri-check-line"></i> Marquer lue
                                </button>
                            @else
                                <button type="button" wire:click="markAsUnread({{ $recipient->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                                    <i class="ri-mail-unread-line"></i> Marquer non lue
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-16 text-center">
                    <i class="ri-notification-off-line mb-2 block text-4xl text-slate-200"></i>
                    <p class="text-sm font-semibold text-slate-500">Aucune notification.</p>
                    <p class="mt-1 text-xs text-slate-400">Les événements importants de la plateforme apparaîtront ici.</p>
                </div>
            @endforelse
        </div>
        @if($recipients->hasPages())
            <div class="border-t border-slate-100 px-5 py-3">
                {{ $recipients->links() }}
            </div>
        @endif
    </div>
</div>
