<?php

declare(strict_types=1);

namespace App\Http\Controllers\Identity;

use App\Exceptions\InvalidEmailTokenException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Identity\ConfirmPasswordResetRequest;
use App\Http\Requests\Identity\ResetPasswordRequest;
use App\Services\Identity\InstitutionalEmailValidator;
use App\Services\Identity\PasswordResetService;
use App\Services\Identity\SignedEmailTokenService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class PasswordResetController extends Controller
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
        private readonly SignedEmailTokenService $tokenService,
    ) {}

    public function create(): View
    {
        return view('identity.reset-password', [
            'allowedDomain' => InstitutionalEmailValidator::allowedStudentDomain(),
            'emailPattern' => InstitutionalEmailValidator::resetClientPattern(),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        /** @var array{email: string} $validated */
        $validated = $request->validated();

        $this->passwordResetService->requestReset(
            email: $validated['email'],
            ipAddress: $request->ip(),
        );

        return back()->with(
            'success',
            sprintf(
                'Richiesta di recupero registrata. Se l\'indirizzo è attivo, riceverai un link valido per %d minuti.',
                $this->tokenService->ttlMinutes(),
            ),
        );
    }

    public function showResetForm(string $token): View|RedirectResponse
    {
        try {
            $this->passwordResetService->validateResetToken($token);
        } catch (InvalidEmailTokenException $exception) {
            return redirect()
                ->route('identity.reset-password')
                ->withErrors(['email' => $exception->getMessage()]);
        }

        return view('identity.reset-password-confirm', [
            'token' => $token,
        ]);
    }

    public function update(ConfirmPasswordResetRequest $request): RedirectResponse
    {
        /** @var array{token: string, password: string} $validated */
        $validated = $request->validated();

        try {
            $this->passwordResetService->resetPassword(
                token: $validated['token'],
                newPassword: $validated['password'],
                ipAddress: $request->ip(),
            );
        } catch (InvalidEmailTokenException $exception) {
            return redirect()
                ->route('identity.reset-password')
                ->withErrors(['email' => $exception->getMessage()]);
        }

        return redirect()
            ->route('identity.login')
            ->with('success', 'Password aggiornata con successo. Ora puoi accedere con la nuova password.');
    }
}
