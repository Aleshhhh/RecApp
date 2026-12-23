<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\QuizGeneratorInterface;
use App\Enums\StudyItemStatus;
use App\Models\Material;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StudyPlanService
{
    public function __construct(
        private readonly QuizGeneratorInterface $quizGenerator,
    ) {}

    /**
     * Atomically create a StudyPlan, ordered StudyPlanItems, optional Quizzes/Questions,
     * and the author's initial sequential unlock progress state (RNF-5.3).
     *
     * @param  array{
     *     course_id: int|string,
     *     title: string,
     *     description?: string|null,
     *     spaced_retrieval_enabled?: bool|int|string,
     *     is_public?: bool|int|string,
     *     items: list<array{
     *         material_id: int|string,
     *         title?: string|null,
     *         notes?: string|null,
     *         quiz?: array<string, mixed>|null
     *     }>
     * }  $data
     */
    public function create(User $author, array $data): StudyPlan
    {
        $courseId = (int) $data['course_id'];

        return DB::transaction(function () use ($author, $courseId, $data): StudyPlan {
            $plan = StudyPlan::query()->create([
                'course_id' => $courseId,
                'author_id' => $author->id,
                'title' => trim($data['title']),
                'description' => isset($data['description']) && trim($data['description']) !== ''
                    ? trim($data['description'])
                    : null,
                'spaced_retrieval_enabled' => array_key_exists('spaced_retrieval_enabled', $data)
                    ? (bool) $data['spaced_retrieval_enabled']
                    : true,
                'is_public' => array_key_exists('is_public', $data)
                    ? (bool) $data['is_public']
                    : true,
            ]);

            $createdItems = [];

            foreach ($data['items'] as $index => $itemData) {
                $material = Material::query()->findOrFail((int) $itemData['material_id']);

                if ($material->course_id !== $courseId) {
                    throw new InvalidArgumentException(
                        sprintf('Il materiale #%d non appartiene al corso #%d.', $material->id, $courseId)
                    );
                }

                $item = StudyPlanItem::query()->create([
                    'study_plan_id' => $plan->id,
                    'material_id' => $material->id,
                    'position' => $index + 1,
                    'title' => isset($itemData['title']) && trim($itemData['title']) !== ''
                        ? trim($itemData['title'])
                        : $material->title,
                    'notes' => isset($itemData['notes']) && trim($itemData['notes']) !== ''
                        ? trim($itemData['notes'])
                        : null,
                ]);

                if (isset($itemData['quiz'])) {
                    $this->createQuizForItem($item, $itemData['quiz']);
                }

                $createdItems[] = $item;
            }

            $this->initializeProgressForItems($author, $plan, $createdItems);

            return $plan->fresh(['course', 'items.material', 'items.quiz.questions']) ?? $plan;
        });
    }

    /**
     * Atomically clone a public StudyPlan (including items, quizzes, questions) for another student.
     */
    public function clonePlan(User $student, StudyPlan $source): StudyPlan
    {
        return DB::transaction(function () use ($student, $source): StudyPlan {
            $source->loadMissing(['items.quiz.questions']);

            $clonedPlan = StudyPlan::query()->create([
                'course_id' => $source->course_id,
                'author_id' => $student->id,
                'source_study_plan_id' => $source->source_study_plan_id ?? $source->id,
                'title' => $source->title,
                'description' => $source->description,
                'spaced_retrieval_enabled' => $source->spaced_retrieval_enabled,
                'is_public' => false,
            ]);

            $clonedItems = [];

            foreach ($source->items as $sourceItem) {
                $clonedItem = StudyPlanItem::query()->create([
                    'study_plan_id' => $clonedPlan->id,
                    'material_id' => $sourceItem->material_id,
                    'position' => $sourceItem->position,
                    'title' => $sourceItem->title,
                    'notes' => $sourceItem->notes,
                ]);

                if ($sourceItem->quiz !== null) {
                    $clonedQuiz = Quiz::query()->create([
                        'study_plan_item_id' => $clonedItem->id,
                        'title' => $sourceItem->quiz->title,
                        'description' => $sourceItem->quiz->description,
                        'pass_threshold_percent' => $sourceItem->quiz->pass_threshold_percent,
                    ]);

                    foreach ($sourceItem->quiz->questions as $sourceQuestion) {
                        Question::query()->create([
                            'quiz_id' => $clonedQuiz->id,
                            'position' => $sourceQuestion->position,
                            'type' => $sourceQuestion->type,
                            'prompt' => $sourceQuestion->prompt,
                            'options' => $sourceQuestion->options,
                            'correct_answer' => $sourceQuestion->correct_answer,
                            'explanation' => $sourceQuestion->explanation,
                        ]);
                    }
                }

                $clonedItems[] = $clonedItem;
            }

            $this->initializeProgressForItems($student, $clonedPlan, $clonedItems);

            return $clonedPlan->fresh(['course', 'items.material', 'items.quiz.questions']) ?? $clonedPlan;
        });
    }

    /**
     * Idempotently initialize a student's progress on a StudyPlan (item 1 unlocked, remaining items locked).
     */
    public function startProgress(User $student, StudyPlan $plan): StudyPlanProgress
    {
        return DB::transaction(function () use ($student, $plan): StudyPlanProgress {
            $existing = StudyPlanProgress::query()
                ->where('study_plan_id', $plan->id)
                ->where('user_id', $student->id)
                ->first();

            if ($existing !== null) {
                return $existing->load('itemStates');
            }

            $items = $plan->items()->orderBy('position')->get()->all();

            return $this->initializeProgressForItems($student, $plan, $items);
        });
    }

    /**
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     spaced_retrieval_enabled?: bool|int|string,
     *     is_public?: bool|int|string
     * }  $data
     */
    public function update(StudyPlan $plan, array $data): StudyPlan
    {
        $plan->update([
            'title' => trim($data['title']),
            'description' => array_key_exists('description', $data) && $data['description'] !== null && trim($data['description']) !== ''
                ? trim($data['description'])
                : null,
            'spaced_retrieval_enabled' => array_key_exists('spaced_retrieval_enabled', $data)
                ? (bool) $data['spaced_retrieval_enabled']
                : $plan->spaced_retrieval_enabled,
            'is_public' => array_key_exists('is_public', $data)
                ? (bool) $data['is_public']
                : $plan->is_public,
        ]);

        return $plan->fresh() ?? $plan;
    }

    public function delete(StudyPlan $plan): void
    {
        $plan->delete();
    }

    /**
     * @param  array<string, mixed>  $quizData
     */
    private function createQuizForItem(StudyPlanItem $item, array $quizData): Quiz
    {
        $normalizedQuestions = $this->quizGenerator->generate($quizData);

        $quizTitle = isset($quizData['title']) && is_string($quizData['title']) && trim($quizData['title']) !== ''
            ? trim($quizData['title'])
            : sprintf('Quiz: %s', $item->title ?? 'Verifica');

        $quizDescription = isset($quizData['description']) && is_string($quizData['description']) && trim($quizData['description']) !== ''
            ? trim($quizData['description'])
            : null;

        $passThreshold = isset($quizData['pass_threshold_percent']) && is_numeric($quizData['pass_threshold_percent'])
            ? (float) $quizData['pass_threshold_percent']
            : null;

        $quiz = Quiz::query()->create([
            'study_plan_item_id' => $item->id,
            'title' => $quizTitle,
            'description' => $quizDescription,
            'pass_threshold_percent' => $passThreshold,
        ]);

        foreach ($normalizedQuestions as $questionIndex => $questionData) {
            Question::query()->create([
                'quiz_id' => $quiz->id,
                'position' => $questionIndex + 1,
                'type' => $questionData['type'],
                'prompt' => $questionData['prompt'],
                'options' => $questionData['options'],
                'correct_answer' => $questionData['correct_answer'],
                'explanation' => $questionData['explanation'],
            ]);
        }

        return $quiz;
    }

    /**
     * @param  list<StudyPlanItem>  $items
     */
    private function initializeProgressForItems(User $student, StudyPlan $plan, array $items): StudyPlanProgress
    {
        $now = now();

        $progress = StudyPlanProgress::query()->create([
            'study_plan_id' => $plan->id,
            'user_id' => $student->id,
            'completion_percentage' => 0.0,
            'average_quiz_score' => null,
            'started_at' => $now,
            'last_activity_at' => $now,
        ]);

        foreach ($items as $index => $item) {
            $isFirst = $index === 0;

            StudyPlanItemState::query()->create([
                'study_plan_progress_id' => $progress->id,
                'study_plan_item_id' => $item->id,
                'status' => $isFirst ? StudyItemStatus::Unlocked : StudyItemStatus::Locked,
                'last_page_viewed' => 0,
                'consecutive_quiz_passes' => 0,
                'unlocked_at' => $isFirst ? $now : null,
            ]);
        }

        return $progress->load('itemStates');
    }
}
