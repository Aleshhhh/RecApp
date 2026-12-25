<?php

declare(strict_types=1);

use App\Enums\FileFormat;
use App\Enums\GamificationEventType;
use App\Enums\StudyItemStatus;
use App\Models\Badge;
use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\DailyMission;
use App\Models\DailyMissionTemplate;
use App\Models\DegreeProgram;
use App\Models\GamificationTransaction;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionReport;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Reply;
use App\Models\StoredFile;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\Tag;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

test('zero Schema::table additive migrations exist after A1 consolidation', function (): void {
    $violations = [];

    foreach (File::files(database_path('migrations')) as $file) {
        $content = File::get($file->getPathname());
        if (str_contains($content, 'Schema::table(')) {
            $violations[] = $file->getFilename();
        }
    }

    expect($violations)->toBe([]);
});

test('stored_files omits mime_type column in 3NF and derives it from FileFormat accessor', function (): void {
    expect(Schema::hasColumn('stored_files', 'mime_type'))->toBeFalse();

    $file = StoredFile::factory()->format(FileFormat::Pdf)->create();
    expect($file->mime_type)->toBe('application/pdf');
    expect($file->toDto()->mimeType)->toBe('application/pdf');
});

test('student_profiles enforces foreign key constraint to degree_programs', function (): void {
    $user = User::factory()->create();

    expect(fn () => StudentProfile::query()->create([
        'user_id' => $user->id,
        'degree_program_id' => 999999,
    ]))->toThrow(QueryException::class);
});

test('replies partial unique index prevents two correct replies in the same thread', function (): void {
    $thread = Thread::factory()->create();
    Reply::factory()->correct()->create(['thread_id' => $thread->id]);

    expect(fn () => Reply::factory()->correct()->create(['thread_id' => $thread->id]))
        ->toThrow(QueryException::class);
});

test('question_options partial unique index prevents two correct options for the same question', function (): void {
    $question = Question::factory()->openEnded()->create();
    QuestionOption::factory()->correct()->create(['question_id' => $question->id, 'position' => 1]);

    expect(fn () => QuestionOption::factory()->correct()->create(['question_id' => $question->id, 'position' => 2]))
        ->toThrow(QueryException::class);
});

test('quiz_attempts computes score_percentage as generated stored column and rejects invalid counts', function (): void {
    $quiz = Quiz::factory()->create();
    $user = User::factory()->create();

    $attempt = QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'total_questions' => 8,
        'correct_answers' => 6,
        'passed' => true,
    ]);

    expect($attempt->fresh()?->score_percentage)->toBe(75.0);

    expect(fn () => QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $user->id,
        'total_questions' => 4,
        'correct_answers' => 5,
        'passed' => true,
    ]))->toThrow(QueryException::class);
});

test('PostgreSQL views return accurate leaderboard, progress stats, and stored file reference data', function (): void {
    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create(['degree_program_id' => $program->id]);

    $alice = User::factory()->create(['name' => 'Alice Rossi', 'total_points' => 300]);
    $bob = User::factory()->create(['name' => 'Bob Verdi', 'total_points' => 200]);

    $badge = Badge::factory()->create(['points' => 50]);
    UserBadge::factory()->create(['user_id' => $alice->id, 'badge_id' => $badge->id, 'points_awarded' => 50]);
    UserEventCounter::factory()->create([
        'user_id' => $alice->id,
        'event_type' => GamificationEventType::FileCompleted,
        'count' => 3,
    ]);

    // 1. v_user_leaderboard
    $leaderboardRows = DB::table('v_user_leaderboard')->orderBy('rank')->get();
    expect($leaderboardRows)->toHaveCount(2)
        ->and((int) $leaderboardRows[0]->user_id)->toBe($alice->id)
        ->and((int) $leaderboardRows[0]->rank)->toBe(1)
        ->and((int) $leaderboardRows[0]->badges_count)->toBe(1)
        ->and((int) $leaderboardRows[0]->completed_files)->toBe(3)
        ->and((int) $leaderboardRows[0]->level)->toBe(2)
        ->and((int) $leaderboardRows[1]->user_id)->toBe($bob->id)
        ->and((int) $leaderboardRows[1]->rank)->toBe(2);

    // 2. v_study_plan_family_leaderboard + v_study_plan_progress_stats
    $material = Material::factory()->create(['course_id' => $course->id, 'author_id' => $alice->id]);
    $rootPlan = StudyPlan::factory()->create(['course_id' => $course->id, 'author_id' => $alice->id]);
    $clonePlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $bob->id,
        'source_study_plan_id' => $rootPlan->id,
    ]);

    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $rootPlan->id, 'material_id' => $material->id, 'position' => 1]);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $rootPlan->id, 'material_id' => $material->id, 'position' => 2]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item1->id]);

    $aliceProgress = StudyPlanProgress::factory()->create([
        'study_plan_id' => $rootPlan->id,
        'user_id' => $alice->id,
        'completion_percentage' => 50.0,
        'average_quiz_score' => 75.0,
    ]);
    StudyPlanItemState::factory()->create([
        'study_plan_progress_id' => $aliceProgress->id,
        'study_plan_item_id' => $item1->id,
        'status' => StudyItemStatus::Completed,
    ]);
    StudyPlanItemState::factory()->create([
        'study_plan_progress_id' => $aliceProgress->id,
        'study_plan_item_id' => $item2->id,
        'status' => StudyItemStatus::Unlocked,
    ]);
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $alice->id,
        'total_questions' => 4,
        'correct_answers' => 3,
        'passed' => true,
    ]);

    StudyPlanProgress::factory()->create([
        'study_plan_id' => $clonePlan->id,
        'user_id' => $bob->id,
        'completion_percentage' => 100.0,
        'average_quiz_score' => 90.0,
        'completed_at' => now(),
    ]);

    $familyRows = DB::table('v_study_plan_family_leaderboard')
        ->where('root_plan_id', $rootPlan->id)
        ->orderBy('rank')
        ->get();

    expect($familyRows)->toHaveCount(2)
        ->and((int) $familyRows[0]->user_id)->toBe($bob->id)
        ->and((bool) $familyRows[0]->is_cloned_copy)->toBeTrue()
        ->and((int) $familyRows[1]->user_id)->toBe($alice->id);

    $statsRow = DB::table('v_study_plan_progress_stats')
        ->where('progress_id', $aliceProgress->id)
        ->first();

    expect($statsRow)->not->toBeNull()
        ->and((int) $statsRow->total_items)->toBe(2)
        ->and((int) $statsRow->completed_items)->toBe(1)
        ->and((float) $statsRow->live_completion_percentage)->toBe(50.0)
        ->and((float) $statsRow->live_average_quiz_score)->toBe(75.0);

    // 3. v_stored_file_references
    $threadFile = StoredFile::factory()->create(['uploader_id' => $alice->id]);
    $replyFile = StoredFile::factory()->create(['uploader_id' => $bob->id]);
    $thread = Thread::factory()->create(['course_id' => $course->id, 'author_id' => $alice->id, 'stored_file_id' => $threadFile->id]);
    Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $bob->id, 'stored_file_id' => $replyFile->id]);

    $refs = DB::table('v_stored_file_references')->pluck('source_type', 'stored_file_id')->all();
    expect($refs[$material->stored_file_id] ?? null)->toBe('material')
        ->and($refs[$threadFile->id] ?? null)->toBe('thread')
        ->and($refs[$replyFile->id] ?? null)->toBe('reply');
});

test('all symmetric inverse Eloquent relationships load cleanly', function (): void {
    $program = DegreeProgram::factory()->create();
    $course = Course::factory()->create(['degree_program_id' => $program->id]);
    $user = User::factory()->create();
    StudentProfile::factory()->create(['user_id' => $user->id, 'degree_program_id' => $program->id]);
    CourseEnrollment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

    $file = StoredFile::factory()->create(['uploader_id' => $user->id]);
    $material = Material::factory()->create(['course_id' => $course->id, 'author_id' => $user->id, 'stored_file_id' => $file->id]);
    $plan = StudyPlan::factory()->create(['course_id' => $course->id, 'author_id' => $user->id]);
    $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $material->id, 'position' => 1]);
    StudyPlanProgress::factory()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id]);
    $quiz = Quiz::factory()->create(['study_plan_item_id' => $item->id]);
    $question = Question::factory()->create(['quiz_id' => $quiz->id]);
    QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $user->id]);
    QuestionReport::factory()->create(['question_id' => $question->id, 'reporter_id' => $user->id]);

    $thread = Thread::factory()->withTags(['esame'])->create(['course_id' => $course->id, 'author_id' => $user->id, 'stored_file_id' => $file->id]);
    Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $user->id, 'stored_file_id' => $file->id]);

    $badge = Badge::factory()->create();
    UserBadge::factory()->create(['user_id' => $user->id, 'badge_id' => $badge->id]);
    GamificationTransaction::factory()->create(['user_id' => $user->id]);
    SystemEventLog::factory()->create(['actor_user_id' => $user->id]);
    SystemParameter::factory()->create(['updated_by_user_id' => $user->id]);
    $archive = CourseArchive::factory()->create(['course_id' => $course->id, 'archived_by_user_id' => $user->id]);
    MaterialReview::factory()->create(['material_id' => $material->id, 'user_id' => $user->id, 'rating' => 5]);
    $missionTemplate = DailyMissionTemplate::factory()->create();
    DailyMission::factory()->create(['user_id' => $user->id, 'daily_mission_template_id' => $missionTemplate->id]);

    $tag = Tag::query()->firstOrFail();

    expect($program->studentProfiles()->count())->toBe(1)
        ->and($course->students()->count())->toBe(1)
        ->and($course->archive()->first()?->id)->toBe($archive->id)
        ->and($material->studyPlanItems()->count())->toBe(1)
        ->and($material->reviews()->count())->toBe(1)
        ->and($missionTemplate->dailyMissions()->count())->toBe(1)
        ->and($file->threads()->count())->toBe(1)
        ->and($file->replies()->count())->toBe(1)
        ->and($badge->users()->count())->toBe(1)
        ->and($tag->threads()->count())->toBe(1)
        ->and($user->courseEnrollments()->count())->toBe(1)
        ->and($user->courses()->count())->toBe(1)
        ->and($user->storedFiles()->count())->toBe(1)
        ->and($user->materials()->count())->toBe(1)
        ->and($user->studyPlans()->count())->toBe(1)
        ->and($user->studyPlanProgresses()->count())->toBe(1)
        ->and($user->quizAttempts()->count())->toBe(1)
        ->and($user->questionReports()->count())->toBe(1)
        ->and($user->threads()->count())->toBe(1)
        ->and($user->replies()->count())->toBe(1)
        ->and($user->badges()->count())->toBe(1)
        ->and($user->gamificationTransactions()->count())->toBe(1)
        ->and($user->systemEventLogs()->count())->toBe(1)
        ->and($user->updatedSystemParameters()->count())->toBe(1)
        ->and($user->archivedCourses()->count())->toBe(1)
        ->and($user->materialReviews()->count())->toBe(1)
        ->and($user->dailyMissions()->count())->toBe(1);
});

test('Italian validation lang file translates default rules and attributes', function (): void {
    $validator = Validator::make(
        ['title' => ''],
        ['title' => ['required', 'string', 'min:3']],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('title'))->toBe('Il campo titolo è obbligatorio.');
});
