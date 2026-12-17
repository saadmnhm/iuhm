<div class="max-w-6xl mx-auto space-y-6">

    {{-- Success / Error notifications --}}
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
        $avatarUrl = $user->avatar ? asset('uploads/'.$user->avatar) : null;
        $initials = strtoupper(
            (substr($user->nom ?? '', 0, 1) ?: '').(substr($user->prenom ?? '', 0, 1) ?: '')
        );
        $roleLabel = ucfirst(str_replace('_', ' ', $user->role ?? 'admin'));
    @endphp

    {{-- Profile header --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 md:px-8 py-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                <div class="w-20 h-20 rounded-full bg-green-logo flex items-center justify-center text-white text-2xl font-bold shrink-0">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Avatar" class="w-full h-full rounded-full object-cover">
                    @else
                        {{ $initials }}
                    @endif
                </div>

                <div class="flex-1 min-w-0">
                    <h2 class="text-2xl font-bold text-[#04103A] truncate">{{ $user->name }}</h2>
                    <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>

                    <div class="flex flex-wrap items-center gap-2 mt-3">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#edffe4] text-[#648454] text-xs font-semibold">
                            <i class="ri-shield-user-line"></i>
                            {{ $roleLabel }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gray-100 text-gray-600 text-xs font-medium">
                            <i class="ri-id-card-line"></i>
                            #{{ $user->id }}
                        </span>
                        @if ($user->is_active ?? true)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-green-100 text-green-800 text-xs font-medium">
                                <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                Actif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-100 text-red-800 text-xs font-medium">
                                <i class="ri-user-unfollow-line"></i>
                                Inactif
                            </span>
                        @endif
                    </div>
                </div>

                @if (!$editing)
                    <button wire:click="edit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-green-logo hover:bg-[#557245] text-white text-sm font-medium rounded-lg transition active:scale-95 shrink-0">
                        <i class="ri-edit-line"></i> Modifier le profil
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 px-6 md:px-8 py-5 border-t border-gray-100 bg-[#F1F5F9]/60">
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Email</p>
                <p class="text-sm font-medium text-[#04103A] truncate">{{ $user->email }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Téléphone</p>
                <p class="text-sm font-medium text-[#04103A]">{{ $user->phone ?: 'Non renseigné' }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Membre depuis</p>
                <p class="text-sm font-medium text-[#04103A]">{{ $user->created_at->format('d/m/Y') }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Dernière mise à jour</p>
                <p class="text-sm font-medium text-[#04103A]">{{ $user->updated_at->format('d/m/Y \à H:i') }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Left: summary + quick actions --}}
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                    Informations
                </h3>

                <div class="space-y-3">
                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-[#edffe4] flex items-center justify-center text-[#648454]">
                            <i class="ri-id-card-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Identifiant</p>
                            <p class="text-sm font-semibold text-[#04103A]">#{{ $user->id }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-[#edffe4] flex items-center justify-center text-[#648454]">
                            <i class="ri-shield-user-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Rôle</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $roleLabel }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-[#edffe4] flex items-center justify-center text-[#648454]">
                            <i class="ri-calendar-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Membre depuis</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $user->created_at->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-lg bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-[#edffe4] flex items-center justify-center text-[#648454]">
                            <i class="ri-time-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Dernière mise à jour</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $user->updated_at->format('d/m/Y \à H:i') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                    Actions rapides
                </h3>
                <div class="space-y-3">
                    <a href="{{ route('admin.logout') }}"
                       onclick="event.preventDefault(); document.getElementById('logout-form-{{ $user->id }}').submit();"
                       class="flex items-center gap-3 px-4 py-3 rounded-lg bg-gray-50 border border-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-100 transition">
                        <i class="ri-logout-box-line text-red-500"></i>
                        <span>Déconnexion</span>
                    </a>
                    <form id="logout-form-{{ $user->id }}" action="{{ route('admin.logout') }}" method="POST" class="hidden">
                        @csrf
                    </form>
                </div>
            </div>
        </div>

        {{-- Right: edit form / read-only preview --}}
        <div class="lg:col-span-8">
            @if ($editing)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-6 md:px-8 py-5 border-b border-gray-100 bg-[#F1F5F9]/60">
                        <h2 class="text-lg font-bold text-[#04103A] flex items-center gap-2">
                            <i class="ri-edit-line text-[#648454]"></i> Modifier les informations
                        </h2>
                        <p class="text-sm text-gray-500 mt-1">Vos modifications sont enregistrées sur votre propre compte uniquement.</p>
                    </div>

                    <form wire:submit.prevent="updateProfile" class="px-6 md:px-8 py-6 space-y-6">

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

                        {{-- Profile photo --}}
                        <div>
                            <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                                <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                                Photo de profil
                            </h3>

                            <div class="flex flex-col md:flex-row gap-6 items-start">
                                <div class="w-40 h-40 rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 flex items-center justify-center relative group overflow-hidden">
                                    @if ($existingAvatar)
                                        <img src="{{ asset('uploads/'.$existingAvatar) }}" alt="Photo actuelle"
                                             class="w-full h-full object-cover">
                                    @else
                                        <div class="w-16 h-16 rounded-full bg-green-logo flex items-center justify-center text-white text-xl font-bold">
                                            {{ $initials }}
                                        </div>
                                    @endif
                                    <input type="file" wire:model="avatar" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <span class="w-11 h-11 rounded-full bg-white text-[#648454] flex items-center justify-center shadow-lg">
                                            <i class="ri-image-add-line text-lg"></i>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex-1">
                                    @if ($existingAvatar)
                                        <div class="mb-4 p-3 rounded-lg bg-orange-50 border border-orange-100 flex items-center gap-3">
                                            <i class="ri-file-info-line text-orange-500"></i>
                                            <span class="text-sm text-orange-700">Une photo existe déjà. En sélectionner une nouvelle la remplacera.</span>
                                        </div>
                                    @endif
                                    <p class="text-sm text-gray-600 mb-4">Téléchargez une nouvelle photo de profil (JPG, PNG, WEBP · max 5 Mo).</p>

                                    <button type="button" wire:click="removeAvatar" @if (!$existingAvatar) disabled @endif
                                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-gray-600 text-sm font-medium hover:bg-gray-50 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                        <i class="ri-delete-bin-line text-red-500"></i>
                                        Supprimer la photo
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Password --}}
                        <div>
                            <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-4 flex items-center gap-2">
                                <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                                Changer le mot de passe (optionnel)
                            </h3>
                            <p class="text-sm text-gray-500 mb-4">Laissez vide pour conserver votre mot de passe actuel.</p>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                                <div>
                                    <label class="block text-sm font-medium text-[#04103A] mb-1.5">Mot de passe actuel</label>
                                    <input type="password" wire:model="currentPassword" placeholder="••••••••"
                                           class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                                    @error('currentPassword') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-[#04103A] mb-1.5">Nouveau mot de passe</label>
                                    <input type="password" wire:model="newPassword" placeholder="••••••••"
                                           class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                                    @error('newPassword') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                    <p class="mt-1 text-xs text-gray-400">Min. {{ \App\Support\Params::int('general.security.password_min_length', 6) }} caractères</p>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-[#04103A] mb-1.5">Confirmer le mot de passe</label>
                                    <input type="password" wire:model="newPasswordConfirmation" placeholder="••••••••"
                                           class="w-full px-4 py-2.5 border border-gray-200 rounded-lg text-sm text-[#04103A] bg-white focus:border-[#648454] focus:ring-2 focus:ring-[#648454]/20 outline-none transition">
                                    @error('newPasswordConfirmation') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row gap-3 justify-end">
                            <button type="button" wire:click="cancel"
                                    class="px-6 py-2.5 rounded-lg text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 transition">
                                Annuler
                            </button>
                            <button type="submit"
                                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-lg text-sm font-medium text-white bg-green-logo hover:bg-[#557245] shadow-sm transition active:scale-95">
                                <i class="ri-save-line"></i> Enregistrer les modifications
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
                    <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-5 flex items-center gap-2">
                        <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                        Votre profil
                    </h3>
                    <p class="text-sm text-gray-500 mb-6">Cliquez sur « Modifier le profil » pour mettre à jour vos informations.</p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Nom complet</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $user->name }}</p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">E-mail</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $user->email }}</p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Téléphone</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $user->phone ?: 'Non renseigné' }}</p>
                        </div>
                        <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Rôle</p>
                            <p class="text-sm font-semibold text-[#04103A]">{{ $roleLabel }}</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

</div>
