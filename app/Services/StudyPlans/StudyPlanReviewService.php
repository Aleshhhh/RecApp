<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Models\StudyPlan;
use App\Models\StudyPlanProgress;
use App\Models\StudyPlanReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class StudyPlanReviewService
{
    public const float MIN_COMPLETION_PERCENT = 20.0;

    /**
     * Resolves the canonical (root) study plan where reviews are aggregated.
     */
    public function canonicalPlan(StudyPlan $studyPlan): StudyPlan
    {
        if ($studyPlan->source_study_plan_id === null) {
            return $studyPlan;
        }

        $root = StudyPlan::query()->with(['course.archive', 'author'])->find($studyPlan->source_study_plan_id);

        return $root ?? $studyPlan;
    }

    /**
     * Checks whether a user has actually imported this study plan AND completed at least 20% of it.
     *
     * @return array{
     *     can_review: bool,
     *     has_imported: bool,
     *     completion_percentage: float,
     *     reason: string|null,
     *     canonical_plan: StudyPlan
     * }
     */
    public function eligibility(User $user, StudyPlan $studyPlan): array
    {
        $canonical = $this->canonicalPlan($studyPlan);
        $canonical->loadMissing('course.archive');

        if ($canonical->course !== null && $canonical->course->isArchived()) {
            return [
                'can_review' => false,
                'has_imported' => false,
                'completion_percentage' => 0.0,
                'reason' => 'Questo insegnamento è archiviato in sola lettura storica.',
                'canonical_plan' => $canonical,
            ];
        }

        if ($canonical->author_id === $user->id) {
            return [
                'can_review' => false,
                'has_imported' => false,
                'completion_percentage' => 0.0,
                'reason' => 'Non puoi recensire un piano di studio creato da te.',
                'canonical_plan' => $canonical,
            ];
        }

        $importedPlanIds = StudyPlan::query()
            ->where('source_study_plan_id', $canonical->id)
            ->where('author_id', $user->id)
            ->pluck('id')
            ->all();

        if ($importedPlanIds === []) {
            return [
                'can_review' => false,
                'has_imported' => false,
                'completion_percentage' => 0.0,
                'reason' => sprintf(
                    'Puoi recensire questo piano solo dopo averlo importato nella tua area e utilizzato almeno al %d%%.',
                    (int) self::MIN_COMPLETION_PERCENT,
                ),
                'canonical_plan' => $canonical,
            ];
        }

        $maxProgress = StudyPlanProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('study_plan_id', $importedPlanIds)
            ->max('completion_percentage');

        $completionPercentage = is_numeric($maxProgress) ? round((float) $maxProgress, 1) : 0.0;

        if ($completionPercentage < self::MIN_COMPLETION_PERCENT) {
            return [
                'can_review' => false,
                'has_imported' => true,
                'completion_percentage' => $completionPercentage,
                'reason' => sprintf(
                    'Hai importato questo piano e completato il %s%%: raggiungi almeno il %d%% per poter lasciare una recensione.',
                    str_replace('.', ',', (string) $completionPercentage),
                    (int) self::MIN_COMPLETION_PERCENT,
                ),
                'canonical_plan' => $canonical,
            ];
        }

        return [
            'can_review' => true,
            'has_imported' => true,
            'completion_percentage' => $completionPercentage,
            'reason' => null,
            'canonical_plan' => $canonical,
        ];
    }

    /**
     * @return array{
     *     average_rating: float|null,
     *     ratings_count: int,
     *     reviews_count: int,
     *     distribution: array<int, int>,
     *     reviews: Collection<int, StudyPlanReview>,
     *     user_review: StudyPlanReview|null,
     *     canonical_plan: StudyPlan
     * }
     */
    public function summaryForStudyPlan(StudyPlan $studyPlan, User $viewer): array
    {
        $canonical = $this->canonicalPlan($studyPlan);

        /** @var Collection<int, StudyPlanReview> $reviews */
        $reviews = StudyPlanReview::query()
            ->where('study_plan_id', $canonical->id)
            ->with('user')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0;
        $ratingsCount = 0;
        $userReview = null;

        foreach ($reviews as $review) {
            if ($review->rating !== null && array_key_exists($review->rating, $distribution)) {
                $distribution[$review->rating]++;
                $sum += $review->rating;
                $ratingsCount++;
            }

            if ($review->user_id === $viewer->id) {
                $userReview = $review;
            }
        }

        return [
            'average_rating' => $ratingsCount > 0 ? round($sum / $ratingsCount, 2) : null,
            'ratings_count' => $ratingsCount,
            'reviews_count' => $reviews->count(),
            'distribution' => $distribution,
            'reviews' => $reviews,
            'user_review' => $userReview,
            'canonical_plan' => $canonical,
        ];
    }

    /**
     * @return array{review: StudyPlanReview, created: bool}
     */
    public function upsert(User $user, StudyPlan $studyPlan, ?int $rating, ?string $comment = null): array
    {
        $eligibility = $this->eligibility($user, $studyPlan);

        if (! $eligibility['can_review']) {
            abort(403, $eligibility['reason'] ?? 'Non puoi recensire questo piano di studio.');
        }

        $cleanComment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        if ($rating === null && $cleanComment === null) {
            abort(422, 'Inserisci almeno una valutazione in stelle o un commento.');
        }

        $review = StudyPlanReview::query()->updateOrCreate(
            ['study_plan_id' => $eligibility['canonical_plan']->id, 'user_id' => $user->id],
            ['rating' => $rating, 'comment' => $cleanComment],
        );

        return [
            'review' => $review->load('user'),
            'created' => $review->wasRecentlyCreated,
        ];
    }

    public function delete(StudyPlanReview $review): void
    {
        $review->loadMissing('studyPlan.course.archive');

        if ($review->studyPlan?->course?->isArchived() === true) {
            abort(403, 'Questo insegnamento è archiviato in sola lettura storica.');
        }

        $review->delete();
    }
}
