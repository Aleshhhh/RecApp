<?php

declare(strict_types=1);

use App\Enums\StudyItemStatus;
use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest visiting dashboard is redirected to login', function (): void {
    $this->get(route('dashboard'))
        ->assertRedirect(route('identity.login'));
});

test('dashboard renders real learning indicators, spaced retrieval due reviews, course breakdown and quiz chart without lazy loading', function (): void {
    $program = DegreeProgram::factory()->create([
        'code' => 'L8-INF',
        'name' => 'Ingegneria Informatica',
    ]);
    $courseA = Course::factory()->create([
        'degree_program_id' => $program->id,
        'code' => 'INF-101',
        'name' => 'Algoritmi e Strutture Dati',
        'credits' => 9,
    ]);
    $courseB = Course::factory()->create([
        'degree_program_id' => $program->id,
        'code' => 'INF-202',
        'name' => 'Basi di Dati',
        'credits' => 9,
    ]);

    // Higher-ranked peer so leaderboard_rank is #2
    User::factory()->create(['total_points' => 500, 'is_active' => true]);

    $student = User::factory()->create([
        'name' => 'Giulia Bianchi',
        'total_points' => 320,
        'current_streak' => 5,
        'longest_streak' => 9,
        'last_login_date' => now('Europe/Rome')->toDateString(),
    ]);
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'degree_program_id' => $program->id,
        'enrollment_year' => 2024,
    ]);

    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $courseA->id]);
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $courseB->id]);

    // Active plan in Course A (50% complete, 1 due review, 1 upcoming review)
    $activePlan = StudyPlan::factory()->create([
        'course_id' => $courseA->id,
        'author_id' => $student->id,
        'title' => 'Ripasso Alberi e Grafi',
        'spaced_retrieval_enabled' => true,
        'is_public' => true,
    ]);
    $mat1 = Material::factory()->create(['course_id' => $courseA->id, 'title' => 'Alberi Bilanciati']);
    $mat2 = Material::factory()->create(['course_id' => $courseA->id, 'title' => 'Cammini Minimi']);
    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $activePlan->id, 'material_id' => $mat1->id, 'position' => 1]);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $activePlan->id, 'material_id' => $mat2->id, 'position' => 2]);

    $activeProgress = StudyPlanProgress::factory()->create([
        'study_plan_id' => $activePlan->id,
        'user_id' => $student->id,
        'completion_percentage' => 50.0,
        'average_quiz_score' => 85.0,
        'completed_at' => null,
        'last_activity_at' => now()->subHour(),
    ]);

    StudyPlanItemState::factory()->create([
        'study_plan_progress_id' => $activeProgress->id,
        'study_plan_item_id' => $item1->id,
        'status' => StudyItemStatus::Completed,
        'completed_at' => now()->subDays(2),
        'consecutive_quiz_passes' => 2,
        'next_review_date' => now()->subHours(3),
    ]);
    StudyPlanItemState::factory()->create([
        'study_plan_progress_id' => $activeProgress->id,
        'study_plan_item_id' => $item2->id,
        'status' => StudyItemStatus::Unlocked,
        'next_review_date' => now()->addDays(4),
    ]);

    // Completed plan in Course B (100% complete)
    $completedPlan = StudyPlan::factory()->create([
        'course_id' => $courseB->id,
        'title' => 'Normalizzazione SQL',
        'spaced_retrieval_enabled' => false,
        'is_public' => true,
    ]);
    $mat3 = Material::factory()->create(['course_id' => $courseB->id, 'title' => 'Forme Normali']);
    $item3 = StudyPlanItem::factory()->create(['study_plan_id' => $completedPlan->id, 'material_id' => $mat3->id, 'position' => 1]);

    $completedProgress = StudyPlanProgress::factory()->create([
        'study_plan_id' => $completedPlan->id,
        'user_id' => $student->id,
        'completion_percentage' => 100.0,
        'average_quiz_score' => 95.0,
        'completed_at' => now()->subDay(),
        'last_activity_at' => now()->subDay(),
    ]);
    StudyPlanItemState::factory()->create([
        'study_plan_progress_id' => $completedProgress->id,
        'study_plan_item_id' => $item3->id,
        'status' => StudyItemStatus::Completed,
        'completed_at' => now()->subDay(),
    ]);

    // Suggested unstarted public plan in Course B
    $suggestedPlan = StudyPlan::factory()->create([
        'course_id' => $courseB->id,
        'title' => 'Transazioni e Indici B-Tree',
        'is_public' => true,
    ]);
    StudyPlanItem::factory()->create(['study_plan_id' => $suggestedPlan->id, 'position' => 1]);

    // Quiz attempts across both plans (1 failed, 2 passed)
    $quiz1 = Quiz::factory()->create(['study_plan_item_id' => $item1->id]);
    $quiz3 = Quiz::factory()->create(['study_plan_item_id' => $item3->id]);

    QuizAttempt::factory()->create([
        'quiz_id' => $quiz1->id,
        'user_id' => $student->id,
        'total_questions' => 4,
        'correct_answers' => 2,
        'passed' => false,
        'completed_at' => now()->subDays(3),
    ]);
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz1->id,
        'user_id' => $student->id,
        'total_questions' => 20,
        'correct_answers' => 17,
        'passed' => true,
        'completed_at' => now()->subDays(2),
    ]);
    QuizAttempt::factory()->create([
        'quiz_id' => $quiz3->id,
        'user_id' => $student->id,
        'total_questions' => 20,
        'correct_answers' => 19,
        'passed' => true,
        'completed_at' => now()->subDay(),
    ]);

    // Verify HTML Blade view
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('study-plans.dashboard')
        ->assertSee('Ciao, Giulia!')
        ->assertSee('Ingegneria Informatica (L8-INF)')
        ->assertSee('Ripassi Spaced Retrieval in scadenza')
        ->assertSee('Alberi Bilanciati')
        ->assertSee('Ripasso Alberi e Grafi')
        ->assertSee('Normalizzazione SQL')
        ->assertSee('Transazioni e Indici B-Tree')
        ->assertSee('Algoritmi e Strutture Dati')
        ->assertSee('Basi di Dati')
        ->assertSee('Andamento quiz')
        ->assertSee('Prossimi ripassi programmati');

    // Verify JSON contract & exact server-computed KPIs
    $this->actingAs($student)
        ->getJson(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('summary.total_points', 320)
        ->assertJsonPath('summary.current_streak', 5)
        ->assertJsonPath('summary.completed_files_count', 2)
        ->assertJsonPath('summary.passed_quizzes_count', 2)
        ->assertJsonPath('summary.total_quiz_attempts', 3)
        ->assertJsonPath('summary.overall_quiz_average', 90)
        ->assertJsonPath('summary.active_plans_count', 2)
        ->assertJsonPath('summary.completed_plans_count', 1)
        ->assertJsonPath('summary.due_reviews_count', 1)
        ->assertJsonPath('summary.enrolled_courses_count', 2)
        ->assertJsonPath('summary.leaderboard_rank', 2)
        ->assertJsonCount(1, 'in_progress_plans')
        ->assertJsonCount(1, 'completed_plans')
        ->assertJsonCount(1, 'due_reviews')
        ->assertJsonCount(1, 'upcoming_reviews')
        ->assertJsonCount(14, 'review_calendar')
        ->assertJsonPath('review_calendar.0.reviews_count', 1)
        ->assertJsonPath('review_calendar.1.reviews_count', 0)
        ->assertJsonPath('review_calendar.4.reviews_count', 1)
        ->assertJsonCount(2, 'course_breakdown')
        ->assertJsonCount(3, 'recent_attempts')
        ->assertJsonCount(1, 'available_plans');
});

test('dashboard handles brand-new student with zero study plans gracefully', function (): void {
    $student = User::factory()->create(['name' => 'Marco Rossi', 'total_points' => 0]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ciao, Marco!')
        ->assertSee('Nessun piano in corso')
        ->assertSee('Nessun tentativo quiz completato finora.');
});

test('dashboard never offers plans the student cannot open nor reviews of archived courses', function (): void {
    $student = User::factory()->create();
    $left = Course::factory()->create();
    $archived = Course::factory()->create();
    $current = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $archived->id]);
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $current->id]);
    CourseArchive::factory()->create(['course_id' => $archived->id]);

    $plans = [
        StudyPlan::factory()->create(['course_id' => $left->id, 'title' => 'Corso lasciato']),
        StudyPlan::factory()->create(['course_id' => $archived->id, 'title' => 'Corso archiviato']),
        StudyPlan::factory()->privatePlan()->create(['course_id' => $current->id, 'title' => 'Diventato privato']),
    ];

    foreach ($plans as $plan) {
        $item = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
        $progress = StudyPlanProgress::factory()->create(['study_plan_id' => $plan->id, 'user_id' => $student->id, 'completion_percentage' => 0.0, 'completed_at' => null]);
        StudyPlanItemState::factory()->create([
            'study_plan_progress_id' => $progress->id,
            'study_plan_item_id' => $item->id,
            'status' => StudyItemStatus::Unlocked,
            'next_review_date' => now()->subDay(),
        ]);
    }
    StudyPlan::factory()->create(['course_id' => $archived->id, 'title' => 'Suggerito archiviato']);

    $this->actingAs($student)->getJson(route('dashboard'))
        ->assertOk()
        ->assertJsonPath('summary.due_reviews_count', 0)
        ->assertJsonCount(0, 'due_reviews')
        ->assertJsonCount(0, 'upcoming_reviews')
        ->assertJsonCount(0, 'in_progress_plans')
        ->assertJsonCount(0, 'available_plans')
        ->assertJsonPath('course_breakdown.1.plans_count', 0);
});

test('the courses being studied come first and a long list is folded', function (): void {
    $student = User::factory()->create();
    $courses = Course::factory()->count(12)->sequence(static fn ($sequence): array => ['name' => sprintf('Corso %02d', $sequence->index + 1)])->create();
    $courses->each(static fn (Course $course) => CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]));
    $plan = StudyPlan::factory()->create(['course_id' => $courses->last()->id, 'author_id' => $student->id]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $this->actingAs($student)->get(route('study-plans.show', $plan))->assertOk();

    $list = static fn (string $html): string => explode('Avanzamento per insegnamento', $html, 2)[1];
    $html = $list((string) $this->get(route('dashboard'))->assertOk()->getContent());

    expect(strpos($html, 'Corso 12'))->toBeLessThan(strpos($html, 'Corso 01'))
        ->and(strpos($html, 'Corso 07'))->toBeLessThan(strpos($html, 'Altri 4 insegnamenti'))
        ->and(strpos($html, 'Corso 08'))->toBeGreaterThan(strpos($html, 'Altri 4 insegnamenti'));

    CourseEnrollment::query()->whereIn('course_id', $courses->take(3)->modelKeys())->delete();
    $this->get(route('dashboard'))->assertOk()->assertDontSee('insegnamenti</summary>', false)->assertDontSee('Altri 1 insegnamenti');
});
