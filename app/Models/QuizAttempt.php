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
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $quiz_id
 * @property int $user_id
 * @property int $total_questions
 * @property int $correct_answers
 * @property-read float $score_percentage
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
        $bestPerQuiz = DB::table('quiz_attempts as qa')
            ->selectRaw('qa.quiz_id, MAX(qa.score_percentage) AS best_score')
            ->where('qa.user_id', $userId)
            ->groupBy('qa.quiz_id');

        if ($studyPlanId !== null) {
            $bestPerQuiz
                ->join('quizzes as q', 'q.id', '=', 'qa.quiz_id')
                ->join('study_plan_items as spi', 'spi.id', '=', 'q.study_plan_item_id')
                ->where('spi.study_plan_id', $studyPlanId);
        }

        $average = DB::query()
            ->fromSub($bestPerQuiz, 'best_scores')
            ->avg('best_score');

        return $average !== null ? round((float) $average, $precision) : null;
    }
}
