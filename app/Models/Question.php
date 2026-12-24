<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuestionType;
use Carbon\CarbonImmutable;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $position
 * @property QuestionType $type
 * @property string $prompt
 * @property string|null $correct_answer
 * @property string|null $explanation
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'quiz_id',
    'position',
    'type',
    'prompt',
    'correct_answer',
    'explanation',
])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quiz_id' => 'integer',
            'position' => 'integer',
            'type' => QuestionType::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return HasMany<QuestionOption, $this>
     */
    public function questionOptions(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    /**
     * @return HasOne<QuestionOption, $this>
     */
    public function correctOption(): HasOne
    {
        return $this->hasOne(QuestionOption::class)->where('is_correct', true);
    }

    /**
     * @return HasMany<QuestionReport, $this>
     */
    public function reports(): HasMany
    {
        return $this->hasMany(QuestionReport::class);
    }

    /**
     * @return list<string>|null
     */
    public function optionLabels(): ?array
    {
        if (! $this->isMultipleChoice()) {
            return null;
        }

        return $this->questionOptions
            ->pluck('label')
            ->map(static fn (mixed $label): string => (string) $label)
            ->values()
            ->all();
    }

    public function resolvedCorrectAnswer(): string
    {
        if ($this->isMultipleChoice()) {
            $correct = $this->questionOptions->firstWhere('is_correct', true);

            return $correct !== null ? $correct->label : (string) ($this->correct_answer ?? '');
        }

        return (string) ($this->correct_answer ?? '');
    }

    public function isMultipleChoice(): bool
    {
        return $this->type === QuestionType::MultipleChoice;
    }

    public function isOpenEnded(): bool
    {
        return $this->type === QuestionType::OpenEnded;
    }
}
