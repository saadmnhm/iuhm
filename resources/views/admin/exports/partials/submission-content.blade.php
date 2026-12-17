@php
    $formatAnswerValue = function ($value) {
        if ($value === null) {
            return '—';
        }

        if (is_bool($value)) {
            return $value ? 'Oui' : 'Non';
        }

        if (is_array($value)) {
            $flat = collect($value)
                ->map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE))
                ->filter(fn ($item) => $item !== null && trim((string) $item) !== '' && $item !== 'null')
                ->values()
                ->all();

            return empty($flat) ? '—' : implode(', ', $flat);
        }

        $stringValue = trim((string) $value);
        if ($stringValue === '') {
            return '—';
        }

        $decoded = json_decode($stringValue, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $flat = collect($decoded)
                ->map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE))
                ->filter(fn ($item) => $item !== null && trim((string) $item) !== '' && $item !== 'null')
                ->values()
                ->all();

            return empty($flat) ? '—' : implode(', ', $flat);
        }

        return $stringValue;
    };

    $submissionAnswers = $submission->answers ?? collect();
    $answersByFieldId = $submissionAnswers->keyBy('dynamic_form_field_id');
    $answersByKey = $submissionAnswers->keyBy('field_key');
    $submissionTableAnswers = $submission->tableAnswers ?? collect();
    $submissionForm = $submission->form;
    $submissionCandidat = $submission->candidat;
    $submissionProject = $submission->programe;

    $statusLabels = [
        'draft' => 'Brouillon',
        'submitted' => 'Soumis',
        'in_review' => 'En révision',
        'approved' => 'Approuvé',
        'rejected' => 'Rejeté',
    ];

    $candidatName = trim(($submissionCandidat->prenom ?? '') . ' ' . ($submissionCandidat->nom ?? '')) ?: 'N/A';
@endphp

@include('admin.exports.partials.brand-header', [
    'title' => 'Formulaire — ' . ($submissionForm->title ?? 'Sans titre'),
    'subtitle' => 'Dossier de soumission du candidat',
])

<table class="meta-table">
    <tr>
        <td class="meta-cell">
            <span class="meta-label">Candidat</span>
            <span class="meta-value">{{ $candidatName }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">Programme</span>
            <span class="meta-value">{{ $submissionProject->project_name ?? 'N/A' }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">Statut</span>
            <span class="meta-value">{{ $statusLabels[$submission->status ?? ''] ?? ($submission->status ?? 'N/A') }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">Soumise le</span>
            <span class="meta-value">{{ optional($submission->submitted_at ?? $submission->created_at)->format('d/m/Y H:i') ?? 'N/A' }}</span>
        </td>
    </tr>
    <tr>
        <td class="meta-cell">
            <span class="meta-label">Email</span>
            <span class="meta-value">{{ $submissionCandidat->email ?? 'N/A' }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">Téléphone</span>
            <span class="meta-value">{{ $submissionCandidat->phone ?? 'N/A' }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">CIN</span>
            <span class="meta-value">{{ $submissionCandidat->cin ?? 'N/A' }}</span>
        </td>
        <td class="meta-cell">
            <span class="meta-label">Soumission</span>
            <span class="meta-value">#{{ $submission->id }}</span>
        </td>
    </tr>
</table>

@if($submissionForm && $submissionForm->steps && $submissionForm->steps->isNotEmpty())
    @foreach($submissionForm->steps->sortBy('step_number') as $step)
        <div class="section">
            <div class="section-title">{{ $step->step_number }}. {{ $step->title }}</div>

            @php
                $hasStepContent = false;
            @endphp

            @foreach($step->fields as $field)
                @continue(in_array($field->type, ['heading', 'paragraph'], true))
                @php
                    $answer = $answersByFieldId->get($field->id) ?? $answersByKey->get($field->field_key);
                    $hasStepContent = true;
                @endphp
                <div class="qa">
                    <div class="q">{{ $field->label }}</div>
                    <div class="a">{{ $formatAnswerValue($answer?->value) }}</div>
                </div>
            @endforeach

            @foreach($step->tables as $table)
                @php
                    $tableRows = $submissionTableAnswers->where('table_key', $table->table_key);
                @endphp
                @if($tableRows->isNotEmpty())
                    @php $hasStepContent = true; @endphp
                    <div class="table-block">
                        <div class="table-title">{{ $table->title }}</div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>{{ $table->row_header ?: 'Ligne' }}</th>
                                    @foreach($table->columns as $column)
                                        <th>{{ $column->header }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tableRows->groupBy('row_index')->sortKeys() as $rowIndex => $columns)
                                    @php
                                        $rowModel = $table->fixedRows->values()->get((int) $rowIndex);
                                        $rowLabel = $rowModel?->label ?? ('Ligne ' . ((int) $rowIndex + 1));
                                    @endphp
                                    <tr>
                                        <td>{{ $rowLabel }}</td>
                                        @foreach($table->columns as $column)
                                            @php
                                                $cell = $columns->firstWhere('column_key', $column->column_key);
                                            @endphp
                                            <td>{{ $formatAnswerValue($cell?->value) }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endforeach

            @if(! $hasStepContent)
                <p class="empty-note">Aucune réponse enregistrée pour cette étape.</p>
            @endif
        </div>
    @endforeach
@else
    <div class="section">
        <div class="section-title">Réponses</div>
        @forelse($submissionAnswers as $answer)
            <div class="qa">
                <div class="q">{{ $answer->field->label ?? $answer->field_key ?? 'Question' }}</div>
                <div class="a">{{ $formatAnswerValue($answer->value) }}</div>
            </div>
        @empty
            <p class="empty-note">Aucune réponse enregistrée pour cette soumission.</p>
        @endforelse
    </div>
@endif

@if($submission->review_notes)
    <div class="section">
        <div class="section-title">Commentaire de l'équipe</div>
        <div class="a">{{ $submission->review_notes }}</div>
    </div>
@endif

<p class="footer-note">Document généré le {{ now()->format('d/m/Y à H:i') }} — IUHM</p>
