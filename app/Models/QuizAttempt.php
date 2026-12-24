<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\QuizAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $user_id
 * @property int $total_questions
 * @property int $correct_answers
 * @property float $score_percentage
 * @property bool $passed
 * @property list<array<string, mixed>>|null $answers
 * @property CarbonImmutable $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'quiz_id',
    'user_id',
    'total_questions',
    'correct_answers',
    'score_percentage',
    'passed',
    'answers',
    'completed_at',
])]
class QuizAttempt extends Model
{
    /** @use HasFactory<QuizAttemptFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quiz_id' => 'integer',
            'user_id' => 'integer',
            'total_questions' => 'integer',
            'correct_answers' => 'integer',
            'score_percentage' => 'float',
            'passed' => 'boolean',
            'answers' => 'array',
            'completed_at' => 'immutable_datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<QuizAttempt>  $query
     */
    #[Scope]
    protected function passed(Builder $query): void
    {
        $query->where('passed', true);
    }

    public static function averageBestScoreForUser(int $userId, ?int $studyPlanId = null, int $precision = 2): ?float
    {
        $query = self::query()
            ->selectRaw('quiz_id, MAX(score_percentage) as best_score')
            ->where('user_id', $userId);

        if ($studyPlanId !== null) {
            $query->whereHas('quiz.studyPlanItem', static fn (Builder $q): Builder => $q->where('study_plan_id', $studyPlanId));
        }

        $bestScoresByQuiz = $query
            ->groupBy('quiz_id')
            ->pluck('best_score')
            ->all();

        if ($bestScoresByQuiz === []) {
            return null;
        }

        $numericScores = array_map(static fn (mixed $value): float => (float) $value, $bestScoresByQuiz);

        return round(array_sum($numericScores) / count($numericScores), $precision);
    }
}
