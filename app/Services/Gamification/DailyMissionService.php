<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Contracts\SystemParameterContract;
use App\Enums\GamificationEventType;
use App\Models\DailyMission;
use App\Models\DailyMissionTemplate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class DailyMissionService
{
    public const string ROME_TIMEZONE = 'Europe/Rome';

    public function __construct(
        private readonly SystemParameterContract $parameters,
    ) {}

    public function assignForDate(?CarbonImmutable $date = null): int
    {
        $romeDate = ($date ?? CarbonImmutable::now(self::ROME_TIMEZONE))->setTimezone(self::ROME_TIMEZONE);
        $missionDate = $romeDate->toDateString();

        /** @var Collection<int, DailyMissionTemplate> $templates */
        $templates = DailyMissionTemplate::query()
            ->active()
            ->orderBy('id')
            ->get();

        if ($templates->isEmpty()) {
            return 0;
        }

        $targetMissionCount = max(1, $this->parameters->getInt('gamification.daily_missions.count', 3));
        $created = 0;

        User::query()
            ->students()
            ->active()
            ->orderBy('id')
            ->chunkById(200, function (Collection $students) use ($templates, $missionDate, $targetMissionCount, &$created): void {
                foreach ($students as $student) {
                    $created += $this->assignMissingForUser($student, $templates, $missionDate, $targetMissionCount);
                }
            });

        return $created;
    }

    /**
     * @return Collection<int, DailyMission>
     */
    public function ensureAssignedForUser(User $user, ?CarbonImmutable $date = null): Collection
    {
        if (! $user->isStudent() || ! $user->is_active) {
            return new Collection;
        }

        $romeDate = ($date ?? CarbonImmutable::now(self::ROME_TIMEZONE))->setTimezone(self::ROME_TIMEZONE);
        $missionDate = $romeDate->toDateString();

        /** @var Collection<int, DailyMissionTemplate> $templates */
        $templates = DailyMissionTemplate::query()
            ->active()
            ->orderBy('id')
            ->get();

        if ($templates->isNotEmpty()) {
            $targetMissionCount = max(1, $this->parameters->getInt('gamification.daily_missions.count', 3));
            $this->assignMissingForUser($user, $templates, $missionDate, $targetMissionCount);
        }

        /** @var Collection<int, DailyMission> $missions */
        $missions = DailyMission::query()
            ->where('user_id', $user->id)
            ->whereDate('mission_date', $missionDate)
            ->with('template')
            ->orderBy('id')
            ->get();

        return $missions;
    }

    /**
     * Evaluate daily mission progression inside GamificationEngineService's locked transaction.
     *
     * @return array{
     *     completed_missions: list<array{id: int, title: string, points: int}>,
     *     points_awarded: int,
     *     all_completed_bonus: int
     * }
     */
    public function recordProgress(User $user, GamificationEventType $eventType, CarbonImmutable $romeTime): array
    {
        if (! $user->isStudent() || ! $user->is_active) {
            return [
                'completed_missions' => [],
                'points_awarded' => 0,
                'all_completed_bonus' => 0,
            ];
        }

        $missionDate = $romeTime->setTimezone(self::ROME_TIMEZONE)->toDateString();

        /** @var Collection<int, DailyMissionTemplate> $templates */
        $templates = DailyMissionTemplate::query()
            ->active()
            ->orderBy('id')
            ->get();

        if ($templates->isEmpty()) {
            return [
                'completed_missions' => [],
                'points_awarded' => 0,
                'all_completed_bonus' => 0,
            ];
        }

        $targetMissionCount = max(1, $this->parameters->getInt('gamification.daily_missions.count', 3));
        $this->assignMissingForUser($user, $templates, $missionDate, $targetMissionCount);

        /** @var Collection<int, DailyMission> $missions */
        $missions = DailyMission::query()
            ->where('user_id', $user->id)
            ->whereDate('mission_date', $missionDate)
            ->with('template')
            ->lockForUpdate()
            ->orderBy('id')
            ->get();

        if ($missions->isEmpty()) {
            return [
                'completed_missions' => [],
                'points_awarded' => 0,
                'all_completed_bonus' => 0,
            ];
        }

        $completedMissions = [];
        $missionPoints = 0;

        foreach ($missions as $mission) {
            $template = $mission->template;
            if ($template === null || $mission->isCompleted() || $template->event_type !== $eventType) {
                continue;
            }

            $newProgress = min($mission->target_count, $mission->progress_count + 1);
            $updates = ['progress_count' => $newProgress];

            if ($newProgress >= $mission->target_count) {
                $reward = max(0, $template->reward_points);
                $updates['completed_at'] = $romeTime;
                $updates['points_awarded'] = $reward;

                $missionPoints += $reward;
                $completedMissions[] = [
                    'id' => $mission->id,
                    'title' => $template->title,
                    'points' => $reward,
                ];
            }

            $mission->update($updates);
        }

        $allCompletedBonus = 0;
        if ($completedMissions !== [] && $missions->every(static fn (DailyMission $m): bool => $m->isCompleted())) {
            $allCompletedBonus = max(0, $this->parameters->getInt('gamification.daily_missions.all_completed_bonus', 25));
        }

        return [
            'completed_missions' => $completedMissions,
            'points_awarded' => $missionPoints + $allCompletedBonus,
            'all_completed_bonus' => $allCompletedBonus,
        ];
    }

    /**
     * @return array{
     *     date: string,
     *     completed_count: int,
     *     total_count: int,
     *     all_completed: bool,
     *     all_completed_bonus: int,
     *     missions: list<array{
     *         id: int,
     *         slug: string,
     *         title: string,
     *         description: string,
     *         icon_key: string,
     *         event_type: string,
     *         progress_count: int,
     *         target_count: int,
     *         progress_percent: int,
     *         reward_points: int,
     *         points_awarded: int,
     *         completed: bool,
     *         completed_at: CarbonImmutable|null
     *     }>
     * }
     */
    public function summaryForUser(User $user, ?CarbonImmutable $date = null): array
    {
        $romeDate = ($date ?? CarbonImmutable::now(self::ROME_TIMEZONE))->setTimezone(self::ROME_TIMEZONE);
        $missions = $this->ensureAssignedForUser($user, $romeDate);
        $bonus = max(0, $this->parameters->getInt('gamification.daily_missions.all_completed_bonus', 25));

        $rows = [];
        $completedCount = 0;

        foreach ($missions as $mission) {
            $template = $mission->template;
            if ($template === null) {
                continue;
            }

            $isCompleted = $mission->isCompleted();
            if ($isCompleted) {
                $completedCount++;
            }

            $rows[] = [
                'id' => $mission->id,
                'slug' => $template->slug,
                'title' => $template->title,
                'description' => $template->description,
                'icon_key' => $template->icon_key,
                'event_type' => $template->event_type->value,
                'progress_count' => $mission->progress_count,
                'target_count' => $mission->target_count,
                'progress_percent' => $mission->progressPercent(),
                'reward_points' => $template->reward_points,
                'points_awarded' => $mission->points_awarded,
                'completed' => $isCompleted,
                'completed_at' => $mission->completed_at,
            ];
        }

        $totalCount = count($rows);

        return [
            'date' => $romeDate->toDateString(),
            'completed_count' => $completedCount,
            'total_count' => $totalCount,
            'all_completed' => $totalCount > 0 && $completedCount === $totalCount,
            'all_completed_bonus' => $bonus,
            'missions' => $rows,
        ];
    }

    /**
     * @param  Collection<int, DailyMissionTemplate>  $templates
     */
    private function assignMissingForUser(
        User $user,
        Collection $templates,
        string $missionDate,
        int $targetMissionCount,
    ): int {
        /** @var Collection<int, DailyMission> $existing */
        $existing = DailyMission::query()
            ->where('user_id', $user->id)
            ->whereDate('mission_date', $missionDate)
            ->with('template')
            ->get();

        $missing = $targetMissionCount - $existing->count();
        if ($missing <= 0) {
            return 0;
        }

        $usedTemplateIds = [];
        $usedEventTypes = [];
        foreach ($existing as $row) {
            $usedTemplateIds[] = $row->daily_mission_template_id;
            if ($row->template !== null) {
                $usedEventTypes[] = $row->template->event_type->value;
            }
        }

        $available = $templates
            ->filter(static fn (DailyMissionTemplate $template): bool => ! in_array($template->id, $usedTemplateIds, true))
            ->values()
            ->all();

        if ($available === []) {
            return 0;
        }

        // Deterministic per-(user, date) ordering so repeated runs stay stable and fair.
        usort(
            $available,
            static fn (DailyMissionTemplate $a, DailyMissionTemplate $b): int => crc32($user->id.'|'.$missionDate.'|'.$a->slug)
                <=> crc32($user->id.'|'.$missionDate.'|'.$b->slug),
        );

        $selected = [];
        $fallback = [];

        foreach ($available as $template) {
            if (! in_array($template->event_type->value, $usedEventTypes, true)) {
                $selected[] = $template;
                $usedEventTypes[] = $template->event_type->value;
            } else {
                $fallback[] = $template;
            }

            if (count($selected) >= $missing) {
                break;
            }
        }

        foreach ($fallback as $template) {
            if (count($selected) >= $missing) {
                break;
            }
            $selected[] = $template;
        }

        $now = now();
        $rows = [];
        foreach ($selected as $template) {
            $rows[] = [
                'user_id' => $user->id,
                'daily_mission_template_id' => $template->id,
                'mission_date' => $missionDate,
                'progress_count' => 0,
                'target_count' => $template->target_count,
                'points_awarded' => 0,
                'completed_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            return 0;
        }

        return DB::table('daily_missions')->insertOrIgnore($rows);
    }
}
