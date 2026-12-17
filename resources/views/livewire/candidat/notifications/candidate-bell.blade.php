<div class="relative" x-data="{}" @click.outside="$wire.close()" wire:poll.60s>
    <button type="button" wire:click="toggle"
            class="relative flex h-10 w-10 items-center justify-center rounded-full bg-white text-[#04103A] shadow-sm transition hover:bg-gray-50"
            title="Notifications">
        <i class="ri-notification-3-line text-xl"></i>
        @if($unread > 0)
            <span class="absolute -right-1 -top-1 inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">
                {{ $unread > 9 ? '9+' : $unread }}
            </span>
        @endif
    </button>

    @if($open)
        <div class="absolute end-0 z-50 mt-3 w-[22rem] overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/70 px-4 py-3">
                <div>
                    <p class="text-sm font-bold text-[#04103A]">Notifications</p>
                    <p class="text-[11px] text-gray-500">{{ $unread }} non lue(s)</p>
                </div>
                @if($unread > 0)
                    <button type="button" wire:click="markAllRead"
                            class="rounded-full border border-gray-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-600 hover:border-gray-400 hover:text-gray-900">
                        Tout lire
                    </button>
                @endif
            </div>

            <div class="max-h-[22rem] divide-y divide-gray-100 overflow-y-auto">
                @forelse($notifications as $recipient)
                    @php
                        $notification = $recipient->notification;
                        $isUnread = $recipient->read_at === null;
                    @endphp
                    <button type="button" wire:key="cand-bell-{{ $recipient->id }}"
                            wire:click="openNotification({{ $recipient->id }})"
                            class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-gray-50">
                        <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $isUnread ? 'bg-rose-500' : 'bg-gray-200' }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span class="truncate text-sm font-semibold text-[#04103A]">{{ $recipient->displayTitle() }}</span>
                                @if($isUnread)
                                    <span class="shrink-0 rounded-full bg-rose-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-rose-600">Nouveau</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($recipient->displayMessage(), 90) }}</span>
                            <span class="mt-0.5 block text-[11px] text-gray-400">{{ $notification?->created_at?->diffForHumans() }}</span>
                        </span>
                    </button>
                @empty
                    <div class="px-4 py-10 text-center">
                        <i class="ri-notification-off-line mb-2 block text-3xl text-gray-200"></i>
                        <p class="text-sm font-semibold text-gray-500">Aucune notification.</p>
                    </div>
                @endforelse
            </div>

            <div class="border-t border-gray-100 bg-gray-50/70 px-4 py-2.5 text-center">
                <a href="{{ route('user.notifications') }}" wire:navigate class="text-xs font-semibold text-[#0f1d57] hover:underline">
                    Voir toutes mes notifications →
                </a>
            </div>
        </div>
    @endif
</div>
