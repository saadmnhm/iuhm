<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\UniqueConstraintViolationException;

class DynamicFormSubmission extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'dynamic_form_id', 'candidat_id', 'user_id', 'programe_id', 'project_submission_id', 'status', 'is_submitted', 'current_step',
        'submitted_at', 'reviewed_at', 'review_notes', 'reviewed_by', 'workflow_stages',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'workflow_stages' => 'array',
    ];

    /**
     * Find or create the submission for one form/candidate/project context.
     *
     * The database unique index also covers soft-deleted submissions, so a
     * plain updateOrCreate() would try to insert a duplicate row (or reuse a
     * submission from another project) and crash. Look up withTrashed() and
     * restore the row when needed.
     */
    public static function findOrCreateForContext(
        int $formId,
        int $candidatId,
        ?int $programeId,
        array $values = []
    ): self {
        $attributes = [
            'dynamic_form_id' => $formId,
            'candidat_id' => $candidatId,
            'programe_id' => $programeId,
        ];

        $find = function () use ($formId, $candidatId, $programeId): ?self {
            return static::withTrashed()
                ->where('dynamic_form_id', $formId)
                ->where('candidat_id', $candidatId)
                ->when(
                    $programeId === null,
                    fn ($query) => $query->whereNull('programe_id'),
                    fn ($query) => $query->where('programe_id', $programeId)
                )
                ->first();
        };

        $submission = $find();

        if (! $submission) {
            try {
                return static::create(array_merge($attributes, $values));
            } catch (UniqueConstraintViolationException $e) {
                $submission = $find();
                if (! $submission) {
                    throw $e;
                }
            }
        }

        if ($submission->trashed()) {
            $submission->restore();
        }

        $submission->fill($values)->save();

        return $submission;
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(DynamicForm::class, 'dynamic_form_id');
    }

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programe(): BelongsTo
    {
        return $this->belongsTo(ProjectsList::class, 'programe_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function ProjectsSubmission(): BelongsTo
    {
        return $this->belongsTo(ProjectsSubmission::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(DynamicFormAnswer::class);
    }

    public function tableAnswers(): HasMany
    {
        return $this->hasMany(DynamicFormTableAnswer::class);
    }

    public function isDraft(): bool
    {
        return $this->is_submitted == 0;
    }

    public function isSubmitted(): bool
    {
        return $this->is_submitted == 1;
    }

    public function canBeEdited(): bool
    {
        return $this->is_submitted == 0;
    }

    public function getAnswer(string $fieldKey): ?string
    {
        return $this->answers->where('field_key', $fieldKey)->first()?->value;
    }

    public function getTableData(string $tableKey): array
    {
        $rows = [];
        $tableAnswers = $this->tableAnswers->where('table_key', $tableKey);
        foreach ($tableAnswers as $answer) {
            $rows[$answer->row_index][$answer->column_key] = $answer->value;
        }
        ksort($rows);

        return $rows;
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'yellow',
            'submitted' => 'blue',
            'in_review' => 'purple',
            'approved' => 'green',
            'rejected' => 'red',
            default => 'gray',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Brouillon',
            'submitted' => 'Soumis',
            'in_review' => 'En révision',
            'approved' => 'Approuvé',
            'rejected' => 'Rejeté',
            default => $this->status,
        };
    }
}
