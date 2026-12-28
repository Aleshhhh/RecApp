<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\CourseArchive;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use App\Models\User;
use App\Support\SearchPattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class AdminDashboardService
{
    /**
     * @return array{
     *     total_users: int,
     *     active_students: int,
     *     total_parameters: int,
     *     total_event_logs: int,
     *     denied_accesses_24h: int,
     *     archived_courses: int
     * }
     */
    public function stats(): array
    {
        $userStats = User::query()
            ->selectRaw('COUNT(*) AS total_users, SUM(CASE WHEN role = ? AND is_active = ? THEN 1 ELSE 0 END) AS active_students', [UserRole::Student->value, true])
            ->first();

        return [
            'total_users' => (int) ($userStats?->getAttribute('total_users') ?? 0),
            'active_students' => (int) ($userStats?->getAttribute('active_students') ?? 0),
            'total_parameters' => SystemParameter::query()->count(),
            'total_event_logs' => SystemEventLog::query()->count(),
            'denied_accesses_24h' => AccessLog::query()
                ->where('status', AccessStatus::Denied->value)
                ->where('created_at', '>=', now()->subDay())
                ->count(),
            'archived_courses' => CourseArchive::query()->count(),
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Course>
     */
    public function courses(?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = Course::query()
            ->with(['degreeProgram', 'archive.archivedBy'])
            ->withCount(['materials', 'studyPlans', 'threads', 'enrollments'])
            ->orderBy('code');

        if ($search !== null && trim($search) !== '') {
            $term = SearchPattern::contains($search);
            $query->where(static function ($q) use ($term): void {
                $q->where('name', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term);
            });
        }

        return $query->paginate($perPage, ['*'], 'courses_page')
            ->withQueryString()
            ->fragment('insegnamenti');
    }

    /**
     * @return Collection<int, SystemParameter>
     */
    public function parameters(): Collection
    {
        return SystemParameter::query()
            ->with('updatedBy')
            ->orderBy('key')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, SystemEventLog>
     */
    public function eventLogs(?string $eventType = null, ?string $level = null, ?string $search = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = SystemEventLog::query()
            ->with('actor')
            ->latest('id');

        if ($eventType !== null && trim($eventType) !== '') {
            $query->where('event_type', trim($eventType));
        }

        if ($level !== null && trim($level) !== '') {
            $query->where('level', trim($level));
        }

        if ($search !== null && trim($search) !== '') {
            $term = SearchPattern::contains($search);
            $query->where(static function ($q) use ($term): void {
                $q->where('description', 'ilike', $term)
                    ->orWhere('event_type', 'ilike', $term);
            });
        }

        return $query->paginate($perPage)->withQueryString()->fragment('log-eventi');
    }

    /**
     * @return Collection<int, AccessLog>
     */
    public function recentAccessLogs(int $limit = 20): Collection
    {
        return AccessLog::query()
            ->with('user')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return list<string>
     */
    public function distinctEventTypes(): array
    {
        $types = SystemEventLog::query()
            ->select('event_type')
            ->distinct()
            ->orderBy('event_type')
            ->pluck('event_type')
            ->all();

        $result = [];
        foreach ($types as $type) {
            if (is_string($type)) {
                $result[] = $type;
            }
        }

        return $result;
    }
}
