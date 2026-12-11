<div class="px-4 pb-28 pt-6 sm:px-6">
    <div class="w-full">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-3xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-emerald-700">Console développeur</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Notes développeur</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Publiez les nouveautés déployées dans l'application. Chaque note publiée apparaît immédiatement
                    dans la cloche de notifications des administrateurs, avec un point rouge tant qu'elle n'a pas été lue.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($canAdd)
                    <button type="button" wire:click="openCreate"
                            class="inline-flex items-center gap-2 rounded-full bg-[#0f1d57] px-5 py-3 text-sm font-semibold text-white shadow-[0_12px_30px_rgba(15,23,42,0.22)] transition hover:bg-[#14256f]">
                        <i class="ri-add-line"></i> Nouvelle note
                    </button>
                @else
                    <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-500">
                        <i class="ri-eye-line"></i> Lecture seule
                    </span>
                @endif
            </div>
        </div>

        @if($successMsg)
            <div class="mt-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                <i class="ri-checkbox-circle-line text-lg text-emerald-500"></i>
                <span>{{ $successMsg }}</span>
                <button wire:click="$set('successMsg', null)" class="ml-auto text-emerald-500 hover:text-emerald-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif
        @if($errorMsg)
            <div class="mt-6 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                <i class="ri-error-warning-line text-lg text-rose-500"></i>
                <span>{{ $errorMsg }}</span>
                <button wire:click="$set('errorMsg', null)" class="ml-auto text-rose-500 hover:text-rose-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap items-center gap-6 border-b border-slate-200">
            <button type="button" wire:click="setTab('notes')"
                    class="relative pb-4 text-sm font-semibold {{ $tab === 'notes' ? 'text-slate-900' : 'text-slate-400' }} after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full {{ $tab === 'notes' ? 'after:bg-emerald-500' : 'after:bg-transparent' }}">
                Notes publiées
            </button>
            <button type="button" wire:click="setTab('audit')"
                    class="relative pb-4 text-sm font-medium {{ $tab === 'audit' ? 'text-slate-900' : 'text-slate-400' }} after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:rounded-full {{ $tab === 'audit' ? 'after:bg-emerald-500' : 'after:bg-transparent' }}">
                Logs d'audit
            </button>
            <a href="{{ route('admin.audit.index', ['module' => 'developer_notes']) }}" wire:navigate
               class="pb-4 text-sm font-medium text-slate-400 transition hover:text-slate-900">Journal centralisé →</a>
        </div>

        @if($tab === 'notes')
            <div class="mt-4 overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 lg:flex-row lg:items-center">
                    <div class="relative flex-1">
                        <i class="ri-search-line pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Rechercher une note (titre, version, contenu)…"
                               class="w-full rounded-full border border-slate-300 bg-white py-3 pl-11 pr-4 text-sm outline-none focus:border-[#0f1d57]">
                    </div>
                    <select wire:model.live="statusFilter" class="rounded-full border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                        <option value="all">Toutes les notes</option>
                        <option value="unread">Non lues</option>
                        <option value="published">Publiées</option>
                        <option value="draft">Brouillons</option>
                    </select>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 text-xs font-bold {{ $unreadCount > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-700' }}">
                            <span class="h-2 w-2 rounded-full {{ $unreadCount > 0 ? 'bg-rose-500' : 'bg-emerald-500' }}"></span>
                            {{ $unreadCount }} non lue(s)
                        </span>
                        @if($unreadCount > 0)
                            <button type="button" wire:click="markAllRead"
                                    class="rounded-full border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
                                Tout marquer lu
                            </button>
                        @endif
                    </div>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($notes as $note)
                        <div wire:key="dev-note-{{ $note->id }}" class="flex flex-col gap-4 p-5 transition hover:bg-slate-50/70 sm:flex-row sm:items-start">
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($note->isPublished() && (int) $note->read_by_me === 0)
                                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-rose-500" title="Nouvelle note non lue"></span>
                                    @endif
                                    <button type="button" wire:click="openNote({{ $note->id }})"
                                            class="text-left text-base font-bold text-[#04103A] transition hover:text-emerald-700">
                                        {{ $note->title }}
                                    </button>
                                    @if($note->version)
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">{{ $note->version }}</span>
                                    @endif
                                    <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-bold text-indigo-600">{{ $note->category_label }}</span>
                                    @if($note->isScheduled())
                                        <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">Programmée</span>
                                    @elseif($note->isPublished())
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">Publiée</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-500">Brouillon</span>
                                    @endif
                                </div>

                                <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ $note->excerpt }}</p>

                                <p class="mt-2 text-xs text-slate-400">
                                    <i class="ri-user-3-line mr-1"></i>{{ optional($note->author)->name ?? 'Développeur' }}
                                    · créée le {{ $note->created_at?->format('d/m/Y H:i') }}
                                    @if($note->published_at)
                                        · publiée le {{ $note->published_at->format('d/m/Y H:i') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <button type="button" wire:click="openNote({{ $note->id }})"
                                        class="rounded-full border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
                                    <i class="ri-eye-line mr-1"></i> Voir
                                </button>
                                @if($canEdit)
                                    <button type="button" wire:click="edit({{ $note->id }})"
                                            class="rounded-full border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
                                        <i class="ri-pencil-line mr-1"></i> Modifier
                                    </button>
                                @endif
                                @if($canPublish)
                                    @if($note->published_at === null)
                                        <button type="button" wire:click="publishNote({{ $note->id }})"
                                                class="rounded-full bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                            <i class="ri-send-plane-line mr-1"></i> Publier
                                        </button>
                                    @else
                                        <button type="button" wire:click="unpublishNote({{ $note->id }})"
                                                class="rounded-full border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700 transition hover:bg-amber-100">
                                            <i class="ri-eye-off-line mr-1"></i> Dépublier
                                        </button>
                                    @endif
                                @endif
                                @if($canDelete)
                                    <button type="button" wire:click="deleteNote({{ $note->id }})"
                                            wire:confirm="Supprimer définitivement cette note ?"
                                            class="rounded-full border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-100">
                                        <i class="ri-delete-bin-line mr-1"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-12 text-center">
                            <i class="ri-sticky-note-line mb-3 block text-5xl text-slate-200"></i>
                            <p class="text-sm font-semibold text-slate-600">Aucune note pour le moment.</p>
                            <p class="mt-1 text-xs text-slate-400">Les nouveautés publiées apparaîtront ici et dans les notifications.</p>
                        </div>
                    @endforelse
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 text-sm text-slate-500">
                    <p>Affichage de {{ $notes->firstItem() ?? 0 }} à {{ $notes->lastItem() ?? 0 }} sur {{ $notes->total() }} notes</p>
                    <div>{{ $notes->links('vendor.pagination.circle') }}</div>
                </div>
            </div>
        @else
            <div class="mt-4 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <livewire:admin.audit.module-audit-logs module="developer_notes" />
            </div>
        @endif
    </div>

    @if($showForm)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center">
            <div class="my-auto w-full max-w-2xl max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[22px] bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-bold text-[#04103A]">{{ $editingId ? 'Modifier la note' : 'Nouvelle note développeur' }}</h3>
                        <p class="text-xs text-slate-500">Les notes publiées sont visibles dans les notifications des administrateurs.</p>
                    </div>
                    <button type="button" wire:click="closeForm" class="text-slate-400 hover:text-slate-700"><i class="ri-close-line text-2xl"></i></button>
                </div>

                <form wire:submit="save" class="space-y-4 px-6 py-5">
                    <div>
                        <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Titre</label>
                        <input type="text" wire:model="title" placeholder="Ex : Nouvelle page de suivi des candidatures"
                               class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                        @error('title') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Version (optionnel)</label>
                            <input type="text" wire:model="version" placeholder="Ex : v1.4.0"
                                   class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                            @error('version') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Type</label>
                            <select wire:model="category" class="mt-1 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                @foreach($categories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-bold uppercase tracking-wide text-slate-500">Contenu</label>
                        <textarea wire:model="body" rows="8" placeholder="Décrivez la nouveauté, son intérêt et comment y accéder…"
                                  class="mt-1 w-full rounded-xl border border-slate-300 px-4 py-3 text-sm leading-6 outline-none focus:border-[#0f1d57]"></textarea>
                        @error('body') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    @if(! $formPublished)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                            <input type="checkbox" wire:model="publishNow" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600">
                            <span>
                                <span class="block text-sm font-semibold text-slate-700">Publier immédiatement</span>
                                <span class="block text-xs text-slate-500">La note apparaîtra dans la cloche de notifications des administrateurs avec un point rouge.</span>
                            </span>
                        </label>
                    @else
                        <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-700">
                            Cette note est publiée. Les modifications sont enregistrées sans changer son état de publication.
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" wire:click="closeForm"
                                class="rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-400">
                            Annuler
                        </button>
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-full bg-[#0f1d57] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14256f]">
                            <i class="ri-save-3-line"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($viewingNote)
        <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/50 p-4 sm:items-center">
            <div class="my-auto w-full max-w-2xl max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-[22px] bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if($viewingNote->version)
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-600">{{ $viewingNote->version }}</span>
                            @endif
                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-bold text-indigo-600">{{ $viewingNote->category_label }}</span>
                        </div>
                        <h3 class="mt-2 text-xl font-bold text-[#04103A]">{{ $viewingNote->title }}</h3>
                        <p class="mt-1 text-xs text-slate-400">
                            <i class="ri-user-3-line mr-1"></i>{{ optional($viewingNote->author)->name ?? 'Développeur' }}
                            · {{ $viewingNote->published_at ? 'publiée le '.$viewingNote->published_at->format('d/m/Y H:i') : 'brouillon' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeNote" class="text-slate-400 hover:text-slate-700"><i class="ri-close-line text-2xl"></i></button>
                </div>
                <div class="px-6 py-5 text-sm leading-7 text-slate-700">
                    {!! nl2br(e($viewingNote->body)) !!}
                </div>
                <div class="flex items-center justify-end border-t border-slate-100 px-6 py-4">
                    <button type="button" wire:click="closeNote"
                            class="rounded-full bg-[#0f1d57] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14256f]">
                        Fermer
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
