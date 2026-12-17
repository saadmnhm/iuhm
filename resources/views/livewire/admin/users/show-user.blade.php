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
        $initials = strtoupper(
            (substr($user->nom ?? '', 0, 1) ?: '').(substr($user->prenom ?? '', 0, 1) ?: '')
        );
        $roleLabel = ucfirst(str_replace('_', ' ', $user->role ?? 'admin'));
        $active = $user->is_active ?? true;
        $isSelf = $user->id === Auth::id();
        $canManage = (bool) (Auth::user()?->isSuperAdmin());
    @endphp

    {{-- Header --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 px-6 md:px-8 py-6">
        <div class="flex flex-col sm:flex-row sm:items-center gap-5">
            <div class="w-20 h-20 rounded-full bg-green-logo flex items-center justify-center text-white text-2xl font-bold shrink-0">
                {{ $initials ?: 'AD' }}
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
                    @if ($active)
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
            <div class="flex items-center gap-2 shrink-0">
                @if ($canManage)
                    <a href="{{ route('admin.users.edit', $user->id) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 bg-green-logo hover:bg-[#557245] text-white text-sm font-medium rounded-lg transition active:scale-95">
                        <i class="ri-edit-line"></i> Modifier
                    </a>
                @endif
                <a href="{{ route('admin.users.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-gray-200 bg-white text-gray-600 text-sm font-medium hover:bg-gray-50 transition">
                    <i class="ri-arrow-left-line"></i> Retour
                </a>
            </div>
        </div>
    </div>

    {{-- Details --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-5 flex items-center gap-2">
            <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
            Informations
        </h3>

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
            <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Membre depuis</p>
                <p class="text-sm font-semibold text-[#04103A]">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</p>
            </div>
            <div class="p-4 rounded-lg bg-gray-50 border border-gray-100">
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider mb-1">Dernière mise à jour</p>
                <p class="text-sm font-semibold text-[#04103A]">{{ $user->updated_at?->format('d/m/Y \à H:i') ?? '—' }}</p>
            </div>
        </div>
    </div>

    {{-- Status --}}
    @if ($canManage && ! $isSelf)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
            <h3 class="text-sm font-bold text-[#04103A] uppercase tracking-wider mb-3 flex items-center gap-2">
                <span class="w-1 h-4 bg-[#648454] rounded-full"></span>
                Statut du compte
            </h3>
            <p class="text-sm text-gray-500 mb-4">
                {{ $active
                    ? 'Ce compte est actuellement actif et peut se connecter à l\'administration.'
                    : 'Ce compte est désactivé et ne peut pas se connecter à l\'administration.' }}
            </p>
            <button wire:click="toggleStatus" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-sm font-medium text-white transition active:scale-95 disabled:opacity-60 {{ $active ? 'bg-red-600 hover:bg-red-700' : 'bg-green-logo hover:bg-[#557245]' }}">
                <i class="{{ $active ? 'ri-user-unfollow-line' : 'ri-user-follow-line' }}"></i>
                {{ $active ? 'Désactiver le compte' : 'Activer le compte' }}
            </button>
        </div>
    @endif

</div>