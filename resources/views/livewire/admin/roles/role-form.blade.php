<div class="px-4 pb-28 pt-6 sm:px-6">
    <div class="mx-auto max-w-6xl">
        <a href="{{ route('admin.roles.index') }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-[#0f1d57] hover:underline">
            <i class="ri-arrow-left-line"></i> Retour aux rôles
        </a>

        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-[11px] font-extrabold uppercase tracking-[0.28em] text-emerald-700">Gestion des rôles</p>
                <h2 class="mt-2 text-3xl font-black tracking-tight text-slate-900">{{ $isEdit ? 'Modifier le rôle' : 'Créer un rôle' }}</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                    Permissions organisées par <strong>Module → Catégorie → Actions</strong>. Les permissions d'un utilisateur sont l'union de tous ses rôles ;
                    un rôle peut en plus hériter des permissions d'un rôle parent. Une restriction (école, antenne, classe, groupe, département) limite le module à un périmètre précis.
                </p>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-[#0f1d57]/5 px-4 py-2 text-sm font-bold text-[#0f1d57]">
                <i class="ri-key-line"></i> {{ count($selected) }} permission(s) sélectionnée(s)
            </span>
        </div>

        @if($isEdit && $isSystem)
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                <i class="ri-information-line mr-1"></i> Rôle système : le nom technique est immuable. Pour <code>super_admin</code>, les permissions en base sont ignorées (accès total, paramétrable).
            </div>
        @endif

        {{-- Informations du rôle --}}
        <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
            <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Informations du rôle</h3>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-800">Nom affiché *</label>
                    <input type="text" wire:model="roleLabel" placeholder="ex : Coordinateur de projet" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    @error('roleLabel') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @if($isEdit) <p class="mt-1.5 text-xs text-slate-400">Nom technique : <code>{{ $roleName }}</code></p> @endif
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-800">Couleur</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach($colors as $color)
                            <label class="cursor-pointer" title="{{ $color }}">
                                <input type="radio" wire:model="roleColor" value="{{ $color }}" class="peer sr-only">
                                <span class="block h-8 w-8 rounded-full ring-2 ring-transparent transition peer-checked:ring-[#0f1d57] {{ \App\Models\Role::colorClasses($color)['bg'] }}"></span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-800">Rôle parent (héritage)</label>
                    <select wire:model="parentRoleName" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                        <option value="">Aucun (rôle autonome)</option>
                        @foreach($allRoles as $roleOption)
                            @if($roleOption->name !== $roleName)
                                <option value="{{ $roleOption->name }}">{{ $roleOption->label }} ({{ $roleOption->name }})</option>
                            @endif
                        @endforeach
                    </select>
                    @error('parentRoleName') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    <p class="mt-1.5 text-xs text-slate-400">Les permissions du parent s'ajoutent à celles de ce rôle.</p>
                </div>
                <div class="flex items-end pb-1">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input type="checkbox" wire:model="canAccessAdmin" class="peer sr-only">
                        <span class="relative h-7 w-12 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 after:absolute after:left-1 after:top-1 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                        <span class="text-sm font-semibold text-slate-800">Accès au panneau admin</span>
                    </label>
                </div>
            </div>
            @if($isEdit)
                <p class="mt-4 text-xs text-slate-400">{{ $assignedUsersCount }} utilisateur(s) assigné(s) à ce rôle.</p>
            @endif
        </section>

        {{-- Matrice de permissions --}}
        <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Permissions par module</h3>
                <div class="flex gap-2">
                    <button type="button" wire:click="selectAll(true)" class="rounded-full bg-emerald-100 px-4 py-2 text-xs font-bold text-emerald-800 transition hover:bg-emerald-200">Tout sélectionner</button>
                    <button type="button" wire:click="selectAll(false)" class="rounded-full bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600 transition hover:bg-slate-200">Tout désélectionner</button>
                </div>
            </div>

            @foreach($grouped as $groupLabel => $modules)
                <div class="mt-6">
                    <h4 class="text-[11px] font-extrabold uppercase tracking-[0.22em] text-emerald-700">{{ $groupLabel }}</h4>
                    <div class="mt-3 space-y-3">
                        @foreach($modules as $moduleKey => $module)
                            <div x-data="{ open: false }" class="overflow-hidden rounded-2xl border border-slate-200">
                                <div class="flex flex-wrap items-center gap-3 bg-slate-50 px-4 py-3">
                                    <button type="button" @click="open = !open" class="flex items-center gap-2 text-left">
                                        <i class="ri-arrow-right-s-line transition-transform duration-300" :class="open && 'rotate-90'"></i>
                                        <i class="{{ $module['icon'] }} text-[#0f1d57]"></i>
                                        <span class="text-sm font-bold text-slate-900">{{ $module['label'] }}</span>
                                        <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-500">{{ $moduleKey }}</span>
                                    </button>
                                    <span class="ml-auto flex gap-2">
                                        <button type="button" wire:click="selectModule('{{ $moduleKey }}', true)" class="rounded-full bg-white px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-50">Tout</button>
                                        <button type="button" wire:click="selectModule('{{ $moduleKey }}', false)" class="rounded-full bg-white px-3 py-1 text-[11px] font-bold text-slate-500 ring-1 ring-slate-200 transition hover:bg-slate-100">Aucun</button>
                                    </span>
                                </div>
                                <div x-show="open" x-collapse class="space-y-4 px-4 py-4">
                                    @foreach($module['categories'] as $categoryKey => $category)
                                        <div>
                                            <div class="mb-2 flex items-center justify-between gap-2">
                                                <span class="text-xs font-extrabold uppercase tracking-[0.14em] text-slate-500">{{ $category['label'] }}</span>
                                                <span class="flex gap-2">
                                                    <button type="button" wire:click="selectCategory('{{ $moduleKey }}', '{{ $categoryKey }}', true)" class="text-[11px] font-bold text-emerald-600 hover:underline">Tout</button>
                                                    <button type="button" wire:click="selectCategory('{{ $moduleKey }}', '{{ $categoryKey }}', false)" class="text-[11px] font-bold text-slate-400 hover:underline">Aucun</button>
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap gap-2">
                                                @foreach($category['actions'] as $actionKey => $actionLabel)
                                                    <label wire:key="perm-{{ $moduleKey }}-{{ $categoryKey }}-{{ $actionKey }}" class="cursor-pointer">
                                                        <input type="checkbox" wire:model="selected" value="{{ $moduleKey }}.{{ $categoryKey }}.{{ $actionKey }}" class="peer sr-only">
                                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-2 text-xs font-bold text-slate-600 transition-all duration-200 hover:border-slate-300 peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:shadow-[0_6px_16px_rgba(5,150,105,0.35)]">
                                                            <i class="ri-check-line text-[11px]"></i>{{ $actionLabel }}
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach

                                    @if(false)
                                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                                        <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-slate-400">Restriction avancée (optionnel)</p>
                                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                            <select wire:model="scopes.{{ $moduleKey }}.type" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-[#0f1d57]">
                                                <option value="">Aucune restriction (tout le périmètre)</option>
                                                @foreach($scopeTypes as $scopeKey => $scopeLabel)
                                                    <option value="{{ $scopeKey }}">{{ $scopeLabel }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" wire:model="scopes.{{ $moduleKey }}.value" placeholder="Valeur (ex : Casablanca, RH…)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-[#0f1d57]">
                                        </div>
                                        @error("scopes.{$moduleKey}.value") <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                        @error("scopes.{$moduleKey}.type") <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                        <p class="mt-1.5 text-[11px] text-slate-400">S'applique à toutes les actions cochées de ce module.</p>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        @if($isEdit)
            <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
                <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Historique d'audit de ce rôle</h3>
                <div class="mt-3">
                    <livewire:admin.audit.module-audit-history module="gestion_roles" subject-type="App\Models\Role" :subject-id="$roleId" />
                </div>
            </section>
        @endif
    </div>

    {{-- Barre d'actions --}}
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <p class="text-xs text-slate-500">Les permissions sont actives immédiatement après l'enregistrement. <strong class="text-[#0f1d57]">{{ count($selected) }}</strong> sélectionnée(s).</p>
            <div class="flex gap-2">
                <a href="{{ route('admin.roles.index') }}" wire:navigate class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</a>
                <button type="button" wire:click="save" wire:loading.attr="disabled" class="rounded-full bg-[#0f1d57] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14256f] disabled:opacity-50">
                    <span wire:loading.remove wire:target="save"><i class="ri-save-line mr-1"></i> Enregistrer</span>
                    <span wire:loading wire:target="save"><i class="ri-loader-4-line animate-spin mr-1"></i> Enregistrement…</span>
                </button>
            </div>
        </div>
    </div>
</div>
