<?php

declare(strict_types=1);

namespace App\Services\Materials;

use App\Contracts\EnrollmentCheckerContract;
use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class MaterialReviewService
{
    public function __construct(
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    /**
     * @return array{
     *     average_rating: float|null,
     *     reviews_count: int,
     *     distribution: array<int, int>,
     *     reviews: Collection<int, MaterialReview>,
     *     user_review: MaterialReview|null
     * }
     */
    public function summaryForMaterial(Material $material, User $viewer): array
    {
        /** @var Collection<int, MaterialReview> $reviews */
        $reviews = MaterialReview::query()
            ->where('material_id', $material->id)
            ->with('user')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;
        $userReview = null;

        foreach ($reviews as $review) {
            $rating = $review->rating;
            if (array_key_exists($rating, $distribution)) {
                $distribution[$rating]++;
            }
            $sum += $rating;

            if ($review->user_id === $viewer->id) {
                $userReview = $review;
            }
        }

        $count = $reviews->count();

        return [
            'average_rating' => $count > 0 ? round($sum / $count, 2) : null,
            'reviews_count' => $count,
            'distribution' => $distribution,
            'reviews' => $reviews,
            'user_review' => $userReview,
        ];
    }

    /**
     * @return array{review: MaterialReview, created: bool}
     */
    public function upsert(User $user, Material $material, int $rating, ?string $comment = null): array
    {
        $material->loadMissing('course.archive');

        if ($material->course !== null && $material->course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        if ($material->author_id === $user->id) {
            abort(403, 'Non puoi recensire un materiale che hai caricato tu.');
        }

        if (! $user->isAdmin() && ! $this->enrollmentChecker->isEnrolled($user->id, $material->course_id)) {
            abort(403, 'Devi essere iscritto al corso per valutare questo materiale.');
        }

        $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        return DB::transaction(static function () use ($user, $material, $rating, $cleanComment): array {
            $existing = MaterialReview::query()
                ->where('material_id', $material->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                $existing->update([
                    'rating' => $rating,
                    'comment' => $cleanComment,
                ]);

                return [
                    'review' => $existing->fresh(['user']) ?? $existing,
                    'created' => false,
                ];
            }

            $review = MaterialReview::query()->create([
                'material_id' => $material->id,
                'user_id' => $user->id,
                'rating' => $rating,
                'comment' => $cleanComment,
            ]);

            return [
                'review' => $review->load('user'),
                'created' => true,
            ];
        });
    }

    public function delete(MaterialReview $review): void
    {
        $review->loadMissing('material.course.archive');
        $course = $review->material?->course;

        if ($course !== null && $course->isArchived()) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        $review->delete();
    }
}
