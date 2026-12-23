<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Events\UserLoggedIn;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\RegisterRequest;
use App\Models\DegreeProgram;
use App\Services\Identity\RegistrationService;
use DateTimeImmutable;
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
        $degreePrograms = DegreeProgram::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'department', 'duration_years']);

        return view('identity.register', [
            'degreePrograms' => $degreePrograms,
            'allowedDomain' => (string) config('recapp.allowed_student_email_domain', 'studenti.poliba.it'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        /** @var array{first: string, last: string, username: string, email: string, password: string, degree_program_id: int|string, enrollment_year?: int|string|null, matriculation_number?: string|null} $validated */
        $validated = $request->validated();

        $user = $this->registrationService->register(
            $validated,
            $request->ip(),
            $request->userAgent(),
        );

        Auth::login($user);
        $request->session()->regenerate();

        UserLoggedIn::dispatch($user->id, new DateTimeImmutable, $request->ip());

        return redirect()
            ->route('dashboard')
            ->with('success', 'Registrazione completata! Sei stato iscritto automaticamente ai corsi del tuo Corso di Laurea.');
    }
}
