<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Contracts\EnrollmentCheckerContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\DeleteAccountRequest;
use App\Http\Requests\Identity\UpdateProfileRequest;
use App\Models\DegreeProgram;
use App\Models\User;
use App\Services\Identity\ProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService,
        private readonly EnrollmentCheckerContract $enrollmentChecker,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->load('studentProfile');

        $degreeProgram = $user->studentProfile?->degree_program_id !== null
            ? DegreeProgram::query()->find($user->studentProfile->degree_program_id)
            : null;

        $enrolledCourseCount = count($this->enrollmentChecker->enrolledCourseIds($user->id));
        $nameParts = explode(' ', $user->name, 2);

        return view('identity.profile', [
            'user' => $user,
            'profile' => $user->studentProfile,
            'degreeProgram' => $degreeProgram,
            'enrolledCourseCount' => $enrolledCourseCount,
            'firstName' => $nameParts[0],
            'lastName' => $nameParts[1] ?? '',
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{first: string, last: string, username: string, enrollment_year?: int|string|null, matriculation_number?: string|null, bio?: string|null} $validated */
        $validated = $request->validated();

        $this->profileService->updateProfile($user, $validated);

        return redirect()
            ->route('identity.profile')
            ->with('success', 'Profilo aggiornato con successo.');
    }

    public function settings(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('identity.settings', [
            'user' => $user,
        ]);
    }

    public function destroy(DeleteAccountRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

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
