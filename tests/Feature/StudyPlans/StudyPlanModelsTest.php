<?php

declare(strict_types=1);

use App\Enums\StudyItemStatus;
use App\Models\Course;
use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\StudyPlanItem;
use App\Models\StudyPlanItemState;
use App\Models\StudyPlanProgress;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('StudyPlan manages ordered items, cloning links, scopes and author nullOnDelete', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $cloner = User::factory()->create();

    $plan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $author->id,
        'spaced_retrieval_enabled' => true,
        'is_public' => true,
    ]);
    $privatePlan = StudyPlan::factory()->privatePlan()->create(['course_id' => $course->id]);

    $clonedPlan = StudyPlan::factory()->create([
        'course_id' => $course->id,
        'author_id' => $cloner->id,
        'source_study_plan_id' => $plan->id,
    ]);

    $material1 = Material::factory()->create(['course_id' => $course->id]);
    $material2 = Material::factory()->create(['course_id' => $course->id]);

    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $material2->id, 'position' => 2]);
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'material_id' => $material1->id, 'position' => 1]);

    $loaded = StudyPlan::query()->with(['items.material', 'clonedPlans'])->findOrFail($plan->id);

    expect($loaded->items->pluck('position')->all())->toBe([1, 2])
        ->and($loaded->clonedPlans->pluck('id')->all())->toBe([$clonedPlan->id])
        ->and(StudyPlan::query()->forCourse($course->id)->visible()->pluck('id')->all())
        ->toContain($plan->id, $clonedPlan->id)
        ->not->toContain($privatePlan->id);

    $author->delete();
    expect($plan->fresh()?->author_id)->toBeNull();
});

test('StudyPlanProgress and StudyPlanItemState track sequential unlock status and dueForReview scope', function (): void {
    $course = Course::factory()->create();
    $student = User::factory()->create();
    $plan = StudyPlan::factory()->create(['course_id' => $course->id]);
    $item1 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);
    $item2 = StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 2]);

    $progress = StudyPlanProgress::factory()->create([
        'study_plan_id' => $plan->id,
        'user_id' => $student->id,
        'completion_percentage' => 50.0,
        'average_quiz_score' => 85.5,
    ]);

    $state1 = StudyPlanItemState::factory()->completed()->create([
        'study_plan_progress_id' => $progress->id,
        'study_plan_item_id' => $item1->id,
        'last_page_viewed' => 12,
        'consecutive_quiz_passes' => 2,
        'next_review_date' => now()->subHour(),
    ]);
    $state2 = StudyPlanItemState::factory()->unlocked()->create([
        'study_plan_progress_id' => $progress->id,
        'study_plan_item_id' => $item2->id,
        'next_review_date' => now()->addDays(3),
    ]);

    expect($progress->fresh()?->completion_percentage)->toBe(50.0)
        ->and($progress->fresh()?->average_quiz_score)->toBe(85.5)
        ->and($state1->fresh()?->status)->toBe(StudyItemStatus::Completed)
        ->and($state1->isCompleted())->toBeTrue()
        ->and($state2->isUnlocked())->toBeTrue()
        ->and(StudyPlanItemState::query()->dueForReview()->pluck('id')->all())->toBe([$state1->id]);

    $student->delete();
    expect(StudyPlanProgress::query()->whereKey($progress->id)->exists())->toBeFalse()
        ->and(StudyPlanItemState::query()->whereKey($state1->id)->exists())->toBeFalse();
});

test('study_plan_items enforces unique position per study plan', function (): void {
    $plan = StudyPlan::factory()->create();
    StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]);

    expect(fn () => StudyPlanItem::factory()->create(['study_plan_id' => $plan->id, 'position' => 1]))
        ->toThrow(QueryException::class);
});

test('study_plan_progresses enforces unique user per study plan', function (): void {
    $plan = StudyPlan::factory()->create();
    $user = User::factory()->create();
    StudyPlanProgress::factory()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id]);

    expect(fn () => StudyPlanProgress::factory()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id]))
        ->toThrow(QueryException::class);
});
