<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Exceptions\InvalidEmailTokenException;
use App\Mail\Identity\VerifyRegistrationMail;
use App\Models\AccessLog;
use App\Models\Course;
use App\Models\DegreeProgram;
use App\Models\StudentAcademicYear;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Materials\EnrollmentService;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class RegistrationService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
        private readonly SignedEmailTokenService $tokenService,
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
     * @param  Collection<int, DegreeProgram>  $degreePrograms
     * @return array<int, list<array{id: int, code: string, name: string, credits: int, year_of_study: int, semester: int}>>
     */
    public function coursesByDegreeProgram(Collection $degreePrograms): array
    {
        $programIds = array_map(
            static fn (mixed $id): int => (int) $id,
            $degreePrograms->pluck('id')->all(),
        );

        if ($programIds === []) {
            return [];
        }

        /** @var array<int, list<array{id: int, code: string, name: string, credits: int, year_of_study: int, semester: int}>> $grouped */
        $grouped = [];
        foreach ($programIds as $programId) {
            $grouped[$programId] = [];
        }

        $courses = Course::query()
            ->active()
            ->notArchived()
            ->with('degreePrograms:id')
            ->where(static function (Builder $query) use ($programIds): void {
                $query->whereIn('courses.degree_program_id', $programIds)
                    ->orWhereHas('degreePrograms', static function (Builder $pivotQuery) use ($programIds): void {
                        $pivotQuery->whereIn('degree_programs.id', $programIds);
                    });
            })
            ->orderBy('year_of_study')
            ->orderBy('semester')
            ->orderBy('name')
            ->get(['id', 'degree_program_id', 'code', 'name', 'credits', 'year_of_study', 'semester']);

        /** @var array<string, int> $yearOverrides */
        $yearOverrides = [];
        $overrideRows = DB::table('course_program_years')
            ->whereIn('degree_program_id', $programIds)
            ->get(['course_id', 'degree_program_id', 'year_of_study']);

        foreach ($overrideRows as $row) {
            if (is_numeric($row->course_id) && is_numeric($row->degree_program_id) && is_numeric($row->year_of_study)) {
                $yearOverrides[((int) $row->degree_program_id).':'.((int) $row->course_id)] = (int) $row->year_of_study;
            }
        }

        foreach ($courses as $course) {
            $attachedProgramIds = array_map(
                static fn (mixed $id): int => (int) $id,
                $course->degreePrograms->pluck('id')->all(),
            );
            $attachedProgramIds[] = $course->degree_program_id;
            $uniqueProgramIds = array_values(array_unique($attachedProgramIds));

            foreach ($uniqueProgramIds as $programId) {
                if (array_key_exists($programId, $grouped)) {
                    $overrideKey = $programId.':'.$course->id;
                    $grouped[$programId][] = [
                        'id' => $course->id,
                        'code' => $course->code,
                        'name' => $course->name,
                        'credits' => $course->credits,
                        'year_of_study' => $yearOverrides[$overrideKey] ?? $course->year_of_study,
                        'semester' => $course->semester,
                    ];
                }
            }
        }

        foreach ($grouped as $programId => $items) {
            usort($items, static fn (array $a, array $b): int => [$a['year_of_study'], $a['semester'], $a['name']] <=> [$b['year_of_study'], $b['semester'], $b['name']]);
            $grouped[$programId] = $items;
        }

        return $grouped;
    }

    /**
     * @param  array{
     *     first: string,
     *     last: string,
     *     username: string,
     *     email: string,
     *     password: string,
     *     degree_program_id: int|string,
     *     year_of_study: int|string,
     *     previous_course_ids?: list<int|string>,
     *     enrollment_year?: int|string|null,
     *     matriculation_number?: string|null
     * }  $data
     */
    public function register(array $data, ?string $ipAddress = null, ?string $userAgent = null): User
    {
        $this->purgeExpiredUnverifiedUsers();

        $user = DB::transaction(function () use ($data, $ipAddress): User {
            $degreeProgram = DegreeProgram::query()
                ->active()
                ->findOrFail((int) $data['degree_program_id']);

            $yearOfStudy = (int) $data['year_of_study'];
            $previousCourseIds = array_values(array_unique(array_map(
                static fn (int|string $id): int => (int) $id,
                $data['previous_course_ids'] ?? [],
            )));

            $user = User::query()->create([
                'name' => trim($data['first'].' '.$data['last']),
                'username' => $data['username'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
                'role' => UserRole::Student,
                'is_active' => false,
            ]);

            $studentProfile = StudentProfile::query()->create([
                'user_id' => $user->id,
                'degree_program_id' => $degreeProgram->id,
                'enrollment_year' => isset($data['enrollment_year']) && $data['enrollment_year'] !== ''
                    ? (int) $data['enrollment_year']
                    : AcademicYearResolver::enrollmentYearForStudyYear($yearOfStudy),
                'matriculation_number' => $data['matriculation_number'] ?? null,
            ]);

            StudentAcademicYear::query()->create([
                'student_profile_id' => $studentProfile->id,
                'year_of_study' => $yearOfStudy,
            ]);

            $enrolledCoursesCount = $this->enrollmentService->enrollInDegreeProgramCourses(
                $user,
                $degreeProgram,
                $yearOfStudy,
                $previousCourseIds,
            );

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.registration_pending',
                'level' => 'info',
                'description' => sprintf('Registrazione avviata in attesa di conferma email nel CdL [%s] (%d° anno).', $degreeProgram->name, $yearOfStudy),
                'context' => [
                    'degree_program_id' => $degreeProgram->id,
                    'year_of_study' => $yearOfStudy,
                    'previous_course_ids_count' => count($previousCourseIds),
                    'auto_enrolled_courses_count' => $enrolledCoursesCount,
                ],
                'ip_address' => $ipAddress,
            ]);

            $token = $this->tokenService->issueRegistrationToken($user);
            $verificationUrl = route('identity.register.verify', ['token' => $token]);

            Mail::to($user->email)->send(new VerifyRegistrationMail(
                recipientName: $user->firstName(),
                verificationUrl: $verificationUrl,
                expiresInMinutes: $this->tokenService->ttlMinutes(),
            ));

            return $user;
        });

        return $user;
    }

    /**
     * Verifies a signed JWT registration link and activates the user.
     * If the token or pending account has expired (> 30 minutes), performs hard delete immediately.
     *
     * @throws InvalidEmailTokenException
     */
    public function verifyRegistration(string $token, ?string $ipAddress = null, ?string $userAgent = null): User
    {
        try {
            $payload = $this->tokenService->verifyToken(
                $token,
                SignedEmailTokenService::PURPOSE_EMAIL_VERIFICATION,
            );
        } catch (InvalidEmailTokenException $exception) {
            if ($exception->expired && $exception->email !== null) {
                $this->hardDeleteUnverifiedByEmail($exception->email);
            }

            throw $exception;
        }

        $user = User::query()->where('email', $payload->email)->first();

        if ($user === null) {
            throw new InvalidEmailTokenException('Account non trovato o già rimosso per scadenza del link.');
        }

        if ($user->email_verified_at !== null) {
            throw new InvalidEmailTokenException('Questo account è già stato verificato. Puoi effettuare il login.');
        }

        $cutoff = CarbonImmutable::now()->subMinutes($this->tokenService->ttlMinutes());
        if ($user->created_at !== null && $user->created_at->lessThanOrEqualTo($cutoff)) {
            $this->hardDeleteUser($user);

            throw new InvalidEmailTokenException(
                message: 'Il link di conferma è scaduto e la registrazione è stata rimossa. Registrati nuovamente.',
                expired: true,
                email: $payload->email,
            );
        }

        return DB::transaction(function () use ($user, $ipAddress, $userAgent): User {
            $user->email_verified_at = CarbonImmutable::now();
            $user->is_active = true;
            $user->save();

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
                'description' => 'Account studente verificato tramite link email firmato e attivato.',
                'ip_address' => $ipAddress,
            ]);

            return $user;
        });
    }

    /**
     * Hard-deletes all pending student registrations older than the configured TTL (default 30 minutes).
     * Pending means unverified AND inactive: an active account is never deleted here.
     */
    public function purgeExpiredUnverifiedUsers(): int
    {
        $cutoff = CarbonImmutable::now()->subMinutes($this->tokenService->ttlMinutes());

        $expiredUsers = User::query()
            ->whereNull('email_verified_at')
            ->where('is_active', false)
            ->where('role', UserRole::Student->value)
            ->where('created_at', '<=', $cutoff)
            ->get();

        $deletedCount = 0;

        foreach ($expiredUsers as $user) {
            $this->hardDeleteUser($user);
            $deletedCount++;
        }

        return $deletedCount;
    }

    public function hardDeleteUnverifiedByEmail(string $email): bool
    {
        $normalizedEmail = strtolower(trim($email));
        $cutoff = CarbonImmutable::now()->subMinutes($this->tokenService->ttlMinutes());

        $user = User::query()
            ->where('email', $normalizedEmail)
            ->whereNull('email_verified_at')
            ->where('is_active', false)
            ->where('role', UserRole::Student->value)
            ->where('created_at', '<=', $cutoff)
            ->first();

        if ($user === null) {
            return false;
        }

        $this->hardDeleteUser($user);

        return true;
    }

    public function hardDeleteUser(User $user): void
    {
        DB::transaction(static function () use ($user): void {
            SystemEventLog::query()->where('actor_user_id', $user->id)->delete();
            AccessLog::query()->where('user_id', $user->id)->delete();
            $user->delete();
        });
    }

    public function recordInitialLogin(User $user, ?string $ipAddress = null): void
    {
        UserLoggedIn::dispatch($user->id, new DateTimeImmutable, $ipAddress);
    }
}
