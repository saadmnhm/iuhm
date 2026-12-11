<div class="px-4 pb-28 pt-6 sm:px-6">
    <div class="mx-auto max-w-4xl">
        <a href="{{ route('admin.users.show', $user->id) }}" wire:navigate class="inline-flex items-center gap-2 text-sm font-semibold text-[#0f1d57] hover:underline">
            <i class="ri-arrow-left-line"></i> Retour au profil
        </a>

        <h2 class="mt-4 text-3xl font-black tracking-tight text-slate-900">Attribution des rôles</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Un utilisateur peut cumuler plusieurs rôles. Ses permissions effectives sont l'union de celles de tous ses rôles (héritage des rôles parents inclus). Le rôle principal est conservé comme rôle historique de l'utilisateur.</p>

        {{-- Informations utilisateur --}}
        <section class="mt-6 flex flex-col gap-4 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)] sm:flex-row sm:items-center">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-[#0f1d57] text-2xl font-black text-white">{{ strtoupper(substr($user->name ?: ($user->email ?? '?'), 0, 1)) }}</div>
            <div class="min-w-0 flex-1">
                <p class="text-lg font-extrabold text-slate-900">{{ $user->name ?: '—' }}</p>
                <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                <p class="mt-1 text-xs text-slate-400">
                    Rôle actuel : <strong class="text-slate-600">{{ implode(', ', $user->roleNames()) ?: '—' }}</strong>
                    · {{ $user->is_active ? 'Actif' : 'Inactif' }}
                    · Membre depuis le {{ $user->created_at?->format('d/m/Y') }}
                </p>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-bold ring-1 {{ $user->isAdmin() ? 'bg-emerald-100 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-500 ring-slate-200' }}">
                <span class="h-1.5 w-1.5 rounded-full {{ $user->isAdmin() ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                {{ $user->isAdmin() ? 'Accès admin' : 'Sans accès admin' }}
            </span>
        </section>

        {{-- Sélection des rôles --}}
        <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
            <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Rôles de l'utilisateur</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach($roles as $role)
                    @php $cls = \App\Models\Role::colorClasses($role->color); @endphp
                    <label wire:key="assign-role-{{ $role->id }}" class="cursor-pointer rounded-2xl border border-slate-200 px-4 py-3 transition hover:border-slate-300 hover:shadow-sm has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50/60">
                        <div class="flex items-start gap-3">
                            <input type="checkbox" wire:model.live="selectedRoles" value="{{ $role->name }}" class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $cls['bg'] }}"></span>
                                    <span class="text-sm font-bold text-slate-900">{{ $role->label }}</span>
                                    @if($role->is_system)<span class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-bold text-purple-700">SYSTÈME</span>@endif
                                </div>
                                <p class="mt-1 text-xs leading-5 text-slate-500">
                                    {{ $role->name }} · {{ $role->permissions_count }} permission(s){{ $role->parent_role_name ? ' · hérite de '.$role->parent_role_name : '' }}
                                    · {{ $role->can_access_admin ? 'accès admin' : 'sans accès admin direct' }}
                                </p>
                            </div>
                        </div>
                    </label>
                @endforeach
            </div>
            @error('selectedRoles') <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror

            <div class="mt-5">
                <label class="mb-1.5 block text-sm font-semibold text-slate-800">Rôle principal</label>
                <select wire:model="primaryRole" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-[#0f1d57] focus:ring-4 focus:ring-[#0f1d57]/10">
                    <option value="">— Sélectionner un rôle ci-dessus —</option>
                    @foreach($selectedRoles as $selectedRole)
                        <option value="{{ $selectedRole }}">{{ $roles->firstWhere('name', $selectedRole)?->label ?? $selectedRole }} ({{ $selectedRole }})</option>
                    @endforeach
                </select>
                @error('primaryRole') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                <p class="mt-1.5 text-xs text-slate-400">Utilisé comme rôle historique (compatibilité) et valeur par défaut des écrans en mono-rôle.</p>
            </div>
        </section>

        <section class="mt-6 rounded-[22px] border border-slate-200 bg-white p-6 shadow-[0_18px_40px_rgba(15,23,42,0.06)]">
            <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Historique d'audit</h3>
            <div class="mt-3">
                <livewire:admin.audit.module-audit-history module="users" subject-type="App\Models\User" :subject-id="$user->id" />
            </div>
        </section>
    </div>

    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <p class="text-xs text-slate-500">{{ count($selectedRoles) }} rôle(s) sélectionné(s){{$primaryRole ? ' · principal : '.$primaryRole : ''}}</p>
            <div class="flex gap-2">
                <a href="{{ route('admin.users.show', $user->id) }}" wire:navigate class="rounded-full border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Annuler</a>
                <button type="button" wire:click="save" wire:loading.attr="disabled" class="rounded-full bg-[#0f1d57] px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-[#14256f] disabled:opacity-50">
                    <span wire:loading.remove wire:target="save"><i class="ri-save-line mr-1"></i> Enregistrer</span>
                    <span wire:loading wire:target="save"><i class="ri-loader-4-line animate-spin mr-1"></i> Enregistrement…</span>
                </button>
            </div>
        </div>
    </div>
</div>
