<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\QuizGeneratorInterface;
use App\Enums\FileFormat;
use App\Enums\QuestionType;
use App\Enums\StudyItemStatus;
use App\Models\Course;
use App\Models\Material;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Quiz;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class StudyPlanService
{
    public function __construct(
        private readonly QuizGeneratorInterface $quizGenerator,
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    /**
     * Same rule as StudyPlanPolicy::view: the ones the user is studying first, then the newest.
     *
     * @return LengthAwarePaginator<int, StudyPlan>
     */
    public function openablePlans(User $user, int $perPage = 12): LengthAwarePaginator
    {
        $own = static fn ($progresses) => $progresses->where('user_id', $user->id);

        $query = StudyPlan::query()
            ->openableBy($user)
            ->with(['course.archive', 'author', 'progresses' => $own])
            ->withCount('items')
            ->withMax(['progresses as last_studied_at' => $own], 'updated_at')
            ->orderByRaw('last_studied_at desc nulls last')
            ->latest();

        if (! $user->isAdmin()) {
            $enrolledIds = $this->enrollmentChecker->enrolledCourseIds($user->id);
            $query->where(static function (Builder $reachable) use ($user, $enrolledIds): void {
                $reachable->whereIn('course_id', $enrolledIds)->orWhere('author_id', $user->id);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Only the PDFs: a plan is read page by page inside the site (ADR-024).
     *
     * @return Collection<int, Course>
     */
    public function coursesWithMaterialsForAuthor(User $user): Collection
    {
        $query = Course::query()
            ->active()
            ->notArchived()
            ->with(['materials' => static fn ($q) => $q->whereRelation('storedFile', 'format', FileFormat::Pdf)->orderBy('title')])
            ->orderBy('name');

        if (! $user->isAdmin()) {
            $enrolledIds = $this->enrollmentChecker->enrolledCourseIds($user->id);
            $query->whereIn('id', $enrolledIds);
        }

        return $query->get();
    }

    /**
     * The courses that accept a new material from this student: the plans page uploads too.
     *
     * @return Collection<int, Course>
     */
    public function uploadableCourses(User $user): Collection
    {
        return Course::accessibleFor($user, $this->enrollmentChecker, includeArchived: false);
    }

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
        $course = Course::query()->with('archive')->find($courseId);

        if ($course !== null && $course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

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

            $materialIds = array_values(array_unique(array_map(
                static fn (array $itemData): int => (int) $itemData['material_id'],
                $data['items'],
            )));
            $materialsById = Material::query()->whereIn('id', $materialIds)->get()->keyBy('id');

            $createdItems = [];

            foreach ($data['items'] as $index => $itemData) {
                $materialId = (int) $itemData['material_id'];
                /** @var Material|null $material */
                $material = $materialsById->get($materialId);

                if ($material === null) {
                    throw new InvalidArgumentException(sprintf('Materiale #%d non trovato.', $materialId));
                }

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

            return $plan;
        });
    }

    /**
     * Atomically clone a public StudyPlan (including items, quizzes, questions & options) for another student.
     */
    public function clonePlan(User $student, StudyPlan $source): StudyPlan
    {
        return DB::transaction(function () use ($student, $source): StudyPlan {
            $source->loadMissing(['items.quiz.questions.questionOptions']);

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
            $now = now();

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
                        $clonedQuestion = Question::query()->create([
                            'quiz_id' => $clonedQuiz->id,
                            'position' => $sourceQuestion->position,
                            'type' => $sourceQuestion->type,
                            'prompt' => $sourceQuestion->prompt,
                            'correct_answer' => $sourceQuestion->correct_answer,
                            'explanation' => $sourceQuestion->explanation,
                        ]);

                        if ($sourceQuestion->questionOptions->isNotEmpty()) {
                            $optionRows = [];
                            foreach ($sourceQuestion->questionOptions as $sourceOption) {
                                $optionRows[] = [
                                    'question_id' => $clonedQuestion->id,
                                    'position' => $sourceOption->position,
                                    'label' => $sourceOption->label,
                                    'is_correct' => $sourceOption->is_correct,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                            }
                            QuestionOption::query()->insert($optionRows);
                        }
                    }
                }

                $clonedItems[] = $clonedItem;
            }

            $this->initializeProgressForItems($student, $clonedPlan, $clonedItems);

            return $clonedPlan;
        });
    }

    /**
     * Idempotently initialize a student's progress on a StudyPlan (item 1 unlocked, remaining items locked).
     */
    public function startProgress(User $student, StudyPlan $plan, bool $withStates = true): StudyPlanProgress
    {
        return DB::transaction(function () use ($student, $plan, $withStates): StudyPlanProgress {
            $existing = StudyPlanProgress::query()
                ->where('study_plan_id', $plan->id)
                ->where('user_id', $student->id)
                ->first();

            if ($existing !== null) {
                return $withStates ? $existing->load('itemStates') : $existing;
            }

            $items = $plan->items()->orderBy('position')->get()->all();

            return $this->initializeProgressForItems($student, $plan, $items, $withStates);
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
        DB::transaction(static fn (): ?bool => $plan->delete());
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

        $now = now();
        foreach ($normalizedQuestions as $questionIndex => $questionData) {
            $isMultipleChoice = $questionData['type'] === QuestionType::MultipleChoice;

            $question = Question::query()->create([
                'quiz_id' => $quiz->id,
                'position' => $questionIndex + 1,
                'type' => $questionData['type'],
                'prompt' => $questionData['prompt'],
                'correct_answer' => $isMultipleChoice ? null : $questionData['correct_answer'],
                'explanation' => $questionData['explanation'],
            ]);

            if ($isMultipleChoice && is_array($questionData['options'])) {
                $optionRows = [];
                foreach ($questionData['options'] as $optIndex => $label) {
                    $optionRows[] = [
                        'question_id' => $question->id,
                        'position' => $optIndex + 1,
                        'label' => $label,
                        'is_correct' => $label === $questionData['correct_answer'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if ($optionRows !== []) {
                    QuestionOption::query()->insert($optionRows);
                }
            }
        }

        return $quiz;
    }

    /**
     * @param  list<StudyPlanItem>  $items
     */
    private function initializeProgressForItems(User $student, StudyPlan $plan, array $items, bool $withStates = true): StudyPlanProgress
    {
        $now = now();

        // Two tabs opening the plan for the first time get here together: the second one reuses the first row.
        $progress = StudyPlanProgress::query()->createOrFirst(
            ['study_plan_id' => $plan->id, 'user_id' => $student->id],
            [
                'completion_percentage' => 0.0,
                'average_quiz_score' => null,
                'started_at' => $now,
                'last_activity_at' => $now,
            ],
        );

        if ($progress->wasRecentlyCreated && $items !== []) {
            $stateRows = [];
            foreach ($items as $index => $item) {
                $isFirst = $index === 0;
                $stateRows[] = [
                    'study_plan_progress_id' => $progress->id,
                    'study_plan_item_id' => $item->id,
                    'status' => $isFirst ? StudyItemStatus::Unlocked->value : StudyItemStatus::Locked->value,
                    'last_page_viewed' => 0,
                    'consecutive_quiz_passes' => 0,
                    'unlocked_at' => $isFirst ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            StudyPlanItemState::query()->insert($stateRows);
        }

        return $withStates ? $progress->load('itemStates') : $progress;
    }
}
