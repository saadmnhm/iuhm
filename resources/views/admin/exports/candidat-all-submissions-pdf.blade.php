<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Soumissions — {{ trim($candidat->prenom . ' ' . $candidat->nom) }}</title>
    @include('admin.exports.partials.styles')
</head>
<body>
    @php
        $candidatName = trim(($candidat->prenom ?? '') . ' ' . ($candidat->nom ?? '')) ?: 'N/A';
        $cvClean = $candidat->cv_path
            ? ltrim(str_starts_with($candidat->cv_path, 'uploads/') ? substr($candidat->cv_path, 8) : $candidat->cv_path, '/')
            : null;
        $cinClean = $candidat->cin_document_path
            ? ltrim(str_starts_with($candidat->cin_document_path, 'uploads/') ? substr($candidat->cin_document_path, 8) : $candidat->cin_document_path, '/')
            : null;
    @endphp

    @include('admin.exports.partials.brand-header', [
        'title' => 'Dossier du bénéficiaire',
        'subtitle' => $candidatName,
    ])

    <table class="meta-table">
        <tr>
            <td class="meta-cell">
                <span class="meta-label">Nom complet</span>
                <span class="meta-value">{{ $candidatName }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Email</span>
                <span class="meta-value">{{ $candidat->email ?? 'N/A' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Téléphone</span>
                <span class="meta-value">{{ $candidat->phone ?? 'N/A' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">CIN</span>
                <span class="meta-value">{{ $candidat->cin ?? 'N/A' }}</span>
            </td>
        </tr>
        <tr>
            <td class="meta-cell">
                <span class="meta-label">Date de naissance</span>
                <span class="meta-value">{{ optional($candidat->date_naissance)->format('d/m/Y') ?? 'N/A' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Adresse</span>
                <span class="meta-value">{{ collect([$candidat->selected_city, $candidat->selected_prefecture])->filter()->join(', ') ?: ($candidat->address ?? 'N/A') }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">CV</span>
                <span class="meta-value">{{ $cvClean ? basename($cvClean) : 'Non fourni' }}</span>
            </td>
            <td class="meta-cell">
                <span class="meta-label">Copie CIN</span>
                <span class="meta-value">{{ $cinClean ? basename($cinClean) : 'Non fournie' }}</span>
            </td>
        </tr>
    </table>

    @forelse($submissions as $submission)
        @include('admin.exports.partials.submission-content', ['submission' => $submission])

        @if(! $loop->last)
            <div class="page-break"></div>
        @endif
    @empty
        <div class="section">
            <p class="empty-note">Aucune soumission complétée pour ce bénéficiaire.</p>
        </div>
    @endforelse
</body>
</html>
