<div class="max-w-7xl mx-auto">

    {{-- Flash messages --}}
    @if (session()->has('success'))
        <div class="mb-4 flex items-center gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-800">
            <i class="ri-checkbox-circle-line text-xl"></i>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-4 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">
            <i class="ri-error-warning-line text-xl"></i>
            <span class="text-sm font-medium">{{ session('error') }}</span>
        </div>
    @endif

    @php
        $rankingStatusValue = $candidat->ranking_feedback_status ?? 'pending';
        $rankingBadge = match ($rankingStatusValue) {
            'good' => 'bg-green-100 text-green-800',
            'not_good' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-700',
        };
        $rankingLabel = match ($rankingStatusValue) {
            'good' => 'Good',
            'not_good' => 'Not good',
            default => 'Pending',
        };
    @endphp

    {{-- Profile header --}}
    <div class="mb-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="p-6">
            <div class="flex flex-col gap-5 border-b border-gray-200 pb-6 lg:flex-row lg:items-center">
                <div class="flex flex-1 items-center gap-5">
                    <div class="flex h-24 w-24 shrink-0 items-center justify-center overflow-hidden rounded-full bg-green-logo text-3xl font-semibold text-white">
                        @if ($candidat->profile_image)
                            <img src="{{ asset('uploads/'.$candidat->profile_image) }}"
                                 alt="{{ $candidat->nom }} {{ $candidat->prenom }}"
                                 class="h-full w-full object-cover">
                        @else
                            {{ strtoupper(substr($candidat->nom ?? '', 0, 1).substr($candidat->prenom ?? '', 0, 1)) }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-2xl font-semibold text-gray-900">{{ $candidat->nom }} {{ $candidat->prenom }}</h2>
                            @if ($candidat->is_active)
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Actif</span>
                            @else
                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">Inactif</span>
                            @endif
                        </div>
                        <p class="mt-1 text-gray-500">{{ $candidat->email }}</p>
                        <p class="mt-1 text-xs text-gray-400">
                            ID #{{ $candidat->id }}
                            @if ($candidat->matricule)
                                · Matricule {{ $candidat->matricule }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($canEdit)
                        <button type="button" wire:click="toggleStatus"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <i class="ri-toggle-line"></i>
                            {{ $candidat->is_active ? 'Désactiver' : 'Activer' }}
                        </button>
                    @endif

                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-slate-700 px-3 py-2 text-sm text-white hover:bg-slate-800">
                            Actions
                            <i class="ri-arrow-down-s-line"></i>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false"
                             class="absolute right-0 z-40 mt-2 w-72 rounded-lg border border-gray-200 bg-white p-2 shadow-lg">
                            @if ($canEdit)
                                <a href="{{ route('admin.candidats.edit', $candidat->id) }}"
                                   class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="ri-edit-line mr-1"></i> Éditer le candidat
                                </a>
                            @endif
                            <a href="{{ route('admin.candidat.submissions', $candidat->id) }}"
                               class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                <i class="ri-flow-chart mr-1"></i> Gérer les soumissions
                            </a>
                            @canmodule('all_submissions')
                                <a href="{{ route('admin.candidats.engages') }}"
                                   class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="ri-user-follow-line mr-1"></i> Candidats engagés / accès 1er formulaire
                                </a>
                            @endcanmodule
                            @if ($formationReview)
                                <a href="{{ route('admin.project.print.avis_formation', ['id' => $candidat->id, 'projectId' => $formationReview->programe_id]) }}"
                                   target="_blank"
                                   class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="ri-printer-line mr-1"></i> Imprimer l'avis de formation
                                </a>
                            @else
                                <form method="POST" action="{{ route('admin.candidats.formation-review', $candidat->id) }}">
                                    @csrf
                                    <button type="submit" @click="open = false"
                                            class="block w-full rounded px-3 py-2 text-left text-sm text-gray-700 hover:bg-gray-50">
                                        <i class="ri-feedback-line mr-1"></i> Faire remplir l'avis de formation
                                    </button>
                                </form>
                            @endif
                            @if ($canPrint)
                                <a href="{{ route('admin.candidats.print.fiche_inscription', $candidat->id) }}"
                                   target="_blank"
                                   class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="ri-printer-line mr-1"></i> Imprimer fiche de renseignement
                                </a>
                            @endif
                            @if ($canExport)
                                <a href="{{ route('admin.candidat.export-all', ['id' => $candidat->id]) }}"
                                   target="_blank"
                                   class="block rounded px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                    <i class="ri-file-pdf-line mr-1"></i> Exporter les formulaires (PDF)
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick info --}}
            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-xl bg-gray-50 p-4">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Genre</span>
                    <span class="text-base text-gray-900">{{ $candidat->gender ? ucfirst($candidat->gender) : 'N/A' }}</span>
                </div>
                <div class="rounded-xl bg-gray-50 p-4">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Téléphone</span>
                    <span class="text-base text-gray-900">{{ $candidat->phone ?? 'N/A' }}</span>
                </div>
                <div class="rounded-xl bg-gray-50 p-4">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Matricule</span>
                    <span class="text-base text-gray-900">{{ $candidat->matricule ?: '—' }}</span>
                </div>
                <div class="rounded-xl bg-gray-50 p-4">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Adresse</span>
                    <span class="text-base text-gray-900">{{ $candidat->address ?: 'N/A' }}</span>
                </div>
                <div class="rounded-xl bg-gray-50 p-4">
                    <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Inscrit le</span>
                    <span class="text-base text-gray-900">{{ $candidat->created_at?->format('d/m/Y') ?? '—' }}</span>
                </div>
                <div class="rounded-xl bg-gray-50 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-gray-500">Classement Formation (admin)</span>
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $rankingBadge }}">{{ $rankingLabel }}</span>
                        </div>
                        @if ($canEdit)
                            <button type="button" wire:click="openRankingModal"
                                    class="shrink-0 rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                Modifier
                            </button>
                        @endif
                    </div>
                    @if ($candidat->ranking_feedback_note)
                        <p class="mt-2 text-xs text-gray-600">{{ $candidat->ranking_feedback_note }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            {{-- Documents --}}
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">Documents du dossier</h3>
                    <p class="mt-0.5 text-xs text-gray-500">Pièces justificatives fournies lors de l'inscription.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-[#0f1d57] shadow-sm">
                                <i class="ri-file-text-line text-lg"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">CV</p>
                                <p class="text-xs text-gray-500">{{ $documents['cv'] ? 'Fichier fourni' : 'Non fourni' }}</p>
                            </div>
                        </div>
                        @if ($documents['cv'])
                            <a href="{{ $documents['cv'] }}" target="_blank"
                               class="rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-100">
                                Voir
                            </a>
                        @else
                            <span class="text-xs font-semibold text-amber-600">Manquant</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-gray-100 bg-gray-50 p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-[#0f1d57] shadow-sm">
                                <i class="ri-id-card-line text-lg"></i>
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-gray-800">Copie CIN</p>
                                <p class="text-xs text-gray-500">{{ $documents['cin'] ? 'Fichier fourni' : 'Non fourni' }}</p>
                            </div>
                        </div>
                        @if ($documents['cin'])
                            <a href="{{ $documents['cin'] }}" target="_blank"
                               class="rounded-full border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700 hover:bg-green-100">
                                Voir
                            </a>
                        @else
                            <span class="text-xs font-semibold text-amber-600">Manquant</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Project agreements / first form access --}}
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-6 py-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Projets engagés ({{ $projectAgreements->count() }})</h3>
                        <p class="mt-0.5 text-xs text-gray-500">Engagements signés et accès au premier formulaire.</p>
                    </div>
                    @canmodule('all_submissions')
                        <a href="{{ route('admin.candidats.engages') }}"
                           class="text-xs font-semibold text-[#0f1d57] hover:underline">
                            Gérer les accès
                        </a>
                    @endcanmodule
                </div>

                @if ($projectAgreements->count() > 0)
                    <div class="divide-y divide-gray-100">
                        @foreach ($projectAgreements as $agreement)
                            <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900">{{ $agreement['project_name'] }}</p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Conditions acceptées le
                                        {{ $agreement['agreed_at'] ? $agreement['agreed_at']->format('d/m/Y H:i') : '—' }}
                                    </p>
                                    @if ($agreement['project_idea'])
                                        <p class="mt-2 text-xs text-gray-600">
                                            <span class="font-semibold text-gray-700">Idée :</span>
                                            {{ \Illuminate\Support\Str::limit($agreement['project_idea'], 140) }}
                                        </p>
                                    @endif
                                    @if ($agreement['how_knew'])
                                        <p class="mt-1 text-xs text-gray-400">
                                            Source : {{ \Illuminate\Support\Str::limit($agreement['how_knew'], 90) }}
                                        </p>
                                    @endif
                                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs font-semibold">
                                        <a href="{{ route('admin.candidat.submissions', ['id' => $candidat->id, 'projectId' => $agreement['project_id']]) }}"
                                           class="text-[#0f1d57] hover:underline">
                                            Soumissions du projet
                                        </a>
                                        @if ($canPrint)
                                            <a href="{{ route('admin.project.print.agreement', ['id' => $candidat->id, 'projectId' => $agreement['project_id']]) }}"
                                               target="_blank"
                                               class="text-gray-600 hover:underline">
                                                Imprimer l'engagement
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="shrink-0 text-left sm:text-right">
                                    @if (! $positioningInterviewRequired)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-100 px-2.5 py-1 text-xs font-semibold text-blue-800">
                                            <i class="ri-information-line"></i> Étape désactivée
                                        </span>
                                        <p class="mt-1 text-xs text-blue-700">Accès direct au premier formulaire</p>
                                    @elseif ($agreement['first_form_allowed'])
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-800">
                                            <i class="ri-lock-unlock-line"></i> 1er formulaire autorisé
                                        </span>
                                        <p class="mt-1 text-xs text-green-700">
                                            Depuis le {{ $agreement['positioning_interview_validated_at']?->format('d/m/Y H:i') }}
                                        </p>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                            <i class="ri-lock-line"></i> 1er formulaire bloqué
                                        </span>
                                        <p class="mt-1 text-xs text-amber-700">En attente de validation</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-10 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100">
                            <i class="ri-folder-user-line text-xl text-[#0f1d57]"></i>
                        </div>
                        <p class="text-sm font-semibold text-gray-700">Aucun projet engagé</p>
                        <p class="mt-1 text-xs text-gray-500">Le candidat n'a pas encore accepté les conditions d'un projet.</p>
                    </div>
                @endif
            </div>

            {{-- Dynamic submissions --}}
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">Soumissions dynamiques ({{ $dynamicSubmissions->count() }})</h3>
                    @if ($canExport)
                        <a href="{{ route('admin.candidat.export-all', ['id' => $candidat->id]) }}"
                           target="_blank"
                           class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-[#0f1d57] hover:bg-slate-50">
                            <i class="ri-file-pdf-line"></i> Exporter tout en PDF
                        </a>
                    @endif
                </div>

                @if ($dynamicSubmissions->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Projet</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Formulaire</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Statut</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Ordre</th>
                                    <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Soumis le</th>
                                    <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">PDF</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach ($dynamicSubmissions as $sub)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-5 py-4 text-sm text-gray-800">{{ $sub['project_name'] }}</td>
                                        <td class="px-5 py-4 text-sm text-gray-800">{{ $sub['form_title'] }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap text-sm">
                                            <x-status-badge :status="$sub['status']" />
                                        </td>
                                        <td class="px-5 py-4 text-sm text-gray-500">{{ $sub['effective_order'] ?? 'Global' }}</td>
                                        <td class="px-5 py-4 whitespace-nowrap text-sm text-gray-500">
                                            {{ $sub['submitted_at'] ? \Carbon\Carbon::parse($sub['submitted_at'])->format('d/m/Y H:i') : '—' }}
                                        </td>
                                        <td class="px-5 py-4 whitespace-nowrap text-right text-sm">
                                            @if ($sub['export_url'] && $canExport)
                                                <a href="{{ $sub['export_url'] }}" target="_blank"
                                                   class="inline-flex items-center gap-1 rounded-full border border-slate-200 px-2.5 py-1 text-xs font-semibold text-[#0f1d57] hover:bg-slate-50">
                                                    <i class="ri-download-2-line"></i> PDF
                                                </a>
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-12 text-center">
                        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                            <i class="ri-file-list-3-line text-2xl text-[#0f1d57]"></i>
                        </div>
                        <p class="text-sm font-semibold text-gray-700">Aucune soumission</p>
                        <p class="mt-1 text-xs text-gray-500">Le candidat n'a encore rempli aucun formulaire.</p>
                    </div>
                @endif
            </div>

            {{-- Recent logs --}}
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-900">Historique candidat (logs)</h3>
                </div>
                <div class="max-h-96 space-y-3 overflow-y-auto p-4">
                    @forelse ($recentLogs as $log)
                        <div class="rounded-lg border border-gray-200 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-sm font-semibold text-gray-800">{{ $log->action }}</div>
                                <div class="text-xs text-gray-400">{{ $log->created_at?->format('d/m/Y H:i') }}</div>
                            </div>
                            <div class="mt-1 text-sm text-gray-600">{{ $log->description }}</div>
                            <div class="mt-1 text-xs text-gray-400">
                                Par : {{ $log->user?->name ?? 'Système' }} · IP : {{ $log->ip_address }}
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Aucun log trouvé pour ce candidat.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h4 class="font-semibold text-gray-900">Projets éligibles</h4>
                    <p class="mt-0.5 text-xs text-gray-500">Évaluation d'éligibilité du candidat par projet actif.</p>
                </div>
                <div class="max-h-[32rem] space-y-2 overflow-y-auto p-4">
                    @forelse ($eligibleProjects as $project)
                        <div class="rounded-lg border p-3 {{ $project['eligible'] ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50' }}">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-gray-800">{{ $project['project_name'] }}</p>
                                <span class="rounded px-2 py-0.5 text-xs {{ $project['eligible'] ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                    {{ $project['eligible'] ? 'Éligible' : 'Non éligible' }}
                                </span>
                            </div>
                            @if (! $project['eligible'] && ! empty($project['reasons']))
                                <ul class="mt-1 list-disc pl-4 text-xs text-gray-500">
                                    @foreach ($project['reasons'] as $reason)
                                        <li>{{ $reason }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">Aucun projet actif.</p>
                    @endforelse
                </div>
            </div>

            @if ($formationReviews && $formationReviews->count() > 0)
                <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
                    <div class="border-b border-gray-100 px-5 py-4">
                        <h4 class="font-semibold text-gray-900">Avis de formation</h4>
                    </div>
                    <div class="space-y-3 p-4">
                        @foreach ($formationReviews as $review)
                            <div class="rounded-lg border border-gray-100 bg-gray-50 p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-gray-800">{{ $review->project?->project_name ?? '—' }}</p>
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">
                                        {{ $review->formation_review_rating }}/5
                                    </span>
                                </div>
                                @if ($review->formation_review_feedback)
                                    <p class="mt-1 text-xs text-gray-600">{{ $review->formation_review_feedback }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Ranking modal --}}
    @if ($showRankingModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4"
             wire:click.self="$set('showRankingModal', false)">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative z-10 my-auto w-full max-w-lg max-h-[calc(100dvh-2rem)] overflow-y-auto rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h3 class="font-semibold text-gray-900">Classement formation (admin)</h3>
                    <button type="button" wire:click="$set('showRankingModal', false)" class="text-gray-400 hover:text-gray-600">
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label class="text-sm font-medium text-gray-700">Décision</label>
                        <select wire:model="rankingStatus" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <option value="pending">Pending</option>
                            <option value="good">Good</option>
                            <option value="not_good">Not good</option>
                        </select>
                        @error('rankingStatus') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700">Message / Note au candidat</label>
                        <textarea wire:model="rankingNote" rows="4"
                                  class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
                                  placeholder="Texte personnalisable..."></textarea>
                        @error('rankingNote') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-4">
                    <button type="button" wire:click="$set('showRankingModal', false)"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm">Annuler</button>
                    <button type="button" wire:click="saveRankingDecision"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">Enregistrer</button>
                </div>
            </div>
        </div>
    @endif

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h3 class="text-sm font-extrabold uppercase tracking-[0.16em] text-[#0f1d57]">Historique d'audit</h3>
        <div class="mt-2">
            <livewire:admin.audit.module-audit-history module="candidats" subject-type="App\Models\Candidat" :subject-id="$candidat->id" />
        </div>
    </div>
</div>
