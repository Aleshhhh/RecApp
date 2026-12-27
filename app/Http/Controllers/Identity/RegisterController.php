<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\RegisterRequest;
use App\Services\Identity\AcademicYearResolver;
use App\Services\Identity\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

final class RegisterController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
    ) {}

    public function create(): View
    {
        $degreePrograms = $this->registrationService->activeDegreePrograms();

        return view('identity.register', [
            'degreePrograms' => $degreePrograms,
            'coursesByProgram' => $this->registrationService->coursesByDegreeProgram($degreePrograms),
            'currentAcademicYear' => AcademicYearResolver::currentAcademicYear(),
            'allowedDomain' => (string) config('recapp.allowed_student_email_domain', 'studenti.poliba.it'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        /** @var array{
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
         * } $validated
         */
        $validated = $request->validated();

        $user = $this->registrationService->register(
            $validated,
            $request->ip(),
            $request->userAgent(),
        );

        Auth::login($user);
        $request->session()->regenerate();
        $this->registrationService->recordInitialLogin($user, $request->ip());

        return redirect()
            ->route('dashboard')
            ->with('success', 'Registrazione completata! Sei stato iscritto automaticamente ai corsi del tuo anno di corso.')
            ->with('start_site_tutorial', true);
    }
}
