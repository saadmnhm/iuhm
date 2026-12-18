<div class="max-w-4xl mx-auto space-y-6">

    @if (session()->has('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg shadow-sm flex items-center gap-3">
            <i class="ri-checkbox-circle-fill text-lg"></i>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg shadow-sm flex items-center gap-3">
            <i class="ri-error-warning-fill text-lg"></i>
            <div class="text-sm font-medium">{{ session('error') }}</div>
        </div>
    @endif

    @php
        $initials = strtoupper((substr($nom ?? '', 0, 1) ?: '').(substr($prenom ?? '', 0, 1) ?: ''));
        $roleLabel = ucfirst(str_replace('_', ' ', $role ?? 'admin'));
    @endphp

    {{-- Header --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 px-6 md:px-8 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <div class="w-16 h-16 rounded-full bg-green-logo flex items-center justify-center text-white text-xl font-bold shrink-0">
                {{ $initials ?: 'AD' }}
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold text-[#04103A]">Modifier un administrateur</h2>
                <p class="text-sm text-gray-500 truncate">{{ $email }}</p>
                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#edffe4] text-[#648454] text-xs font-semibold">
                        <i class="ri-shield-user-line"></i>
                        {{ $roleLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
                        <i class="ri-id-card-line"></i>
                        #{{ $userId }}
                    </span>
                </div>
            </div>
            <a href="{{ route('admin.users.show', $userId) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-gray-600 text-sm font-medium hover:bg-gray-50 transition shrink-0">
                <i class="ri-arrow-left-line"></i> Retour
            </a>
        </div>
    </div>

    {{-- Form --}}
    <form wire:submit.prevent="updateUser" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 md:px-8 py-6 space-y-8">

            {{-- Personal information --}}
            <div>
                <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                    Informations personnelles
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Nom <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="nom" placeholder="Nom"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('nom') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Prénom <span class="text-red-500">*</span></label>
                        <input type="text" wire:model="prenom" placeholder="Prénom"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('prenom') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">E-mail <span class="text-red-500">*</span></label>
                        <input type="email" wire:model="email" placeholder="email@exemple.com"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Téléphone</label>
                        <input type="tel" wire:model="phone" placeholder="+212 6 XX XX XX XX"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('phone') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Security --}}
            <div>
                <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                    Sécurité
                </h3>
                <p class="text-sm text-gray-500 mb-4">Laissez vide pour conserver le mot de passe actuel.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Nouveau mot de passe</label>
                        <input type="password" wire:model="password" placeholder="••••••••" autocomplete="new-password"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('password') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-gray-400">Min. {{ \App\Support\Params::int('general.security.password_min_length', 6) }} caractères</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Confirmer le mot de passe</label>
                        <input type="password" wire:model="password_confirmation" placeholder="••••••••" autocomplete="new-password"
                               class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                        @error('password_confirmation') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Role & status --}}
            <div>
                <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                    Rôle & statut
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-[#04103A] mb-1.5">Rôle <span class="text-red-500">*</span></label>
                        <select wire:model="role"
                                class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                            @foreach(\App\Models\Role::orderByDesc('is_system')->orderBy('label')->get() as $r)
                                <option value="{{ $r->name }}">{{ $r->label }}</option>
                            @endforeach
                        </select>
                        @error('role') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center">
                        <label class="inline-flex items-center gap-3 cursor-pointer select-none">
                            <input type="checkbox" wire:model="is_active"
                                   class="w-5 h-5 rounded border-gray-300 accent-[#648454] focus:ring-[#648454]">
                            <span>
                                <span class="block text-sm font-medium text-[#04103A]">Compte actif</span>
                                <span class="block text-xs text-gray-500">Décocher pour désactiver l'accès de cet administrateur.</span>
                            </span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 md:px-8 py-4 border-t border-gray-100 bg-[#F1F5F9]/60 flex flex-col sm:flex-row justify-end gap-3">
            <a href="{{ route('admin.users.show', $userId) }}"
               class="px-6 py-2.5 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition text-center">
                Annuler
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-medium text-white bg-green-logo hover:bg-[#557245] shadow-sm transition active:scale-95">
                <i class="ri-save-line"></i> Enregistrer les modifications
            </button>
        </div>
    </form>

</div>