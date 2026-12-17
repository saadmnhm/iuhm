<div class="relative" x-data="{}" @click.outside="$wire.close()" {{ $canView ? 'wire:poll.60s' : '' }}>
    @if($canView)
        <button type="button" wire:click="toggle"
                class="relative flex h-11 w-11 items-center justify-center rounded-full bg-white text-[#04103A] shadow-sm transition hover:bg-slate-50"
                title="Notifications">
            <i class="ri-notification-3-line text-xl"></i>
            @if($unread > 0)
                <span class="absolute right-1.5 top-1.5 flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-rose-500"></span>
                </span>
                <span class="absolute -right-1 -top-1 inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">
                    {{ $unread > 9 ? '9+' : $unread }}
                </span>
            @endif
        </button>

        @if($open)
            <div class="absolute right-0 z-50 mt-3 w-[24rem] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-3">
                    <div>
                        <p class="text-sm font-bold text-[#04103A]">Notifications</p>
                        <p class="text-[11px] text-slate-500">{{ $unread }} non lue(s) @if($canViewPlatform && $canViewNotes) · {{ $unreadPlatform }} plateforme · {{ $unreadNotes }} notes @endif</p>
                    </div>
                    @if($unread > 0)
                        <button type="button" wire:click="markAllRead"
                                class="rounded-full border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
                            Tout lire
                        </button>
                    @endif
                </div>

                @if($selected)
                    <div class="max-h-[24rem] overflow-y-auto px-4 py-4">
                        <button type="button" wire:click="back" class="mb-3 inline-flex items-center gap-1 text-xs font-semibold text-[#0f1d57] hover:underline">
                            <i class="ri-arrow-left-line"></i> Retour aux notifications
                        </button>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($selected->version)
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $selected->version }}</span>
                            @endif
                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-600">{{ $selected->category_label }}</span>
                        </div>
                        <h4 class="mt-2 text-base font-bold text-[#04103A]">{{ $selected->title }}</h4>
                        <p class="mt-1 text-[11px] text-slate-400">
                            {{ optional($selected->author)->name ?? 'Développeur' }}
                            · {{ $selected->published_at?->format('d/m/Y H:i') }}
                        </p>
                        <div class="mt-3 text-sm leading-6 text-slate-700">
                            {!! nl2br(e($selected->body)) !!}
                        </div>
                    </div>
                @else
                    <div class="max-h-[26rem] divide-y divide-slate-100 overflow-y-auto">
                        @if($canViewPlatform)
                            @forelse($platformNotifications as $recipient)
                                @php
                                    $notification = $recipient->notification;
                                    $isUnread = $recipient->read_at === null;
                                @endphp
                                <button type="button" wire:key="bell-platform-{{ $recipient->id }}"
                                        wire:click="openPlatformNotification({{ $recipient->id }})"
                                        class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50">
                                    <span class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg border {{ $notification?->levelClasses() ?? 'border-slate-200 bg-slate-50 text-slate-500' }}">
                                        <i class="{{ $notification?->icon ?? 'ri-notification-3-line' }} text-xs"></i>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-2">
                                            <span class="truncate text-sm font-semibold text-[#04103A]">{{ $notification?->title }}</span>
                                            @if($isUnread)
                                                <span class="shrink-0 rounded-full bg-rose-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-rose-600">Nouveau</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($notification?->message, 90) }}</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-400">{{ $notification?->created_at?->diffForHumans() }}</span>
                                    </span>
                                </button>
                            @empty
                                <div class="px-4 py-6 text-center">
                                    <p class="text-xs font-semibold text-slate-500">Aucune notification de plateforme.</p>
                                </div>
                            @endforelse
                        @endif

                        @if($canViewNotes)
                            <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">
                                Nouveautés de l'application
                            </div>
                            @forelse($notes as $note)
                                <button type="button" wire:key="bell-note-{{ $note->id }}" wire:click="openNote({{ $note->id }})"
                                        class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-slate-50">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $note->read_by_me ? 'bg-slate-200' : 'bg-rose-500' }}"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center gap-2">
                                            <span class="truncate text-sm font-semibold text-[#04103A]">{{ $note->title }}</span>
                                            @if(! $note->read_by_me)
                                                <span class="shrink-0 rounded-full bg-rose-50 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-rose-600">Nouveau</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ \Illuminate\Support\Str::limit(strip_tags($note->body), 90) }}</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-400">
                                            {{ $note->published_at?->diffForHumans() }}
                                            @if($note->version) · {{ $note->version }} @endif
                                        </span>
                                    </span>
                                </button>
                            @empty
                                <div class="px-4 py-8 text-center">
                                    <i class="ri-notification-off-line mb-2 block text-3xl text-slate-200"></i>
                                    <p class="text-sm font-semibold text-slate-500">Aucune notification.</p>
                                    <p class="mt-1 text-xs text-slate-400">Les nouveautés publiées apparaîtront ici.</p>
                                </div>
                            @endforelse
                        @endif
                    </div>
                @endif

                <div class="flex items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-4 py-2.5">
                    @if($canViewPlatform)
                        <a href="{{ route('admin.notifications.index') }}" wire:navigate
                           class="text-xs font-semibold text-[#0f1d57] hover:underline">
                            Voir toutes les notifications →
                        </a>
                    @else
                        <span></span>
                    @endif
                    @if($canViewNotes)
                        <a href="{{ route('admin.developer-notes.index') }}" wire:navigate
                           class="text-[11px] font-semibold text-slate-500 hover:underline">
                            Notes développeur
                        </a>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
