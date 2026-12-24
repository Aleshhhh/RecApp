<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\DegreeProgram;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Materials\EnrollmentService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class RegistrationService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    /**
     * @return Collection<int, DegreeProgram>
     */
    public function activeDegreePrograms(): Collection
    {
        return DegreeProgram::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'department', 'duration_years']);
    }

    /**
     * @param  array{
     *     first: string,
     *     last: string,
     *     username: string,
     *     email: string,
     *     password: string,
     *     degree_program_id: int|string,
     *     enrollment_year?: int|string|null,
     *     matriculation_number?: string|null
     * }  $data
     */
    public function register(array $data, ?string $ipAddress = null, ?string $userAgent = null): User
    {
        $user = DB::transaction(function () use ($data, $ipAddress, $userAgent): User {
            $degreeProgram = DegreeProgram::query()
                ->active()
                ->findOrFail((int) $data['degree_program_id']);

            $user = User::query()->create([
                'name' => trim($data['first'].' '.$data['last']),
                'username' => $data['username'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => UserRole::Student,
                'is_active' => true,
            ]);

            StudentProfile::query()->create([
                'user_id' => $user->id,
                'degree_program_id' => $degreeProgram->id,
                'enrollment_year' => isset($data['enrollment_year']) && $data['enrollment_year'] !== ''
                    ? (int) $data['enrollment_year']
                    : null,
                'matriculation_number' => $data['matriculation_number'] ?? null,
            ]);

            $enrolledCoursesCount = $this->enrollmentService->enrollInDegreeProgramCourses($user, $degreeProgram);

            AccessLog::query()->create([
                'user_id' => $user->id,
                'email' => $user->email,
                'status' => AccessStatus::Allowed,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.registered',
                'level' => 'info',
                'description' => sprintf('Nuovo studente registrato nel CdL [%s].', $degreeProgram->name),
                'context' => [
                    'degree_program_id' => $degreeProgram->id,
                    'auto_enrolled_courses_count' => $enrolledCoursesCount,
                ],
                'ip_address' => $ipAddress,
            ]);

            return $user;
        });

        return $user;
    }

    public function recordInitialLogin(User $user, ?string $ipAddress = null): void
    {
        UserLoggedIn::dispatch($user->id, new DateTimeImmutable, $ipAddress);
    }
}
