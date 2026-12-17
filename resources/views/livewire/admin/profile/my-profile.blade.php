<div class="max-w-6xl mx-auto py-4">

    <!-- Success / Error notifications -->
    @if (session()->has('success'))
        <div class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <div class="text-sm font-medium">{{ session('success') }}</div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg shadow-sm flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <div class="text-sm font-medium">{{ session('error') }}</div>
        </div>
    @endif

    @php
        $avatarUrl = $user->avatar ? asset('uploads/'.$user->avatar) : null;
        $initials = strtoupper(
            (substr($user->nom ?? '', 0, 1) ?: '').(substr($user->prenom ?? '', 0, 1) ?: '')
        );
        $roleColor = \App\Models\Role::colorClasses($user->role ?? 'gray');
    @endphp

    <!-- Profile Header -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden mb-6">
        <div class="bg-gradient-to-br from-indigo-600 to-purple-700 p-8 md:p-12 text-white">
            <div class="max-w-4xl mx-auto">
                <div class="flex flex-col md:flex-row md:items-center gap-6 mb-6">
                    <div class="w-20 h-20 md:w-24 md:h-24 rounded-full bg-white/20 flex items-center justify-center text-white text-3xl font-bold shadow-lg border-2 border-white/30 mb-4 md:mb-0">
                        {{ $avatarUrl ? '' : $initials }}
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Avatar" class="w-full h-full rounded-full object-cover">
                        @endif
                    </div>
                    <div class="flex-1 text-left">
                        <h1 class="text-2xl md:text-3xl font-bold text-white mb-1 leading-tight">
                            {{ $user->name }}
                        </h1>
                        <div class="flex items-center gap-2 text-indigo-100 text-sm font-medium mt-1">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm">
                                <i class="ri-id-card-line text-xs"></i>
                                #{{ $user->id }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm">
                                <i class="ri-user-role-line text-xs"></i>
                                {{ ucfirst(str_replace('_', ' ', $user->role ?? 'admin')) }}
                            </span>
                        </div>
                    </div>
                    <div class="text-right md:text-left hidden md:block mt-4 md:mt-0">
                        @if ($user->is_active ?? true)
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-green-100 text-green-800 text-sm font-medium border border-green-200">
                                <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
                                Actif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-100 text-red-800 text-sm font-medium border border-red-200">
                                <i class="ri-user-unfollow-line"></i>
                                Inactif
                            </span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 pt-6 border-t border-white/20">
                    <div>
                        <p class="text-indigo-200 text-xs font-semibold uppercase tracking-wider mb-1">Email</p>
                        <p class="text-white text-sm">{{ $user->email }}</p>
                    </div>
                    <div>
                        <p class="text-indigo-200 text-xs font-semibold uppercase tracking-wider mb-1">Téléphone</p>
                        <p class="text-white text-sm">{{ $user->phone ?: 'Non renseigné' }}</p>
                    </div>
                    <div>
                        <p class="text-indigo-200 text-xs font-semibold uppercase tracking-wider mb-1">Membre depuis</p>
                        <p class="text-white text-sm">{{ $user->created_at->format('d/m/Y') }}</p>
                    </div>
                    <div>
                        <p class="text-indigo-200 text-xs font-semibold uppercase tracking-wider mb-1">Dernière mise à jour</p>
                        <p class="text-white text-sm">{{ $user->updated_at->format('d/m/Y \à H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left Column: Profile Summary -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Avatar Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center text-gray-600 text-2xl font-bold border border-gray-200">
                        {{ $avatarUrl ? '' : $initials }}
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Avatar" class="w-full h-full rounded-full object-cover">
                        @endif
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900">{{ $user->name }}</h3>
                        <p class="text-sm text-gray-500">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center text-blue-600 text-sm">
                            <i class="ri-id-card-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Identifiant</p>
                            <p class="text-sm font-semibold text-gray-900">#{{ $user->id }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-600 text-sm">
                            <i class="ri-user-role-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Rôle</p>
                            <span class="text-sm font-semibold text-gray-900 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full {{ $roleColor['badge'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $roleColor['bg'] }}"></span>
                                {{ ucfirst(str_replace('_', ' ', $user->role ?? 'admin')) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-green-100 flex items-center justify-center text-green-600 text-sm">
                            <i class="ri-calendar-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Membre depuis</p>
                            <p class="text-sm font-semibold text-gray-900">{{ $user->created_at->format('d/m/Y') }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 px-3 py-2.5 rounded-xl bg-gray-50 border border-gray-100">
                        <div class="w-8 h-8 rounded-lg bg-purple-100 flex items-center justify-center text-purple-600 text-sm">
                            <i class="ri-time-line"></i>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Dernière mise à jour</p>
                            <p class="text-sm font-semibold text-gray-900">{{ $user->updated_at->format('d/m/Y \à H:i') }}</p>
                        </div>
                    </div>
                </div>

                @if (!$editing)
                <div class="pt-4 border-t border-gray-100">
                    <button wire:click="edit" class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-xl transition-all shadow-sm active:scale-95">
                        <i class="ri-edit-line"></i> Modifier le profil
                    </button>
                </div>
                @endif
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider text-gray-500 mb-4">Actions rapides</h3>
                <div class="space-y-3">
                    <a href="{{ route('admin.logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form-{{ $user->id }}').submit();"
                       class="flex items-center gap-3 px-4 py-3 rounded-xl bg-gray-50 border border-gray-100 text-gray-700 text-sm font-medium hover:bg-gray-100 transition">
                        <i class="ri-logout-box-line text-red-500"></i>
                        <span>Déconnexion</span>
                    </a>
                    <form id="logout-form-{{ $user->id }}" action="{{ route('admin.logout') }}" method="POST" class="hidden">
                        @csrf
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Edit Form -->
        <div class="lg:col-span-8">
            @if ($editing)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="px-8 py-6 border-b border-gray-100 bg-gray-50">
                    <h2 class="text-lg font-bold text-gray-900 flex items-center gap-2">
                        <i class="ri-edit-line text-indigo-600"></i> Modifier les informations
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">Vos modifications sont enregistrées sur votre propre compte uniquement.</p>
                </div>

                <form wire:submit.prevent="updateProfile" class="p-8 space-y-6">
                    @csrf

                    <!-- Personal Information -->
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-5 flex items-center gap-2">
                            <span class="w-1 h-4 bg-indigo-600 rounded-full"></span>
                            Informations personnelles
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nom <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="nom" placeholder="Nom"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('nom') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Prénom <span class="text-red-500">*</span></label>
                                <input type="text" wire:model="prenom" placeholder="Prénom"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('prenom') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">E-mail <span class="text-red-500">*</span></label>
                                <input type="email" wire:model="email" placeholder="email@exemple.com"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Téléphone</label>
                                <input type="tel" wire:model="phone" placeholder="+212 6 XX XX XX XX"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('phone') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Profile Photo -->
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-5 flex items-center gap-2">
                            <span class="w-1 h-4 bg-indigo-600 rounded-full"></span>
                            Photo de profil
                        </h3>

                        <div class="flex flex-col md:flex-row gap-6 items-start">
                            <div class="w-48 h-48 rounded-2xl border-2 border-dashed border-gray-300 bg-gray-50 flex flex-col items-center justify-center relative group">
                                @if ($existingAvatar)
                                    <img src="{{ asset('uploads/'.$existingAvatar) }}" alt="Photo actuelle"
                                         class="w-full h-full object-cover rounded-2xl">
                                @else
                                    <div class="w-20 h-20 rounded-full bg-gray-200 flex items-center justify-center text-gray-500 text-2xl font-bold mb-3">
                                        {{ $initials }}
                                    </div>
                                @endif
                                <input type="file" wire:model="avatar" accept="image/*" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                <div class="absolute inset-0 bg-black/40 rounded-2xl flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                    <button type="button" class="w-12 h-12 rounded-full bg-white text-indigo-600 flex items-center justify-center shadow-lg hover:bg-indigo-50 transition">
                                        <i class="ri-image-add-line text-lg"></i>
                                    </button>
                                </div>
                                <p class="mt-3 text-xs text-gray-500 text-center px-3">
                                    JPG, PNG, WEBP · Max 5 Mo
                                </p>
                            </div>

                            <div class="flex-1">
                                @if ($existingAvatar)
                                <div class="mb-4 p-3 rounded-xl bg-orange-50 border border-orange-100 flex items-center gap-3">
                                    <i class="ri-file-info-line text-orange-500 text-sm"></i>
                                    <span class="text-sm text-orange-700">Une photo de profil existe déjà. En sélectionner une nouvelle la remplacera.</span>
                                </div>
                                @endif
                                <p class="text-sm text-gray-600 mb-4">Téléchargez une nouvelle photo de profil. L'image sera redimensionnée et stockée en toute sécurité.</p>

                                <div class="pt-4 border-t border-gray-100">
                                    <button type="button" wire:click="removeAvatar" @if (!$existingAvatar) disabled class="opacity-50 cursor-not-allowed" @endif
                                            class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-gray-600 text-sm font-medium hover:bg-gray-50 transition">
                                        <i class="ri-delete-bin-line text-red-500"></i>
                                        Supprimer la photo
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password (Optional) -->
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 uppercase tracking-wider mb-5 flex items-center gap-2">
                            <span class="w-1 h-4 bg-indigo-600 rounded-full"></span>
                            Changer le mot de passe (optionnel)
                        </h3>
                        <p class="text-sm text-gray-500 mb-4">Laissez vide pour conserver votre mot de passe actuel.</p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Mot de passe actuel</label>
                                <input type="password" wire:model="currentPassword" placeholder="••••••••"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('currentPassword') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nouveau mot de passe</label>
                                <input type="password" wire:model="newPassword" placeholder="••••••••"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('newPassword') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                                <p class="mt-1 text-xs text-gray-400">Min. {{ \App\Support\Params::int('general.security.password_min_length', 6) }} caractères</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Confirmer le mot de passe</label>
                                <input type="password" wire:model="newPasswordConfirmation" placeholder="••••••••"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition">
                                @error('newPasswordConfirmation') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row gap-3 justify-end">
                        <button type="button" wire:click="cancel" class="px-6 py-3 rounded-xl text-sm font-medium text-gray-700 bg-gray-50 border border-gray-200 hover:bg-gray-100 transition">
                            Annuler
                        </button>
                        <button type="submit" class="px-8 py-3 rounded-xl text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition active:scale-95 flex items-center gap-2">
                            <i class="ri-save-line"></i> Enregistrer les modifications
                        </button>
                    </div>
                </form>
            </div>
            @else
            <!-- Read-only info preview when not editing -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-bold text-gray-900 mb-5">Votre profil</h2>
                <p class="text-sm text-gray-500 mb-6">Cliquez sur "Modifier le profil" pour mettre à jour vos informations.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Nom complet</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $user->name }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">E-mail</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $user->email }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Téléphone</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $user->phone ?: 'Non renseigné' }}</p>
                    </div>
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-100">
                        <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Rôle</p>
                        <p class="text-sm font-semibold text-gray-900">{{ ucfirst(str_replace('_', ' ', $user->role ?? 'admin')) }}</p>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>

</div>

