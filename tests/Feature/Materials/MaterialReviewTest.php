<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\User;
use App\Services\Identity\ProfileService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('enrolled peer can create, update idempotently, view stats and delete material review', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    $otherPeer = User::factory()->create();

    foreach ([$author, $peer, $otherPeer] as $user) {
        CourseEnrollment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    }

    $material = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);

    // Create review via JSON
    $createResponse = $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), [
            'rating' => 4,
            'comment' => 'Molto chiaro ed essenziale.',
        ])
        ->assertCreated()
        ->assertJsonPath('rating', 4)
        ->assertJsonPath('created', true);

    $reviewId = (int) $createResponse->json('review_id');

    // Update own review without creating duplicate row
    $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), [
            'rating' => 5,
            'comment' => 'Ottimo dopo il ripasso finale.',
        ])
        ->assertOk()
        ->assertJsonPath('review_id', $reviewId)
        ->assertJsonPath('rating', 5)
        ->assertJsonPath('created', false);

    expect(MaterialReview::query()->where('material_id', $material->id)->count())->toBe(1);

    // Second peer adds a 3-star review -> average 4.00
    $this->actingAs($otherPeer)
        ->post(route('materials.reviews.store', $material), [
            'rating' => 3,
            'comment' => 'Buono ma mancano due esempi.',
        ])
        ->assertRedirect(route('materials.reviews.index', $material));

    $this->actingAs($peer)
        ->getJson(route('materials.reviews.index', $material))
        ->assertOk()
        ->assertJsonPath('average_rating', 4)
        ->assertJsonPath('reviews_count', 2)
        ->assertJsonPath('distribution.5', 1)
        ->assertJsonPath('distribution.3', 1);

    $this->actingAs($peer)
        ->get(route('materials.reviews.index', $material))
        ->assertOk()
        ->assertSee('Ottimo dopo il ripasso finale.')
        ->assertSee('4,0');

    // PostgreSQL view reflects exact aggregate
    $stats = DB::table('v_material_rating_stats')->where('material_id', $material->id)->first();
    expect($stats)->not->toBeNull()
        ->and((int) $stats->reviews_count)->toBe(2)
        ->and((float) $stats->average_rating)->toBe(4.0);

    // Delete own review
    $this->actingAs($peer)
        ->deleteJson(route('materials.reviews.destroy', ['material' => $material, 'review' => $reviewId]))
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(MaterialReview::query()->whereKey($reviewId)->exists())->toBeFalse();
});

test('review authorization enforces enrollment, forbids self-review, restricts deletion, and blocks archived courses', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();
    $otherPeer = User::factory()->create();
    $outsider = User::factory()->create();
    $admin = User::factory()->admin()->create();

    foreach ([$author, $peer, $otherPeer] as $user) {
        CourseEnrollment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    }

    $material = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);

    // Guest redirected
    $this->get(route('materials.reviews.index', $material))->assertRedirect(route('identity.login'));
    $this->post(route('materials.reviews.store', $material), ['rating' => 5])->assertRedirect(route('identity.login'));

    // Outsider forbidden
    $this->actingAs($outsider)->get(route('materials.reviews.index', $material))->assertForbidden();
    $this->actingAs($outsider)->postJson(route('materials.reviews.store', $material), ['rating' => 5])->assertForbidden();

    // Author cannot review own material
    $this->actingAs($author)
        ->postJson(route('materials.reviews.store', $material), ['rating' => 5])
        ->assertForbidden();

    // Peer creates review; other peer cannot delete it
    $review = MaterialReview::factory()->create([
        'material_id' => $material->id,
        'user_id' => $peer->id,
        'rating' => 4,
    ]);

    $this->actingAs($otherPeer)
        ->deleteJson(route('materials.reviews.destroy', ['material' => $material, 'review' => $review]))
        ->assertForbidden();

    // Archiving blocks create and delete while keeping read allowed
    CourseArchive::factory()->create(['course_id' => $course->id, 'archived_by_user_id' => $admin->id]);

    $this->actingAs($otherPeer)
        ->get(route('materials.reviews.index', $material))
        ->assertOk()
        ->assertSee('sola lettura storica');

    $this->actingAs($otherPeer)
        ->postJson(route('materials.reviews.store', $material), ['rating' => 5])
        ->assertForbidden();

    $this->actingAs($peer)
        ->deleteJson(route('materials.reviews.destroy', ['material' => $material, 'review' => $review]))
        ->assertForbidden();

    // Admin can delete after restore
    CourseArchive::query()->where('course_id', $course->id)->delete();
    $this->actingAs($admin)
        ->deleteJson(route('materials.reviews.destroy', ['material' => $material, 'review' => $review]))
        ->assertOk();
});

test('review validation, honeypot, and DB check constraint reject invalid ratings', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $peer = User::factory()->create();

    CourseEnrollment::factory()->create(['user_id' => $author->id, 'course_id' => $course->id]);
    CourseEnrollment::factory()->create(['user_id' => $peer->id, 'course_id' => $course->id]);

    $material = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id]);

    $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), ['rating' => 0])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rating');

    $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), ['rating' => 6])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('rating');

    $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), [
            'rating' => 5,
            'comment' => str_repeat('a', 1001),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('comment');

    $this->actingAs($peer)
        ->postJson(route('materials.reviews.store', $material), [
            'website_url' => 'https://spam.example',
            'rating' => 5,
        ])
        ->assertUnprocessable();

    expect(fn () => MaterialReview::factory()->create([
        'material_id' => $material->id,
        'user_id' => $peer->id,
        'rating' => 9,
    ]))->toThrow(QueryException::class);
});

test('material search supports sorting by rating, filtering by min_rating, and GDPR cascade', function (): void {
    $course = Course::factory()->create();
    $author = User::factory()->create();
    $viewer = User::factory()->create();
    $reviewer = User::factory()->create();

    foreach ([$author, $viewer, $reviewer] as $user) {
        CourseEnrollment::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
    }

    $topRated = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id, 'title' => 'Top Rated']);
    $lowRated = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id, 'title' => 'Low Rated']);
    $unrated = Material::factory()->create(['course_id' => $course->id, 'author_id' => $author->id, 'title' => 'Unrated']);

    MaterialReview::factory()->create(['material_id' => $topRated->id, 'user_id' => $reviewer->id, 'rating' => 5]);
    MaterialReview::factory()->create(['material_id' => $lowRated->id, 'user_id' => $reviewer->id, 'rating' => 2]);

    $this->actingAs($viewer)
        ->getJson(route('materials.index', ['course' => $course->id, 'sort' => 'rating']))
        ->assertOk()
        ->assertJsonPath('materials.0.id', $topRated->id)
        ->assertJsonPath('materials.1.id', $lowRated->id)
        ->assertJsonPath('materials.2.id', $unrated->id);

    $this->actingAs($viewer)
        ->getJson(route('materials.index', ['course' => $course->id, 'min_rating' => 4]))
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('materials.0.id', $topRated->id);

    // GDPR deletion cascades reviewer's reviews
    app(ProfileService::class)->deleteAccountGdpr($reviewer);
    expect(MaterialReview::query()->count())->toBe(0);
});
