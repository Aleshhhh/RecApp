<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanProgress;
use App\Models\User;
use App\Services\Materials\MaterialReviewService;
use App\Services\StudyPlans\StudyPlanService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Runs the other request in the only moment that matters: after ours has looked for the row and before it inserts one.
 */
function meanwhile(string $table, Closure $otherRequest): void
{
    $done = false;

    DB::listen(static function (QueryExecuted $query) use ($table, $otherRequest, &$done): void {
        if (! $done && str_starts_with($query->sql, 'select') && str_contains($query->sql, "\"{$table}\"")) {
            $done = true;
            $otherRequest();
        }
    });
}

test('a study plan opened for the first time in two tabs at once is started once', function (): void {
    $student = User::factory()->create();
    $plan = StudyPlan::factory()->create();
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id]);

    meanwhile('study_plan_progresses', static fn () => DB::table('study_plan_progresses')->insert([
        'study_plan_id' => $plan->id,
        'user_id' => $student->id,
        'started_at' => now(),
    ]));

    $progress = app(StudyPlanService::class)->startProgress($student, $plan);

    expect($progress->wasRecentlyCreated)->toBeFalse()
        ->and(StudyPlanProgress::query()->where('user_id', $student->id)->count())->toBe(1);
});

test('a review sent twice at once is saved once and the last one wins', function (): void {
    $student = User::factory()->create();
    $material = Material::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $material->course_id]);

    meanwhile('material_reviews', static fn () => DB::table('material_reviews')->insert([
        'material_id' => $material->id,
        'user_id' => $student->id,
        'rating' => 2,
    ]));

    $result = app(MaterialReviewService::class)->upsert($student, $material, 5);

    expect($result['created'])->toBeFalse()
        ->and(MaterialReview::query()->where('user_id', $student->id)->pluck('rating')->all())->toBe([5]);
});

test('a list where a text is expected is a validation error, not a server error', function (string $method, string $route): void {
    if ($route === 'identity.profile.destroy') {
        $this->actingAs(User::factory()->create());
    }

    $this->json($method, route($route), ['email' => ['a'], 'password' => ['b'], 'current_password' => ['c']])
        ->assertUnprocessable();
})->with([
    'login' => ['POST', 'identity.login.submit'],
    'sign-up' => ['POST', 'identity.register.submit'],
    'password reset' => ['POST', 'identity.reset-password.submit'],
    'account deletion' => ['DELETE', 'identity.profile.destroy'],
]);

test('copies of a deleted plan keep sharing one leaderboard', function (string $howItGoes): void {
    $author = User::factory()->create();
    $original = StudyPlan::factory()->create(['author_id' => $author->id, 'is_public' => false, 'course_id' => Course::factory()]);
    [$oldest, $second, $third] = StudyPlan::factory()->count(3)->create(['source_study_plan_id' => $original->id, 'course_id' => $original->course_id])->all();

    if ($howItGoes === 'deleted by the author') {
        app(StudyPlanService::class)->delete($original);
    } else {
        $this->actingAs($author)->delete(route('identity.profile.destroy'), ['current_password' => 'password'])->assertRedirect(route('home'));
    }

    expect(StudyPlan::query()->find($original->id))->toBeNull()
        ->and($oldest->fresh()?->source_study_plan_id)->toBeNull()
        ->and($second->fresh()?->source_study_plan_id)->toBe($oldest->id)
        ->and($third->fresh()?->source_study_plan_id)->toBe($oldest->id);
})->with(['deleted by the author', 'gone with the account of the author']);
