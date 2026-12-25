<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\DeleteAccountRequest;
use App\Http\Requests\Identity\UpdateProfileRequest;
use App\Models\CourseEnrollment;
use App\Services\Gamification\LeaderboardService;
use App\Services\Identity\AcademicYearResolver;
use App\Services\Identity\ProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly LeaderboardService $leaderboardService,
    ) {}

    public function show(Request $request): View
    {
        $user = $this->authenticatedUser($request);
        $user->load(['studentProfile.degreeProgram', 'studentProfile.academicYear']);

        $profile = $user->studentProfile;
        $degreeProgram = $profile?->degreeProgram;
        $durationYears = max(1, (int) ($degreeProgram->duration_years ?? 3));
        $currentAcademicYear = AcademicYearResolver::currentAcademicYear();
        $yearOfStudy = $profile?->academicYear->year_of_study
            ?? ($profile?->enrollment_year !== null
                ? AcademicYearResolver::studyYearForEnrollmentYear($profile->enrollment_year, $durationYears)
                : null);

        $enrolledCourseCount = CourseEnrollment::query()->where('user_id', $user->id)->count();
        $lastName = explode(' ', trim($user->name), 2)[1] ?? '';
        $badgeShowcase = $this->leaderboardService->studentBadgeShowcase($user, markNotified: true);

        return view('identity.profile', [
            'user' => $user,
            'profile' => $profile,
            'degreeProgram' => $degreeProgram,
            'yearOfStudy' => $yearOfStudy,
            'durationYears' => $durationYears,
            'currentAcademicYear' => $currentAcademicYear,
            'enrolledCourseCount' => $enrolledCourseCount,
            'firstName' => $user->firstName(),
            'lastName' => $lastName,
            'badgeShowcase' => $badgeShowcase,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        /** @var array{
         *     first: string,
         *     last: string,
         *     username: string,
         *     enrollment_year?: int|string|null,
         *     year_of_study?: int|string|null,
         *     enroll_year_courses?: bool|int|string|null,
         *     matriculation_number?: string|null,
         *     bio?: string|null
         * } $validated
         */
        $validated = $request->validated();

        $this->profileService->updateProfile($user, $validated);

        return redirect()
            ->route('identity.profile')
            ->with('success', 'Profilo aggiornato con successo.');
    }

    public function settings(Request $request): View
    {
        $user = $this->authenticatedUser($request);

        return view('identity.settings', [
            'user' => $user,
        ]);
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        $user = $this->authenticatedUser($request);

        $this->profileService->ensureCanDelete($user);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->profileService->deleteAccountGdpr($user);

        return redirect()
            ->route('home')
            ->with('success', 'Account eliminato definitivamente nel rispetto del GDPR.');
    }
}
