<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Exceptions\InvalidEmailTokenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\RegisterRequest;
use App\Services\Identity\AcademicYearResolver;
use App\Services\Identity\InstitutionalEmailValidator;
use App\Services\Identity\RegistrationService;
use App\Services\Identity\SignedEmailTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class RegisterController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly SignedEmailTokenService $tokenService,
    ) {}

    public function create(): View
    {
        $degreePrograms = $this->registrationService->activeDegreePrograms();

        return view('identity.register', [
            'degreePrograms' => $degreePrograms,
            'coursesByProgram' => $this->registrationService->coursesByDegreeProgram($degreePrograms),
            'currentAcademicYear' => AcademicYearResolver::currentAcademicYear(),
            'allowedDomain' => InstitutionalEmailValidator::allowedStudentDomain(),
            'emailPattern' => InstitutionalEmailValidator::studentClientPattern(),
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

        $this->registrationService->register(
            $validated,
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()
            ->route('identity.login')
            ->with(
                'success',
                sprintf(
                    'Ti abbiamo inviato un\'email con un link di conferma valido per %d minuti. Clicca sul link per completare la registrazione.',
                    $this->tokenService->ttlMinutes(),
                ),
            );
    }

    public function verify(Request $request, string $token): RedirectResponse
    {
        try {
            $user = $this->registrationService->verifyRegistration(
                token: $token,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (InvalidEmailTokenException $exception) {
            return redirect()
                ->route('identity.register')
                ->withErrors(['email' => $exception->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();
        $this->registrationService->recordInitialLogin($user, $request->ip());

        return redirect()
            ->route('dashboard')
            ->with('success', 'Email confermata! Registrazione completata e iscrizione automatica ai corsi attivata.')
            ->with('start_site_tutorial', true);
    }
}
