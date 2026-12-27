<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Exceptions\InvalidEmailTokenException;
use App\Mail\Identity\ResetPasswordMail;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class PasswordResetService
{
    public function __construct(
        private readonly SignedEmailTokenService $tokenService,
        private readonly RegistrationService $registrationService,
    ) {}

    /**
     * Sends a stateless signed JWT reset link to an active, verified account.
     * Does NOT alter the user's password in any way.
     */
    public function requestReset(string $email, ?string $ipAddress = null): void
    {
        $this->registrationService->purgeExpiredUnverifiedUsers();

        $normalizedEmail = strtolower(trim($email));

        $user = User::query()
            ->where('email', $normalizedEmail)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->first();

        if ($user === null) {
            return;
        }

        $token = $this->tokenService->issuePasswordResetToken($user);
        $resetUrl = route('identity.password.reset.form', ['token' => $token]);

        Mail::to($user->email)->send(new ResetPasswordMail(
            recipientName: $user->firstName(),
            resetUrl: $resetUrl,
            expiresInMinutes: $this->tokenService->ttlMinutes(),
        ));

        SystemEventLog::query()->create([
            'actor_user_id' => $user->id,
            'event_type' => 'identity.password_reset_requested',
            'level' => 'info',
            'description' => 'Richiesta di ripristino password inviata via link firmato.',
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Validates a password reset JWT and ensures the user's password has not already changed.
     *
     * @throws InvalidEmailTokenException
     */
    public function validateResetToken(string $token): User
    {
        $payload = $this->tokenService->verifyToken(
            $token,
            SignedEmailTokenService::PURPOSE_PASSWORD_RESET,
        );

        if ($payload->passwordFingerprint === null) {
            throw new InvalidEmailTokenException('Token di ripristino password incompleto.');
        }

        $user = User::query()
            ->where('email', $payload->email)
            ->where('is_active', true)
            ->whereNotNull('email_verified_at')
            ->first();

        if ($user === null) {
            throw new InvalidEmailTokenException('Il link di ripristino non è valido o è scaduto.');
        }

        $currentFingerprint = $this->tokenService->passwordFingerprint($user->password);
        if (! hash_equals($currentFingerprint, $payload->passwordFingerprint)) {
            throw new InvalidEmailTokenException('Questo link di ripristino è già stato utilizzato o non è più valido.');
        }

        return $user;
    }

    /**
     * Resets the user's password after re-verifying the signed JWT.
     * Changing the password hash automatically invalidates the stateless JWT without any DB token table.
     *
     * @throws InvalidEmailTokenException
     */
    public function resetPassword(string $token, string $newPassword, ?string $ipAddress = null): User
    {
        $user = $this->validateResetToken($token);

        return DB::transaction(static function () use ($user, $newPassword, $ipAddress): User {
            $user->password = $newPassword;
            $user->remember_token = Str::random(60);
            $user->save();

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.password_reset_completed',
                'level' => 'info',
                'description' => 'Password aggiornata tramite link di ripristino firmato.',
                'ip_address' => $ipAddress,
            ]);

            return $user;
        });
    }
}
