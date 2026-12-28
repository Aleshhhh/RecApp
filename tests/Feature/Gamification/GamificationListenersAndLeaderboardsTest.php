<?php

declare(strict_types=1);

use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Events\UserLoggedIn;
use App\Models\Badge;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DailyMissionTemplate;
use App\Models\Reply;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\Thread;
use App\Models\User;
use App\Models\UserBadge;
use App\Services\Gamification\GamificationEngineService;
use App\Services\Gamification\LeaderboardService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\DailyMissionTemplateSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);
});

test('all 7 domain events trigger auto-discovered Gamification listeners and update points, streak, counters and badges', function (): void {
    $student = User::factory()->create();
    $peer = User::factory()->create();
    $at = new DateTimeImmutable('2026-12-23T11:00:00+01:00');

    Event::dispatch(new UserLoggedIn($student->id, $at, '127.0.0.1'));
    Event::dispatch(new MaterialUploaded(1, 1, $student->id, $at));
    Event::dispatch(new ThreadCreated(1, 1, $student->id, $at));
    Event::dispatch(new ReplyCreated(1, 99, $peer->id, $student->id, $at));
    Event::dispatch(new ReplyMarkedCorrect(1, 99, $peer->id, $student->id, $at));
    Event::dispatch(new StudyFileCompleted($student->id, 1, 1, $at));
    Event::dispatch(new QuizCompleted($student->id, 1, 1, 1, 95.0, true, $at));

    $student->refresh();

    // Base: 5 + 20 + 5 + 10 + 30 + 15 + 25 = 110
    // Badges unlocked: Primo Passo (+10), Primo Contributo (+20), Curioso (+10) = 40
    expect($student->total_points)->toBe(150)
        ->and($student->current_streak)->toBe(1)
        ->and($student->userBadges()->count())->toBe(3)
        ->and($student->eventCounters()->count())->toBe(7);
});

test('session flash triggers for current user unlock while peer-triggered unlock stays unnotified until profile or badges visit', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $helper = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $helper->id, 'course_id' => $course->id]);

    // Authenticated student creating a thread receives badge_unlocked flash for Curioso
    $this->actingAs($author)
        ->post(route('community.store'), [
            'course_id' => $course->id,
            'title' => 'Domanda per test flash badge',
            'body' => 'Questa creazione deve sbloccare il badge Curioso con flash.',
        ])
        ->assertSessionHas('badge_unlocked');

    $thread = Thread::query()->where('title', 'Domanda per test flash badge')->firstOrFail();
    $helperReply = Reply::factory()->create(['thread_id' => $thread->id, 'author_id' => $helper->id]);

    // Unlock a badge for helper via ReplyMarkedCorrect triggered by author's session
    $helperCounter = $helper->eventCounters()->create([
        'event_type' => 'reply_marked_correct',
        'count' => 9,
        'last_event_at' => now()->subMinute(),
    ]);
    expect($helperCounter->count)->toBe(9);

    $this->actingAs($author)
        ->patch(route('community.replies.mark-correct', ['thread' => $thread, 'reply' => $helperReply]))
        ->assertSessionMissing('badge_unlocked');

    $tutorBadge = UserBadge::query()->where('user_id', $helper->id)->first();
    expect($tutorBadge)->not->toBeNull()
        ->and($tutorBadge?->notified_at)->toBeNull();

    // Helper sees notification banner on /profile, then notified_at is marked
    $this->actingAs($helper)
        ->get(route('identity.profile'))
        ->assertOk()
        ->assertSee('Nuovo badge sbloccato!')
        ->assertSee('Tutor');

    expect($tutorBadge?->refresh()->notified_at)->not->toBeNull();

    // Reloading /badges no longer shows the unnotified banner
    $this->actingAs($helper)
        ->get(route('gamification.badges'))
        ->assertOk()
        ->assertDontSee('Nuovo badge sbloccato!')
        ->assertSee('Tutor')
        ->assertSee('Sbloccato');
});

test('general leaderboard orders by points then badges, excludes admins/inactive, and invalidates Redis cache on new points', function (): void {
    $first = User::factory()->create(['name' => 'Primo Studente', 'total_points' => 200]);
    $tieMoreBadges = User::factory()->create(['name' => 'Secondo Con Badge', 'total_points' => 100]);
    $tieFewerBadges = User::factory()->create(['name' => 'Terzo Senza Badge', 'total_points' => 100]);
    $admin = User::factory()->admin()->create(['name' => 'Admin Escluso', 'total_points' => 9999]);
    $inactive = User::factory()->inactive()->create(['name' => 'Inattivo Escluso', 'total_points' => 5000]);

    $badge = Badge::query()->where('slug', 'primo-passo')->firstOrFail();
    UserBadge::factory()->create(['user_id' => $tieMoreBadges->id, 'badge_id' => $badge->id]);

    $initial = $this->actingAs($first)
        ->getJson(route('gamification.leaderboard'))
        ->assertOk();

    $ids = array_column($initial->json('general'), 'user_id');
    expect($ids)->toBe([$first->id, $tieMoreBadges->id, $tieFewerBadges->id])
        ->and($ids)->not->toContain($admin->id)
        ->and($ids)->not->toContain($inactive->id);

    // Award points via domain event -> cache must invalidate automatically!
    Event::dispatch(new MaterialUploaded(777, 1, $tieFewerBadges->id, new DateTimeImmutable('2026-12-23T12:00:00+01:00')));
    // Wait: tieFewerBadges had 100, +20 material +20 Primo Contributo = 140 (> 100 tieMoreBadges!)

    $after = $this->actingAs($first)
        ->getJson(route('gamification.leaderboard'))
        ->assertOk();

    $updatedIds = array_column($after->json('general'), 'user_id');
    expect($updatedIds)->toBe([$first->id, $tieFewerBadges->id, $tieMoreBadges->id]);

    $this->actingAs($first)
        ->get(route('gamification.leaderboard'))
        ->assertOk()
        ->assertSee('Primo Studente')
        ->assertSee('Secondo Con Badge')
        ->assertDontSee('Admin Escluso');
});

test('study plan leaderboard includes original and cloned plan participants and enforces access policy', function (): void {
    $course = Course::factory()->create();
    $owner = User::factory()->create(['name' => 'Autore Originale']);
    $cloner = User::factory()->create(['name' => 'Studente Clonatore']);
    $outsider = User::factory()->create();

    CourseEnrollment::factory()->create(['user_id' => $owner->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $cloner->id, 'course_id' => $course->id]);

    $originalPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $owner->id,
        'title' => 'Piano Base Analisi',
        'is_public' => true,
    ]);
    $clonedPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $cloner->id,
        'source_study_plan_id' => $originalPlan->id,
        'title' => 'Piano Base Analisi (Copia)',
        'is_public' => true,
    ]);

    StudyPlanProgress::factory()->create([
        'study_plan_id' => $originalPlan->id,
        'user_id' => $owner->id,
        'completion_percentage' => 50.0,
        'average_quiz_score' => 90.0,
    ]);
    StudyPlanProgress::factory()->create([
        'study_plan_id' => $clonedPlan->id,
        'user_id' => $cloner->id,
        'completion_percentage' => 100.0,
        'average_quiz_score' => 85.0,
        'completed_at' => now()->subMinute(),
    ]);

    $this->actingAs($outsider)
        ->get(route('gamification.leaderboard.study-plan', $originalPlan))
        ->assertForbidden();

    $response = $this->actingAs($owner)
        ->getJson(route('gamification.leaderboard.study-plan', $originalPlan))
        ->assertOk()
        ->assertJsonPath('participants_count', 2)
        ->assertJsonPath('rows.0.user_id', $cloner->id)
        ->assertJsonPath('rows.0.is_cloned_copy', true)
        ->assertJsonPath('rows.1.user_id', $owner->id)
        ->assertJsonPath('rows.1.is_cloned_copy', false);

    expect($response->json('root_plan_id'))->toBe($originalPlan->id);

    $this->actingAs($owner)
        ->get(route('gamification.leaderboard.study-plan', $originalPlan))
        ->assertOk()
        ->assertSee('Piano Base Analisi')
        ->assertSee('Studente Clonatore')
        ->assertSee('Copia clonata');

    // Verify forgetStudyPlanCache resolves cloned plan ID to root key cleanly
    LeaderboardService::forgetStudyPlanCache($clonedPlan->id);
    expect(Cache::has(LeaderboardService::studyPlanCacheKey($originalPlan->id)))->toBeFalse();
});

test('study plan leaderboard prefers cloned copy when a student has tied 0% progress on original and cloned plans', function (): void {
    $course = Course::factory()->create();
    $owner = User::factory()->create(['name' => 'Autore Piano']);
    $cloner = User::factory()->create(['name' => 'Studente Clonatore']);

    CourseEnrollment::factory()->create(['user_id' => $owner->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $cloner->id, 'course_id' => $course->id]);

    $originalPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $owner->id,
        'title' => 'Piano Tied Test',
        'is_public' => true,
    ]);
    $clonedPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $cloner->id,
        'source_study_plan_id' => $originalPlan->id,
        'title' => 'Piano Tied Test',
        'is_public' => false,
    ]);

    StudyPlanProgress::factory()->create([
        'study_plan_id' => $originalPlan->id,
        'user_id' => $owner->id,
        'completion_percentage' => 50.0,
    ]);
    StudyPlanProgress::factory()->create([
        'study_plan_id' => $originalPlan->id,
        'user_id' => $cloner->id,
        'completion_percentage' => 0.0,
        'average_quiz_score' => 40.0, // attempted a quiz: still a participant
    ]);
    StudyPlanProgress::factory()->create([
        'study_plan_id' => $clonedPlan->id,
        'user_id' => $cloner->id,
        'completion_percentage' => 0.0,
        'average_quiz_score' => 40.0, // attempted a quiz: still a participant
    ]);

    $this->actingAs($owner)
        ->getJson(route('gamification.leaderboard.study-plan', $originalPlan))
        ->assertOk()
        ->assertJsonPath('participants_count', 2)
        ->assertJsonPath('rows.1.user_id', $cloner->id)
        ->assertJsonPath('rows.1.is_cloned_copy', true);
});

test('study plan leaderboard lists only who completed a step or attempted a quiz', function (): void {
    $plan = StudyPlan::factory()->create();
    $active = User::factory()->create();
    $quizOnly = User::factory()->create();
    $visitor = User::factory()->create();
    foreach ([[$active, 50.0, null], [$quizOnly, 0.0, 30.0], [$visitor, 0.0, null]] as [$user, $completion, $score]) {
        StudyPlanProgress::factory()->create([
            'study_plan_id' => $plan->id,
            'user_id' => $user->id,
            'completion_percentage' => $completion,
            'average_quiz_score' => $score,
        ]);
    }

    $board = app(LeaderboardService::class)->studyPlanLeaderboard($plan);

    expect($board['participants_count'])->toBe(2)
        ->and(array_column($board['rows'], 'user_id'))->toBe([$active->id, $quizOnly->id])
        ->and(array_column($board['rows'], 'rank'))->toBe([1, 2]);
});

test('badges page shows the goal for badges still to unlock and the story for earned ones', function (): void {
    $student = User::factory()->create(['longest_streak' => 1]);
    app(GamificationEngineService::class)->handleUserLoggedIn(new UserLoggedIn($student->id, now()->toDateTimeImmutable()));

    $this->actingAs($student->refresh())->get(route('gamification.badges'))
        ->assertOk()
        ->assertSee('Catalogo badge')
        ->assertSee('Hai effettuato il tuo primo accesso su RecApp.')
        ->assertSee('Mantieni una streak di 100 giorni consecutivi di accesso')
        ->assertDontSee('Hai mantenuto una streak di 100 giorni')
        ->assertSee('Condividi il tuo primo materiale didattico')
        ->assertSee('Da sbloccare')
        ->assertSee('Record personale: 1 giorno')
        ->assertDontSee('1 giorni');
});

test('a student below the podium sees how many points are missing for the next place', function (): void {
    foreach ([500, 400, 300, 200] as $points) {
        User::factory()->create(['total_points' => $points]);
    }
    $student = User::factory()->create();
    // The first page of the day gives points and a badge for the access: from here on only the points set below count.
    $this->actingAs($student)->get(route('gamification.leaderboard'))->assertOk();
    $student->userBadges()->delete();

    foreach ([130 => 'Ti mancano 70 punti per il 4° posto', 199 => 'Ti manca 1 punto per il 4° posto', 200 => 'Stessi punti del 4° posto'] as $points => $gap) {
        $student->forceFill(['total_points' => $points])->save();
        Cache::flush();

        $this->get(route('gamification.leaderboard'))->assertOk()->assertSee($gap);
    }
});

test('a student outside the listed positions still sees their own', function (): void {
    User::factory()->count(50)->create(['total_points' => 500]);
    $student = User::factory()->create(['total_points' => 20]);

    $this->actingAs($student)->get(route('gamification.leaderboard'))
        ->assertOk()
        ->assertSeeInOrder(['La tua posizione', '#51', $student->name, '20']);

    $student->update(['total_points' => 900]);
    LeaderboardService::forgetGeneralCache();

    $this->get(route('gamification.leaderboard'))->assertOk()->assertDontSee('La tua posizione');
});

test('a due review refreshes the plan leaderboard even when only the mission is paid', function (): void {
    $this->seed(DailyMissionTemplateSeeder::class);
    DailyMissionTemplate::query()->where('slug', '!=', 'pass-quiz')->update(['is_active' => false]);
    $student = User::factory()->create();
    $plan = StudyPlan::factory()->create();
    $key = LeaderboardService::studyPlanCacheKey($plan->id);
    Event::dispatch(new QuizCompleted($student->id, $plan->id, 1, 1, 90.0, true, new DateTimeImmutable('2026-12-01T10:00:00+01:00')));

    Cache::put($key, ['stale' => true], 60);
    Event::dispatch(new QuizCompleted($student->id, $plan->id, 1, 2, 100.0, true, new DateTimeImmutable('2026-12-04T10:00:00+01:00'), true));

    expect(Cache::has($key))->toBeFalse();
});
