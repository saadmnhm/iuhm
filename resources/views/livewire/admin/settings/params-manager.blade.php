<div class="px-4 pb-28 pt-6 sm:px-6">
    <div class="mx-auto max-w-5xl">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-emerald-700">Console</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">Paramètres système</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Valeurs de configuration centralisées par module, stockées dans <code>config/params/*.php</code> (jamais en base, jamais de code arbitraire).
                    Chaque modification est validée, sauvegardée puis appliquée immédiatement (cache invalidé). Les paramètres « Association » (en-têtes d'impression) restent sur leur page dédiée.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.params.export') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i class="ri-download-line"></i> Exporter (JSON)
                </a>
            </div>
        </div>

        @if($successMsg)
            <div class="mt-5 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                <i class="ri-check-line text-lg text-emerald-600"></i><span>{{ $successMsg }}</span>
                <button wire:click="$set('successMsg', null)" class="ml-auto text-emerald-500 hover:text-emerald-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif
        @if($errorMsg)
            <div class="mt-5 flex items-center gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-sm">
                <i class="ri-error-warning-line text-lg text-rose-500"></i><span>{{ $errorMsg }}</span>
                <button wire:click="$set('errorMsg', null)" class="ml-auto text-rose-500 hover:text-rose-700"><i class="ri-close-line text-lg"></i></button>
            </div>
        @endif

        {{-- Recherche / import --}}
        <div class="mt-6 grid gap-3 rounded-[22px] border border-slate-200 bg-white p-5 shadow-[0_18px_40px_rgba(15,23,42,0.06)] md:grid-cols-3">
            <div class="relative">
                <i class="ri-search-line pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Rechercher un paramètre…" class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-11 pr-4 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
            </div>
            <select wire:model.live="moduleFilter" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                <option value="all">Tous les modules</option>
                @foreach($modules as $fileKey => $moduleLabel)<option value="{{ $fileKey }}">{{ $moduleLabel }}</option>@endforeach
            </select>
            @if($canImport)
                <div class="flex items-center gap-2">
                    <input type="file" wire:model="importFile" accept=".json" class="w-full text-sm text-slate-500 file:mr-3 file:rounded-full file:border-0 file:bg-[#0f1d57]/5 file:px-3 file:py-2 file:text-xs file:font-bold file:text-[#0f1d57] hover:file:bg-[#0f1d57]/10">
                    <button type="button" wire:click="importParams" wire:loading.attr="disabled" class="shrink-0 rounded-full bg-slate-900 px-4 py-2 text-xs font-bold text-white transition hover:bg-slate-700 disabled:opacity-50" wire:target="importParams,importFile">Importer</button>
                </div>
                @error('importFile') <p class="text-xs font-medium text-rose-600 md:col-span-3">{{ $message }}</p> @enderror
            @endif
        </div>

        {{-- Modules → Catégories → Paramètres --}}
        @forelse($grouped as $moduleLabel => $categoriesByLabel)
            <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }" class="mt-5 overflow-hidden rounded-[22px] border border-slate-200 bg-white shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <button type="button" @click="open = !open" class="flex w-full items-center gap-3 bg-[#0f1d57] px-5 py-4 text-left text-white transition hover:bg-[#14256f]">
                    <i class="ri-arrow-right-s-line text-xl transition-transform duration-300" :class="open && 'rotate-90'"></i>
                    <span class="text-base font-extrabold">{{ $moduleLabel }}</span>
                    <span class="ml-auto rounded-full bg-white/10 px-3 py-1 text-[11px] font-bold">{{ $categoriesByLabel->flatten(1)->count() }} paramètre(s)</span>
                </button>
                <div x-show="open" x-collapse class="space-y-6 px-5 py-5">
                    @foreach($categoriesByLabel as $categoryLabel => $params)
                        @php $firstParam = $params->first(); @endphp
                        <div>
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <h4 class="text-[11px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">{{ $categoryLabel }}</h4>
                                @if($canEdit)
                                    <button type="button" wire:click="restoreCategory('{{ $firstParam['file'] }}', '{{ $firstParam['category'] }}')" wire:confirm="Restaurer toutes les valeurs par défaut de cette catégorie ?" class="text-[11px] font-bold text-slate-400 transition hover:text-rose-600"><i class="ri-restart-line mr-1"></i>Tout restaurer</button>
                                @endif
                            </div>
                            <div class="space-y-3">
                                @foreach($params as $entry)
                                    <div wire:key="param-{{ $entry['idx'] }}" class="rounded-2xl border {{ $entry['modified'] ? 'border-amber-300 bg-amber-50/60' : 'border-slate-200 bg-slate-50/60' }} px-4 py-4 transition">
                                        <div class="flex flex-wrap items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold text-slate-900">
                                                    {{ $entry['label'] }}
                                                    @if($entry['modified'])<span class="ml-1 inline-block h-2 w-2 rounded-full bg-amber-500" title="Modifié"></span>@endif
                                                </p>
                                                <p class="mt-0.5 text-xs leading-5 text-slate-500">{{ $entry['description'] }}</p>
                                                <p class="mt-1 flex flex-wrap items-center gap-2 text-[11px] text-slate-400">
                                                    <code class="rounded bg-white px-1.5 py-0.5 ring-1 ring-slate-200">{{ $entry['key'] }}</code>
                                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 font-bold text-slate-500">{{ $entry['type'] }}</span>
                                                    <span>Défaut : <strong class="text-slate-500">{{ is_bool($entry['default']) ? ($entry['default'] ? 'oui' : 'non') : (is_array($entry['default']) ? json_encode($entry['default'], JSON_UNESCAPED_UNICODE) : $entry['default']) }}</strong></span>
                                                </p>
                                            </div>
                                            @if($canEdit && $entry['current'] != $entry['default'])
                                                <button type="button" wire:click="restoreDefault({{ $entry['idx'] }})" wire:confirm="Restaurer la valeur par défaut de ce paramètre ?" class="shrink-0 rounded-full bg-white px-3 py-1.5 text-[11px] font-bold text-rose-600 ring-1 ring-rose-200 transition hover:bg-rose-50"><i class="ri-restart-line mr-1"></i>Défaut</button>
                                            @endif
                                        </div>

                                        <div class="mt-3 max-w-xl">
                                            @if($entry['type'] === 'boolean')
                                                {{-- Activation radio buttons Oui / Non --}}
                                                <div class="flex flex-wrap items-center gap-2" role="radiogroup" aria-label="{{ $entry['label'] }}">
                                                    <label class="cursor-pointer">
                                                        <input type="radio" wire:model.live="entries.{{ $entry['idx'] }}.value" value="1" class="peer sr-only" @disabled(!$canEdit)>
                                                        <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-500 transition-all duration-200 hover:border-emerald-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:shadow-[0_6px_16px_rgba(5,150,105,0.35)]">
                                                            <i class="ri-checkbox-circle-line text-base"></i> Oui — Activer
                                                        </span>
                                                    </label>
                                                    <label class="cursor-pointer">
                                                        <input type="radio" wire:model.live="entries.{{ $entry['idx'] }}.value" value="0" class="peer sr-only" @disabled(!$canEdit)>
                                                        <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-500 transition-all duration-200 hover:border-rose-300 peer-checked:border-rose-500 peer-checked:bg-rose-500 peer-checked:text-white peer-checked:shadow-[0_6px_16px_rgba(244,63,94,0.35)]">
                                                            <i class="ri-indeterminate-circle-line text-base"></i> Non — Désactiver
                                                        </span>
                                                    </label>
                                                    <span class="text-xs font-semibold {{ (string) $entry['value'] === '1' ? 'text-emerald-600' : 'text-rose-500' }}">
                                                        {{ (string) $entry['value'] === '1' ? 'Paramètre activé' : 'Paramètre désactivé' }}
                                                    </span>
                                                </div>
                                            @elseif($entry['type'] === 'select')
                                                <select wire:model="entries.{{ $entry['idx'] }}.value" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                                    @foreach($entry['options'] as $optionValue => $optionLabel)<option value="{{ $optionValue }}">{{ $optionLabel }}</option>@endforeach
                                                </select>
                                            @elseif($entry['type'] === 'integer' || $entry['type'] === 'decimal')
                                                <input type="number" wire:model="entries.{{ $entry['idx'] }}.value" step="{{ $entry['type'] === 'decimal' ? '0.01' : '1' }}" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                            @elseif($entry['type'] === 'date')
                                                <input type="date" wire:model="entries.{{ $entry['idx'] }}.value" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                            @elseif($entry['type'] === 'time')
                                                <input type="time" wire:model="entries.{{ $entry['idx'] }}.value" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                            @elseif($entry['type'] === 'array' || $entry['type'] === 'json')
                                                <textarea wire:model="entries.{{ $entry['idx'] }}.value" rows="3" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 font-mono text-xs outline-none focus:border-[#0f1d57]" placeholder='["valeur1", "valeur2"]'></textarea>
                                                <p class="mt-1 text-[11px] text-slate-400">Format JSON (liste ou objet).</p>
                                            @else
                                                <input type="text" wire:model="entries.{{ $entry['idx'] }}.value" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0f1d57]">
                                            @endif
                                            @error("entries.{$entry['idx']}.value") <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="mt-6 rounded-[22px] border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-sm text-slate-500">Aucun paramètre ne correspond à la recherche.</div>
        @endforelse

        <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
            <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Modifications récentes des paramètres</h3>
            <div class="mt-3">
                <livewire:admin.audit.module-audit-history module="system_params" :limit="8" />
            </div>
        </section>
    </div>

    @if($canEdit)
        <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                <p class="text-xs text-slate-500"><strong class="text-[#0f1d57]">{{ $modifiedCount }}</strong> modification(s) en attente · sauvegarde automatique du fichier avant écriture</p>
                <div class="flex gap-2">
                    <button type="button" wire:click="resetValues" class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</button>
                    <button type="button" wire:click="save" wire:loading.attr="disabled" class="rounded-full bg-[#0f1d57] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14256f] disabled:opacity-50">
                        <span wire:loading.remove wire:target="save"><i class="ri-save-line mr-1"></i> Enregistrer</span>
                        <span wire:loading wire:target="save"><i class="ri-loader-4-line animate-spin mr-1"></i> Enregistrement…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
