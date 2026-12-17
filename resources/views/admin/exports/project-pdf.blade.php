<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Programme — {{ $project->project_name }}</title>
    @include('admin.exports.partials.styles')
</head>
<body>
    @php
        $formatList = function ($value) {
            if (is_array($value)) {
                $items = collect($value)->map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE))->filter()->values();
                return $items->isEmpty() ? '—' : $items->implode(', ');
            }

            $str = trim((string) $value);
            if ($str === '') {
                return '—';
            }

            $decoded = json_decode($str, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return collect($decoded)->map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE))->filter()->implode(', ') ?: '—';
            }

            return $str;
        };

        $reviewStatusLabels = [
            'pending' => 'En attente',
            'in_review' => 'En révision',
            'approved' => 'Approuvé',
            'rejected' => 'Rejeté',
        ];
    @endphp

    @include('admin.exports.partials.brand-header', [
        'title' => 'Fiche du programme',
        'subtitle' => $project->project_name,
    ])

    <table class="meta-table">
        <tr>
            <td class="meta-cell">
                <span class="meta-label">Programme</span>
                <span class="meta-value">{{ $project->project_name ?? 'N/A' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Statut</span>
                <span class="meta-value">{{ $project->is_active ? 'Actif' : 'Inactif' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Date de création</span>
                <span class="meta-value">{{ optional($project->created_at)->format('d/m/Y') ?? 'N/A' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Formulaires rattachés</span>
                <span class="meta-value">{{ $project->formulaires->count() }}</span>
            </td>
        </tr>
        <tr>
            <td class="meta-cell">
                <span class="meta-label">Tranche d'âge</span>
                <span class="meta-value">
                    {{ ($project->min_age ?? null) !== null || ($project->max_age ?? null) !== null
                        ? (($project->min_age ?? '—') . ' à ' . ($project->max_age ?? '—') . ' ans')
                        : 'N/A' }}
                </span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Types de candidature</span>
                <span class="meta-value">{{ $formatList($project->candidature_types ?? null) }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Candidats inscrits</span>
                <span class="meta-value">{{ $projectSubmissions->count() }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Soumissions de formulaires</span>
                <span class="meta-value">{{ $formSubmissionsCount }}</span>
            </td>
        </tr>
    </table>

    <div class="section">
        <div class="section-title">Présentation du programme</div>
        <div class="qa">
            <div class="q">Description</div>
            <div class="a">{{ $formatList($project->description ?? null) }}</div>
        </div>
        <div class="qa">
            <div class="q">Critères d'éligibilité</div>
            <div class="a">{{ $formatList($project->eligibility_criteria ?? null) }}</div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Formulaires rattachés</div>
        @if($project->formulaires->isEmpty())
            <p class="empty-note">Aucun formulaire rattaché à ce programme.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 45px;">Ordre</th>
                        <th>Titre</th>
                        <th style="width: 80px;">Requis</th>
                        <th style="width: 90px;">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($project->formulaires->sortBy(fn ($form) => $form->pivot->order ?? 0) as $form)
                        <tr>
                            <td>{{ $form->pivot->order ?? '—' }}</td>
                            <td>{{ $form->title }}</td>
                            <td>{{ $form->pivot->is_required ? 'Oui' : 'Non' }}</td>
                            <td>{{ $form->pivot->status ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="section">
        <div class="section-title">Candidats du programme</div>
        @if($projectSubmissions->isEmpty())
            <p class="empty-note">Aucun candidat inscrit pour le moment.</p>
        @else
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th style="width: 80px;">Statut</th>
                        <th style="width: 85px;">Dernière activité</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($projectSubmissions as $projectSubmission)
                        @php $subCandidat = $projectSubmission->candidat; @endphp
                        <tr>
                            <td>{{ trim(($subCandidat->prenom ?? '') . ' ' . ($subCandidat->nom ?? '')) ?: 'N/A' }}</td>
                            <td>{{ $subCandidat->email ?? 'N/A' }}</td>
                            <td>{{ $subCandidat->phone ?? 'N/A' }}</td>
                            <td>{{ $reviewStatusLabels[$projectSubmission->review_status ?? ''] ?? ($projectSubmission->review_status ?? '—') }}</td>
                            <td>{{ optional($projectSubmission->last_activity ?? $projectSubmission->updated_at)->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <p class="footer-note">Document généré le {{ now()->format('d/m/Y à H:i') }} — IUHM</p>
</body>
</html>
