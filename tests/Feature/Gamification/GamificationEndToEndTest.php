<?php

declare(strict_types=1);

use App\Enums\GamificationEventType;
use App\Enums\QuestionType;
use App\Events\MaterialUploaded;
use App\Events\UserLoggedIn;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\Badge;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DegreeProgram;
use App\Models\Material;
use App\Models\Reply;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use Carbon\CarbonImmutable;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\ViewController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);
});

test('end-to-end event chain drives points, streak, badges, notifications and leaderboards without faked events', function (): void {
    $program = DegreeProgram::factory()->create([
        'code' => 'L8-GAM',
        'name' => 'Ingegneria Informatica',
    ]);
    $course = Course::factory()->create([
        'degree_program_id' => $program->id,
        'code' => 'INF-GAM',
        'name' => 'Architettura dei Calcolatori',
        'year_of_study' => 1,
        'is_active' => true,
    ]);
    $material = Material::factory()->create([
        'course_id' => $course->id,
        'title' => 'Dispensa Pipeline RISC-V',
    ]);

    $studentA = User::factory()->create([
        'name' => 'Luca Neri',
        'email' => 'luca.neri@studenti.poliba.it',
        'password' => 'Sicura2026!',
    ]);
    CourseEnrollment::factory()->create([
        'user_id' => $studentA->id,
        'course_id' => $course->id,
    ]);

    // 1. Seed 4 consecutive historical login days before today (Europe/Rome)
    $todayRome = CarbonImmutable::now('Europe/Rome')->setTime(10, 0);

    for ($daysAgo = 4; $daysAgo >= 1; $daysAgo--) {
        Event::dispatch(new UserLoggedIn(
            userId: $studentA->id,
            occurredAt: $todayRome->subDays($daysAgo)->toDateTimeImmutable(),
            ipAddress: '127.0.0.1',
        ));
    }

    $studentA->refresh();
    expect($studentA->total_points)->toBe(30) // 4 * 5 + 10 (Primo Passo)
        ->and($studentA->current_streak)->toBe(4)
        ->and($studentA->longest_streak)->toBe(4);

    // 2. Real HTTP POST /login on Day 5 unlocks Costanza 5 (+25) + daily login (+5) = 60 pts
    $this->post(route('identity.login.submit'), [
        'email' => 'luca.neri@studenti.poliba.it',
        'password' => 'Sicura2026!',
    ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('badge_unlocked');

    $studentA->refresh();
    expect($studentA->total_points)->toBe(60)
        ->and($studentA->current_streak)->toBe(5)
        ->and($studentA->longest_streak)->toBe(5);

    // 3. Student A creates StudyPlan, completes item (+15), passes quiz (+25) -> 100 pts
    $createPlanResponse = $this->actingAs($studentA)->postJson(route('study-plans.store'), [
        'course_id' => $course->id,
        'title' => 'Percorso Pipeline E2E',
        'description' => 'Studio completo con quiz finale.',
        'spaced_retrieval_enabled' => true,
        'is_public' => true,
        'items' => [
            [
                'material_id' => $material->id,
                'title' => 'Modulo Pipeline',
                'quiz' => [
                    'title' => 'Quiz Pipeline',
                    'questions' => [
                        [
                            'type' => QuestionType::MultipleChoice->value,
                            'prompt' => 'Quanti stadi ha la pipeline RISC-V classica?',
                            'options' => ['3', '5', '7'],
                            'correct_answer' => '5',
                        ],
                    ],
                ],
            ],
        ],
    ])->assertCreated();

    /** @var StudyPlan $plan */
    $plan = StudyPlan::query()
        ->with('items.quiz.questions')
        ->findOrFail((int) $createPlanResponse->json('id'));
    $item = $plan->items[0];
    $question = $item->quiz->questions[0];

    $this->actingAs($studentA)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $plan, 'item' => $item]), ['page' => 10])
        ->assertOk()
        ->assertJsonPath('completion_percentage', 100);

    $this->actingAs($studentA)
        ->postJson(route('study-plans.quiz.submit', ['studyPlan' => $plan, 'item' => $item]), [
            'answers' => [(string) $question->id => '5'],
        ])
        ->assertOk()
        ->assertJsonPath('passed', true)
        ->assertJsonPath('score_percentage', 100);

    // 4. Student A creates Q&A thread (+5 + 10 Curioso = +15) -> 115 pts
    $this->actingAs($studentA)
        ->post(route('community.store'), [
            'course_id' => $course->id,
            'title' => 'Come funziona il forwarding nella pipeline?',
            'body' => 'Qualcuno può chiarire i percorsi di bypass EX-EX e MEM-EX?',
        ])
        ->assertSessionHas('badge_unlocked');

    $thread = Thread::query()->where('author_id', $studentA->id)->firstOrFail();
    expect($studentA->refresh()->total_points)->toBe(115);

    // 5. Log out Student A, register Student B via real HTTP POST /register (+5 + 10 Primo Passo = 15 pts)
    $this->actingAs($studentA)->post(route('identity.logout'))
        ->assertRedirect(route('identity.login'));

    Mail::fake();

    $this->post(route('identity.register.submit'), [
        'first' => 'Sara',
        'last' => 'Conti',
        'username' => 'sara.conti',
        'email' => 'sara.conti@studenti.poliba.it',
        'password' => 'Sicura2026!',
        'password_confirmation' => 'Sicura2026!',
        'degree_program_id' => $program->id,
        'year_of_study' => 1,
        'enrollment_year' => 2025,
        'accept' => '1',
    ])->assertRedirect(route('identity.login'));

    $verificationUrl = '';
    Mail::assertSent(VerifyRegistrationMail::class, static function (VerifyRegistrationMail $mail) use (&$verificationUrl): bool {
        $verificationUrl = $mail->verificationUrl;

        return true;
    });

    $this->get($verificationUrl)
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('badge_unlocked');

    /** @var User $studentB */
    $studentB = User::query()->where('email', 'sara.conti@studenti.poliba.it')->firstOrFail();
    expect($studentB->total_points)->toBe(15)
        ->and($studentB->current_streak)->toBe(1);

    // 6. Student B clones Student A's plan, completes item (+15), passes quiz (+25) -> 55 pts
    $this->actingAs($studentB)->post(route('study-plans.clone', $plan))
        ->assertRedirect();

    /** @var StudyPlan $clonedPlan */
    $clonedPlan = StudyPlan::query()
        ->with('items.quiz.questions')
        ->where('source_study_plan_id', $plan->id)
        ->where('author_id', $studentB->id)
        ->firstOrFail();
    $clonedItem = $clonedPlan->items[0];
    $clonedQuestion = $clonedItem->quiz->questions[0];

    $this->actingAs($studentB)
        ->postJson(route('study-plans.items.complete', ['studyPlan' => $clonedPlan, 'item' => $clonedItem]), ['page' => 10])
        ->assertOk()
        ->assertJsonPath('completion_percentage', 100);

    $this->actingAs($studentB)
        ->postJson(route('study-plans.quiz.submit', ['studyPlan' => $clonedPlan, 'item' => $clonedItem]), [
            'answers' => [(string) $clonedQuestion->id => '5'],
        ])
        ->assertOk()
        ->assertJsonPath('passed', true);

    // 7. Student B replies on Student A's thread (+10) -> 65 pts
    $this->actingAs($studentB)
        ->post(route('community.reply', $thread), [
            'body' => 'Il forwarding invia il risultato ALU direttamente allo stadio EX successivo senza attendere WB.',
        ])
        ->assertRedirect(route('community.show', $thread));

    $reply = Reply::query()->where('thread_id', $thread->id)->where('author_id', $studentB->id)->firstOrFail();

    // 8. Dispatch real MaterialUploaded for Student B (+20 + 20 Primo Contributo = +40) -> 105 pts
    Event::dispatch(new MaterialUploaded($material->id, $course->id, $studentB->id, new DateTimeImmutable));
    expect($studentB->refresh()->total_points)->toBe(105);

    // 9. Student B logs out; Student A logs back in (same day = 0 extra pts!) and marks reply correct (+30 for B -> 135 pts!)
    $this->actingAs($studentB)->post(route('identity.logout'))
        ->assertRedirect(route('identity.login'));

    $this->post(route('identity.login.submit'), [
        'email' => 'luca.neri@studenti.poliba.it',
        'password' => 'Sicura2026!',
    ])->assertRedirect(route('dashboard'));

    $this->actingAs($studentA)
        ->patch(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $reply]))
        ->assertRedirect(route('community.show', $thread));

    // 10. Verify exact final DB state
    $studentA->refresh();
    $studentB->refresh();

    $badgesA = Badge::query()
        ->whereIn('id', $studentA->userBadges()->pluck('badge_id'))
        ->pluck('slug')
        ->all();
    $badgesB = Badge::query()
        ->whereIn('id', $studentB->userBadges()->pluck('badge_id'))
        ->pluck('slug')
        ->all();

    expect($studentB->total_points)->toBe(135)
        ->and($studentB->current_streak)->toBe(1)
        ->and($badgesB)->toEqualCanonicalizing(['primo-passo', 'primo-contributo'])
        ->and($studentA->total_points)->toBe(115)
        ->and($studentA->current_streak)->toBe(5)
        ->and($studentA->longest_streak)->toBe(5)
        ->and($badgesA)->toEqualCanonicalizing(['primo-passo', 'costanza-5', 'curioso']);

    // 11. Verify General Leaderboard orders Student B #1 (135 pt) and Student A #2 (115 pt)
    $this->actingAs($studentA)
        ->getJson(route('gamification.leaderboard'))
        ->assertOk()
        ->assertJsonPath('general.0.user_id', $studentB->id)
        ->assertJsonPath('general.0.total_points', 135)
        ->assertJsonPath('general.0.badges_count', 2)
        ->assertJsonPath('general.1.user_id', $studentA->id)
        ->assertJsonPath('general.1.total_points', 115)
        ->assertJsonPath('general.1.badges_count', 3);

    $this->actingAs($studentA)
        ->get(route('gamification.leaderboard'))
        ->assertOk()
        ->assertSeeInOrder(['Sara Conti', 'Luca Neri']);

    // 12. Verify Study Plan Leaderboard includes both original (A) and cloned copy (B)
    $this->actingAs($studentA)
        ->getJson(route('gamification.leaderboard.study-plan', $plan))
        ->assertOk()
        ->assertJsonPath('participants_count', 2)
        ->assertJsonPath('rows.0.completion_percentage', 100)
        ->assertJsonPath('rows.0.average_quiz_score', 100)
        ->assertJsonPath('rows.1.completion_percentage', 100)
        ->assertJsonPath('rows.1.average_quiz_score', 100);

    $this->actingAs($studentA)
        ->get(route('gamification.leaderboard.study-plan', $plan))
        ->assertOk()
        ->assertSee('Percorso Pipeline E2E')
        ->assertSee('Originale')
        ->assertSee('Copia clonata');

    // 13. Verify profile & badges showcase render cleanly under strict lazy-loading
    $this->actingAs($studentA)
        ->get(route('identity.profile'))
        ->assertOk()
        ->assertSee('Primo Passo')
        ->assertSee('Costanza 5');

    $this->actingAs($studentA)
        ->get(route('gamification.badges'))
        ->assertOk()
        ->assertSee('Curioso');

    $this->actingAs($studentB)
        ->get(route('gamification.badges'))
        ->assertOk()
        ->assertSee('Primo Passo')
        ->assertSee('Primo Contributo');
});

test('general and study plan leaderboards meet RNF-1.3 (< 2s) on cold and warm cache with 120 students and 60 plan participants', function (): void {
    $course = Course::factory()->create();
    $badges = Badge::query()->orderBy('sort_order')->limit(3)->get();

    $students = User::factory()
        ->count(120)
        ->sequence(static fn ($sequence): array => [
            'total_points' => ($sequence->index + 1) * 10,
            'current_streak' => ($sequence->index % 10) + 1,
            'longest_streak' => ($sequence->index % 10) + 1,
        ])
        ->create();

    $now = now();
    $userBadgeRows = [];
    $counterRows = [];

    foreach ($students as $index => $student) {
        $badge = $badges[$index % $badges->count()];
        $userBadgeRows[] = [
            'user_id' => $student->id,
            'badge_id' => $badge->id,
            'points_awarded' => $badge->points,
            'awarded_at' => $now,
            'notified_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $counterRows[] = [
            'user_id' => $student->id,
            'event_type' => GamificationEventType::FileCompleted->value,
            'count' => ($index % 12) + 1,
            'last_event_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    UserBadge::query()->insert($userBadgeRows);
    UserEventCounter::query()->insert($counterRows);

    $viewer = $students->last();
    expect($viewer)->not->toBeNull();
    CourseEnrollment::factory()->create(['user_id' => $viewer->id, 'course_id' => $course->id]);

    $rootPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $viewer->id,
        'is_public' => true,
    ]);
    $clones = StudyPlan::factory()
        ->count(3)
        ->create([
            'course_id' => $course->id,
            'source_study_plan_id' => $rootPlan->id,
            'is_public' => true,
        ]);

    $planIds = [$rootPlan->id, ...$clones->pluck('id')->all()];
    $progressRows = [];

    foreach ($students->take(60) as $index => $participant) {
        $completion = (float) (($index % 4 + 1) * 25);
        $progressRows[] = [
            'study_plan_id' => $planIds[$index % count($planIds)],
            'user_id' => $participant->id,
            'completion_percentage' => $completion,
            'average_quiz_score' => 60.0 + ($index % 41),
            'started_at' => $now,
            'completed_at' => $completion >= 100.0 ? $now : null,
            'last_activity_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    StudyPlanProgress::query()->insert($progressRows);

    // Cold cache benchmarks (< 2.0s RNF-1.3)
    Cache::flush();

    $start = microtime(true);
    $this->actingAs($viewer)->getJson(route('gamification.leaderboard'))->assertOk();
    $generalJsonCold = microtime(true) - $start;

    $start = microtime(true);
    $this->actingAs($viewer)->get(route('gamification.leaderboard'))->assertOk();
    $generalHtmlWarm = microtime(true) - $start;

    $start = microtime(true);
    $this->actingAs($viewer)
        ->getJson(route('gamification.leaderboard.study-plan', $rootPlan))
        ->assertOk()
        ->assertJsonPath('participants_count', 60);
    $planJsonCold = microtime(true) - $start;

    $start = microtime(true);
    $this->actingAs($viewer)
        ->get(route('gamification.leaderboard.study-plan', $rootPlan))
        ->assertOk();
    $planHtmlWarm = microtime(true) - $start;

    // Warm cache JSON hits (< 0.5s)
    $start = microtime(true);
    $this->actingAs($viewer)->getJson(route('gamification.leaderboard'))->assertOk();
    $generalJsonWarm = microtime(true) - $start;

    $start = microtime(true);
    $this->actingAs($viewer)->getJson(route('gamification.leaderboard.study-plan', $rootPlan))->assertOk();
    $planJsonWarm = microtime(true) - $start;

    expect($generalJsonCold)->toBeLessThan(2.0)
        ->and($planJsonCold)->toBeLessThan(2.0)
        ->and($generalHtmlWarm)->toBeLessThan(2.0)
        ->and($planHtmlWarm)->toBeLessThan(2.0)
        ->and($generalJsonWarm)->toBeLessThan(0.5)
        ->and($planJsonWarm)->toBeLessThan(0.5);
});

test('home route uses ViewController instead of Closure so production route caching succeeds', function (): void {
    $route = Route::getRoutes()->getByName('home');

    expect($route)->not->toBeNull()
        ->and(ltrim((string) $route?->getControllerClass(), '\\'))->toBe(ViewController::class);
});
