<div class="min-h-screen bg-gray-50">
    <div class="mx-auto max-w-4xl p-4 sm:p-6 lg:p-8">
        <div class="flex flex-col gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-lg font-bold text-[#04103A]">Mes notifications</h1>
                <p class="mt-1 text-sm text-gray-500">{{ $unreadCount }} non lue(s).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="statusFilter" class="rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 focus:border-[#648454] focus:outline-none">
                    <option value="all">Toutes</option>
                    <option value="unread">Non lues</option>
                    <option value="read">Lues</option>
                </select>
                @if($unreadCount > 0)
                    <button type="button" wire:click="markAllAsRead"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#648454] px-3 py-2 text-xs font-semibold text-white hover:bg-[#567246]">
                        <i class="ri-check-double-line"></i> Tout marquer comme lu
                    </button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="mt-5 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="divide-y divide-gray-100">
                @forelse($recipients as $recipient)
                    @php
                        $notification = $recipient->notification;
                        $isUnread = $recipient->read_at === null;
                    @endphp
                    <div wire:key="candidat-notif-{{ $recipient->id }}" class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:gap-4 {{ $isUnread ? 'bg-sky-50/40' : '' }}">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border {{ $notification?->levelClasses() ?? 'border-gray-200 bg-gray-50 text-gray-500' }}">
                            <i class="{{ $notification?->icon ?? 'ri-notification-3-line' }} text-lg"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full border border-gray-200 bg-gray-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-gray-500">{{ $notification?->eventLabel() }}</span>
                                @if($isUnread)
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-rose-600">Non lue</span>
                                @endif
                            </div>
                            <h3 class="mt-1 text-sm font-bold text-[#04103A]">{{ $recipient->displayTitle() }}</h3>
                            <p class="mt-1 text-sm leading-6 text-gray-600">{{ $recipient->displayMessage() }}</p>
                            <p class="mt-1 text-[11px] text-gray-400">{{ $notification?->created_at?->format('d/m/Y à H:i') }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            @if($recipient->displayUrl())
                                <a href="{{ $recipient->displayUrl() }}" wire:click.prevent="openNotification({{ $recipient->id }})"
                                   class="inline-flex items-center gap-1 rounded-lg bg-[#04103A] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0f1d57]">
                                    <i class="ri-external-link-line"></i> Ouvrir
                                </a>
                            @endif
                            @if($isUnread)
                                <button type="button" wire:click="markAsRead({{ $recipient->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    <i class="ri-check-line"></i> Marquer lue
                                </button>
                            @else
                                <button type="button" wire:click="markAsUnread({{ $recipient->id }})"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                                    <i class="ri-mail-unread-line"></i> Non lue
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-16 text-center">
                        <i class="ri-notification-off-line mb-2 block text-4xl text-gray-200"></i>
                        <p class="text-sm font-semibold text-gray-500">Aucune notification.</p>
                    </div>
                @endforelse
            </div>
            @if($recipients->hasPages())
                <div class="border-t border-gray-100 px-5 py-3">
                    {{ $recipients->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
