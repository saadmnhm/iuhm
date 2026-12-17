<div class="">

    {{-- Flash messages --}}
    @if(session()->has('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-800 rounded-xl px-4 py-3 flex items-center gap-3">
            <i class="ri-checkbox-circle-line text-xl"></i>
            <span class="font-medium text-sm">{{ session('success') }}</span>
        </div>
    @endif

    @if(session()->has('error'))
        <div class="mb-4 bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3 flex items-center gap-3">
            <i class="ri-error-warning-line text-xl"></i>
            <span class="font-medium text-sm">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Page header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="iuhm_title_1">Candidats engagés</h1>
            <p class="text-sm text-gray-500 mt-1">
                Candidats ayant accepté les conditions d'un projet. Autorisez ou retirez l'accès au premier formulaire.
            </p>
        </div>
        @canmodule('all_submissions')
        <a href="{{ route('admin.all.submissions') }}"
           class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-[#0f1d57] shadow-sm hover:bg-slate-50">
            <i class="ri-file-list-3-line"></i>
            Gestion des Submissions
        </a>
        @endcanmodule
    </div>

    {{-- Parameter notice --}}
    @if(! $positioningInterviewRequired)
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-blue-200 bg-blue-50 px-5 py-4">
            <i class="ri-information-line text-blue-700 text-xl mt-0.5"></i>
            <p class="text-sm text-blue-800">
                L'étape de validation obligatoire avant le premier formulaire est actuellement désactivée dans les paramètres système.
                Les candidats accèdent directement au premier formulaire après acceptation des conditions ; les actions ci-dessous restent disponibles lorsque vous réactivez le paramètre.
            </p>
        </div>
    @endif

    {{-- Stat cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Engagements signés</p>
                    <p class="text-3xl font-bold text-[#0f1d57] mt-1">{{ number_format($stats['total']) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-slate-100 flex items-center justify-center">
                    <i class="ri-file-edit-line text-[#0f1d57] text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Premier formulaire autorisé</p>
                    <p class="text-3xl font-bold text-green-700 mt-1">{{ number_format($stats['allowed']) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-green-100 flex items-center justify-center">
                    <i class="ri-lock-unlock-line text-green-700 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">En attente / bloqué</p>
                    <p class="text-3xl font-bold text-amber-600 mt-1">{{ number_format($stats['disallowed']) }}</p>
                </div>
                <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center">
                    <i class="ri-lock-line text-amber-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 mb-6 p-4">
        <div class="flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text"
                       wire:model.live.debounce.350ms="search"
                       placeholder="Rechercher un candidat, email, CIN, projet..."
                       class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-xl text-sm outline-none focus:ring-2 focus:ring-indigo-400">
            </div>
            <select wire:model.live="projectFilter" class="border border-gray-300 rounded-xl text-sm py-2.5 px-3 md:w-64">
                <option value="all">Tous les projets</option>
                @foreach($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                @endforeach
            </select>
            <select wire:model.live="accessFilter" class="border border-gray-300 rounded-xl text-sm py-2.5 px-3 md:w-56">
                <option value="all">Tous les accès</option>
                <option value="allowed">Premier formulaire autorisé</option>
                <option value="disallowed">Premier formulaire bloqué</option>
            </select>
            @if($search !== '' || $accessFilter !== 'all' || $projectFilter !== 'all')
                <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 px-3 py-2.5 text-sm text-gray-600 hover:bg-gray-50">
                    <i class="ri-refresh-line"></i> Réinitialiser
                </button>
            @endif
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        @if($agreements->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Candidat</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Projet</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Conditions acceptées le</th>
                            <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Premier formulaire</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($agreements as $agreement)
                            @php
                                $candidat = $agreement->candidat;
                                $project = $agreement->project;
                                $submission = $submissions->get($agreement->candidat_id.'-'.$agreement->project_id);
                                $isAllowed = $submission && $submission->positioning_interview_validated_at !== null;
                                $validator = $isAllowed && $submission->positioning_interview_validated_by
                                    ? $validators->get($submission->positioning_interview_validated_by)
                                    : null;
                            @endphp
                            <tr class="hover:bg-gray-50 align-top">
                                <td class="px-5 py-4">
                                    <div class="flex items-start gap-3">
                                        <div class="w-10 h-10 rounded-full bg-[#0f1d57] text-white flex items-center justify-center text-sm font-bold overflow-hidden shrink-0">
                                            @if($candidat->profile_image)
                                                <img src="{{ asset('uploads/'.$candidat->profile_image) }}"
                                                     alt="{{ $candidat->nom }} {{ $candidat->prenom }}"
                                                     class="w-full h-full object-cover">
                                            @else
                                                {{ strtoupper(substr($candidat->nom ?? '', 0, 1).substr($candidat->prenom ?? '', 0, 1)) }}
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.candidats.show', $candidat->id) }}"
                                               class="font-semibold text-sm text-[#0f1d57] hover:underline">
                                                {{ $candidat->nom }} {{ $candidat->prenom }}
                                            </a>
                                            <p class="text-xs text-gray-500">{{ $candidat->email }}</p>
                                            <p class="text-xs text-gray-400 mt-0.5">
                                                @if($candidat->matricule)
                                                    Matricule : {{ $candidat->matricule }}
                                                @else
                                                    ID #{{ $candidat->id }}
                                                @endif
                                                @if($candidat->phone)
                                                    · {{ $candidat->phone }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-semibold text-gray-900">{{ $project->project_name }}</p>
                                    @if($agreement->project_idea)
                                        <p class="text-xs text-gray-500 mt-1 line-clamp-2" title="{{ $agreement->project_idea }}">
                                            Idée : {{ \Illuminate\Support\Str::limit($agreement->project_idea, 90) }}
                                        </p>
                                    @endif
                                    @if($agreement->how_knew)
                                        <p class="text-xs text-gray-400 mt-0.5">
                                            Source : {{ \Illuminate\Support\Str::limit($agreement->how_knew, 60) }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-800">
                                        {{ $agreement->agreed_at ? $agreement->agreed_at->format('d/m/Y H:i') : '—' }}
                                    </span>
                                    @if($agreement->agreed_ip)
                                        <p class="text-xs text-gray-400 mt-0.5">IP : {{ $agreement->agreed_ip }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if($isAllowed)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">
                                            <i class="ri-checkbox-circle-line"></i> Autorisé
                                        </span>
                                        <p class="text-xs text-green-700 mt-1">
                                            Depuis le {{ $submission->positioning_interview_validated_at->format('d/m/Y H:i') }}
                                        </p>
                                        @if($validator)
                                            <p class="text-xs text-gray-500">Par {{ trim(($validator->nom ?? '').' '.($validator->prenom ?? '')) }}</p>
                                        @endif
                                        @if($submission->positioning_interview_notes)
                                            <p class="text-xs text-gray-500 mt-1">{{ $submission->positioning_interview_notes }}</p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                            <i class="ri-lock-line"></i> Bloqué
                                        </span>
                                        <p class="text-xs text-amber-700 mt-1">En attente de validation</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col items-end gap-2">
                                        @if($canManage)
                                            @if($isAllowed)
                                                <button type="button"
                                                        wire:click="disallowFirstForm({{ $agreement->id }})"
                                                        wire:confirm="Retirer l'accès au premier formulaire pour {{ $candidat->nom }} {{ $candidat->prenom }} ?"
                                                        wire:loading.attr="disabled"
                                                        class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-60">
                                                    <i class="ri-lock-line"></i>
                                                    Retirer l'accès
                                                </button>
                                            @else
                                                <button type="button"
                                                        wire:click="allowFirstForm({{ $agreement->id }})"
                                                        wire:confirm="Valider le profil et autoriser l'accès au premier formulaire pour {{ $candidat->nom }} {{ $candidat->prenom }} ?"
                                                        wire:loading.attr="disabled"
                                                        class="inline-flex items-center gap-1.5 rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-100 disabled:opacity-60">
                                                    <i class="ri-lock-unlock-line"></i>
                                                    Autoriser l'accès
                                                </button>
                                                <button type="button"
                                                        wire:click="rejectProfile({{ $agreement->id }})"
                                                        wire:confirm="Refuser le profil de {{ $candidat->nom }} {{ $candidat->prenom }} après l'entretien de positionnement ?"
                                                        wire:loading.attr="disabled"
                                                        class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100 disabled:opacity-60">
                                                    <i class="ri-user-unfollow-line"></i>
                                                    Refuser le profil
                                                </button>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">Lecture seule</span>
                                        @endif
                                        <div class="flex items-center gap-3 text-xs font-semibold">
                                            <a href="{{ route('admin.candidat.submissions', ['id' => $candidat->id, 'projectId' => $project->id]) }}"
                                               class="text-[#0f1d57] hover:underline">
                                                Soumissions
                                            </a>
                                            <a href="{{ route('admin.candidats.show', $candidat->id) }}"
                                               class="text-gray-600 hover:underline">
                                                Fiche
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-gray-100">
                {{ $agreements->links() }}
            </div>
        @else
            <div class="p-12 text-center">
                <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 flex items-center justify-center mb-3">
                    <i class="ri-user-follow-line text-[#0f1d57] text-2xl"></i>
                </div>
                <p class="text-gray-700 font-semibold">Aucun candidat engagé trouvé</p>
                <p class="text-sm text-gray-500 mt-1">
                    Les candidats apparaîtront ici après avoir accepté les conditions d'un projet.
                </p>
            </div>
        @endif
    </div>
</div>
