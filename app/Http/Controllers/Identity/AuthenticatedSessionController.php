<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\LoginRequest;
use App\Models\User;
use App\Services\Identity\AuthenticationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

final class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
    ) {}

    public function create(): View
    {
        return view('identity.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        /** @var array{email: string, password: string, remember?: bool|string|int|null} $validated */
        $validated = $request->validated();

        $user = $this->authenticationService->login(
            email: $validated['email'],
            password: $validated['password'],
            remember: $request->boolean('remember'),
            ipAddress: $request->ip(),
            userAgent: $request->userAgent(),
        );

        $request->session()->regenerate();

        $defaultDestination = $user->isAdmin() && Route::has('admin.dashboard')
            ? route('admin.dashboard')
            : route('dashboard');

        return redirect()
            ->intended($defaultDestination)
            ->with('success', 'Accesso effettuato con successo.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->authenticationService->logout($user, $request->ip());
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('identity.login')
            ->with('success', 'Disconnessione effettuata con successo.');
    }
}
