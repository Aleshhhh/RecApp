<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\StudyPlanReview;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('student who has NOT imported a study plan cannot review it', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $viewer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $viewer->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'is_public' => true,
    ]);

    // Even if viewer studied the original plan directly without importing it, review is forbidden
    StudyPlanProgress::factory()->create([
        'study_plan_id' => $plan->id,
        'user_id' => $viewer->id,
        'completion_percentage' => 50.0,
    ]);

    $this->actingAs($viewer)
        ->get(route('study-plans.reviews.index', $plan))
        ->assertOk()
        ->assertSee('dopo averlo importato nella tua area e utilizzato almeno al 20%');

    $this->actingAs($viewer)
        ->post(route('study-plans.reviews.store', $plan), [
            'rating' => 5,
            'comment' => 'Non dovrei poter recensire senza importare.',
        ])
        ->assertForbidden();

    expect(StudyPlanReview::query()->count())->toBe(0);
});

test('student who imported a study plan with less than 20% completion cannot review it', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $importer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $importer->id, 'course_id' => $course->id]);

    $rootPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'is_public' => true,
    ]);

    $importedPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $importer->id,
        'source_study_plan_id' => $rootPlan->id,
        'is_public' => false,
    ]);

    StudyPlanProgress::factory()->create([
        'study_plan_id' => $importedPlan->id,
        'user_id' => $importer->id,
        'completion_percentage' => 19.9,
    ]);

    $this->actingAs($importer)
        ->get(route('study-plans.reviews.index', $rootPlan))
        ->assertOk()
        ->assertSee('raggiungi almeno il 20%');

    $this->actingAs($importer)
        ->post(route('study-plans.reviews.store', $rootPlan), [
            'rating' => 4,
            'comment' => 'Troppo presto per recensire.',
        ])
        ->assertForbidden();

    expect(StudyPlanReview::query()->count())->toBe(0);
});

test('author cannot review their own study plan', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);

    $plan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'is_public' => true,
    ]);

    $this->actingAs($author)
        ->post(route('study-plans.reviews.store', $plan), [
            'rating' => 5,
            'comment' => 'Auto-recensione vietata.',
        ])
        ->assertForbidden();
});

test('student who imported a study plan and completed at least 20% can review with stars only, comment only, or both, and delete it', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $importer = User::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $importer->id, 'course_id' => $course->id]);

    $rootPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'is_public' => true,
    ]);

    $importedPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $importer->id,
        'source_study_plan_id' => $rootPlan->id,
        'is_public' => false,
    ]);

    StudyPlanProgress::factory()->create([
        'study_plan_id' => $importedPlan->id,
        'user_id' => $importer->id,
        'completion_percentage' => 20.0,
    ]);

    // Empty submission (neither stars nor comment) is rejected with 422
    $this->actingAs($importer)
        ->post(route('study-plans.reviews.store', $importedPlan), [
            'rating' => '',
            'comment' => '   ',
        ])
        ->assertSessionHasErrors('rating');

    // 1. Comment-only review via the imported copy aggregates on the canonical root plan
    $this->actingAs($importer)
        ->post(route('study-plans.reviews.store', $importedPlan), [
            'comment' => 'Percorso molto chiaro e ben organizzato.',
        ])
        ->assertRedirect(route('study-plans.reviews.index', $importedPlan))
        ->assertSessionHas('success');

    $review = StudyPlanReview::query()->firstOrFail();
    expect($review->study_plan_id)->toBe($rootPlan->id)
        ->and($review->user_id)->toBe($importer->id)
        ->and($review->rating)->toBeNull()
        ->and($review->comment)->toBe('Percorso molto chiaro e ben organizzato.');

    // 2. Update to stars-only review
    $this->actingAs($importer)
        ->post(route('study-plans.reviews.store', $rootPlan), [
            'rating' => 5,
            'comment' => '',
        ])
        ->assertRedirect(route('study-plans.reviews.index', $rootPlan));

    $review->refresh();
    expect($review->rating)->toBe(5)
        ->and($review->comment)->toBeNull();

    // 3. Update to both stars + comment
    $this->actingAs($importer)
        ->post(route('study-plans.reviews.store', $rootPlan), [
            'rating' => 4,
            'comment' => 'Ottimi quiz e ordine logico.',
        ])
        ->assertRedirect(route('study-plans.reviews.index', $rootPlan));

    $review->refresh();
    expect($review->rating)->toBe(4)
        ->and($review->comment)->toBe('Ottimi quiz e ordine logico.');

    // 4. Delete review
    $this->actingAs($importer)
        ->delete(route('study-plans.reviews.destroy', ['studyPlan' => $rootPlan, 'review' => $review]))
        ->assertRedirect(route('study-plans.reviews.index', $rootPlan));

    expect(StudyPlanReview::query()->count())->toBe(0);
});

test('DemoDataSeeder populates full demo dataset idempotently', function (): void {
    Storage::fake('s3');

    $this->seed(DemoDataSeeder::class);
    $firstUserCount = User::query()->count();
    $firstPlanCount = StudyPlan::query()->count();
    $firstReviewCount = StudyPlanReview::query()->count();

    // Running twice must remain idempotent
    $this->seed(DemoDataSeeder::class);

    expect(User::query()->count())->toBe($firstUserCount)
        ->and(StudyPlan::query()->count())->toBe($firstPlanCount)
        ->and(StudyPlanReview::query()->count())->toBe($firstReviewCount)
        ->and($firstReviewCount)->toBeGreaterThanOrEqual(1);
});
