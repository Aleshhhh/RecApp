<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\StudentAcademicYear;
use App\Models\StudentProfile;
use App\Models\StudyPlan;
use App\Models\SystemEventLog;
use App\Models\User;
use App\Services\Materials\EnrollmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProfileService
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     username: string,
     *     enrollment_year?: int|string|null,
     *     year_of_study?: int|string|null,
     *     enroll_year_courses?: bool|int|string|null,
     *     matriculation_number?: string|null,
     *     bio?: string|null
     * }  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->update([
                'name' => $data['name'],
                'username' => $data['username'],
            ]);

            if ($user->isStudent()) {
                $profile = StudentProfile::query()
                    ->with(['degreeProgram', 'academicYear'])
                    ->firstOrNew(['user_id' => $user->id]);

                $durationYears = max(1, (int) ($profile->degreeProgram->duration_years ?? 3));
                $previousEnrollmentYear = $profile->enrollment_year;
                $previousYearOfStudy = $profile->academicYear?->year_of_study;

                $submittedEnrollmentYear = isset($data['enrollment_year']) && $data['enrollment_year'] !== ''
                    ? (int) $data['enrollment_year']
                    : null;
                $submittedYearOfStudy = isset($data['year_of_study']) && $data['year_of_study'] !== ''
                    ? (int) $data['year_of_study']
                    : null;

                $resolvedEnrollmentYear = $previousEnrollmentYear;
                $resolvedYearOfStudy = $previousYearOfStudy;

                if ($submittedYearOfStudy !== null && $submittedEnrollmentYear !== null) {
                    $yearChanged = $submittedYearOfStudy !== $previousYearOfStudy;
                    $enrollmentChanged = $submittedEnrollmentYear !== $previousEnrollmentYear;

                    if ($yearChanged && ! $enrollmentChanged) {
                        $resolvedYearOfStudy = $submittedYearOfStudy;
                        $resolvedEnrollmentYear = AcademicYearResolver::enrollmentYearForStudyYear($submittedYearOfStudy);
                    } elseif ($enrollmentChanged && ! $yearChanged) {
                        $resolvedEnrollmentYear = $submittedEnrollmentYear;
                        $resolvedYearOfStudy = AcademicYearResolver::studyYearForEnrollmentYear($submittedEnrollmentYear, $durationYears);
                    } else {
                        $resolvedYearOfStudy = $submittedYearOfStudy;
                        $resolvedEnrollmentYear = $submittedEnrollmentYear;
                    }
                } elseif ($submittedYearOfStudy !== null) {
                    $resolvedYearOfStudy = $submittedYearOfStudy;
                    $resolvedEnrollmentYear = AcademicYearResolver::enrollmentYearForStudyYear($submittedYearOfStudy);
                } elseif ($submittedEnrollmentYear !== null) {
                    $resolvedEnrollmentYear = $submittedEnrollmentYear;
                    $resolvedYearOfStudy = AcademicYearResolver::studyYearForEnrollmentYear($submittedEnrollmentYear, $durationYears);
                }

                if ($resolvedEnrollmentYear !== null) {
                    $profile->enrollment_year = $resolvedEnrollmentYear;
                }

                if (array_key_exists('matriculation_number', $data)) {
                    $profile->matriculation_number = $data['matriculation_number'];
                }

                if (array_key_exists('bio', $data)) {
                    $profile->bio = $data['bio'];
                }

                $profile->save();

                if ($resolvedYearOfStudy !== null) {
                    StudentAcademicYear::query()->updateOrCreate(
                        ['student_profile_id' => $profile->id],
                        ['year_of_study' => $resolvedYearOfStudy],
                    );

                    if (! empty($data['enroll_year_courses']) && $profile->degreeProgram !== null) {
                        $this->enrollmentService->enrollInDegreeProgramCourses(
                            $user,
                            $profile->degreeProgram,
                            $resolvedYearOfStudy,
                        );
                    }
                }
            }

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.profile_updated',
                'level' => 'info',
                'description' => 'Profilo utente aggiornato.',
            ]);

            return $user->fresh(['studentProfile.academicYear']) ?? $user;
        });
    }

    /**
     * Guard against deleting the sole active administrator before logging out or deleting.
     *
     * @throws ValidationException
     */
    public function ensureCanDelete(User $user, bool $lock = false): void
    {
        if (! $user->isAdmin()) {
            return;
        }

        $query = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        $activeAdminIds = $query->limit(2)->pluck('id')->all();

        if (count($activeAdminIds) <= 1) {
            throw ValidationException::withMessages([
                'current_password' => 'Impossibile eliminare l\'unico account amministratore attivo della piattaforma.',
            ]);
        }
    }

    /**
     * Atomically delete user account and anonymize personal audit trails per GDPR (RNF-3.6).
     *
     * @throws ValidationException
     */
    public function deleteAccountGdpr(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->ensureCanDelete($user, lock: true);

            $userId = $user->id;
            $userEmail = $user->email;
            $roleValue = $user->role->value;

            AccessLog::query()
                ->where('user_id', $userId)
                ->orWhere('email', $userEmail)
                ->update([
                    'user_id' => null,
                    'email' => sprintf('deleted-user-%d@anonymized.local', $userId),
                    'ip_address' => null,
                    'user_agent' => null,
                ]);

            SystemEventLog::query()
                ->where('actor_user_id', $userId)
                ->update(['ip_address' => null]);

            // Nobody could ever open them again, and their items would keep blocking material deletion.
            StudyPlan::query()
                ->where('author_id', $userId)
                ->where('is_public', false)
                ->get()
                ->each
                ->delete();

            SystemEventLog::query()->create([
                'actor_user_id' => null,
                'event_type' => 'identity.gdpr_account_deleted',
                'level' => 'warning',
                'description' => 'Account eliminato su richiesta utente (GDPR RNF-3.6).',
                'context' => [
                    'deleted_user_id' => $userId,
                    'role' => $roleValue,
                ],
                'ip_address' => null,
            ]);

            $user->delete();
        });
    }
}
