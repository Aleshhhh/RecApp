<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\AccessStatus;
use App\Enums\UserRole;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\SystemEventLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthenticationService
{
    public function __construct(
        private readonly RegistrationService $registrationService,
        private readonly SignedEmailTokenService $tokenService,
    ) {}

    /**
     * @throws ValidationException
     */
    public function login(
        string $email,
        string $password,
        bool $remember = false,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): User {
        $normalizedEmail = strtolower(trim($email));
        $user = User::query()->where('email', $normalizedEmail)->first();

        if ($user !== null && $user->email_verified_at === null && ! $user->is_active && $user->role === UserRole::Student) {
            $cutoff = CarbonImmutable::now()->subMinutes($this->tokenService->ttlMinutes());
            if ($user->created_at !== null && $user->created_at->lessThanOrEqualTo($cutoff)) {
                $this->registrationService->hardDeleteUser($user);
                $user = null;
            }
        }

        if ($user === null || ! Hash::check($password, $user->password)) {
            AccessLog::query()->create([
                'user_id' => $user?->id,
                'email' => $normalizedEmail,
                'status' => AccessStatus::Denied,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'failure_reason' => 'Credenziali non valide',
            ]);

            throw ValidationException::withMessages([
                'email' => 'Le credenziali inserite non sono valide.',
            ]);
        }

        if ($user->email_verified_at === null && $user->role === UserRole::Student) {
            AccessLog::query()->create([
                'user_id' => $user->id,
                'email' => $normalizedEmail,
                'status' => AccessStatus::Denied,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'failure_reason' => 'Email non verificata',
            ]);

            throw ValidationException::withMessages([
                'email' => sprintf(
                    'Devi confermare la tua email tramite il link inviato entro %d minuti prima di accedere.',
                    $this->tokenService->ttlMinutes(),
                ),
            ]);
        }

        if (! $user->is_active) {
            AccessLog::query()->create([
                'user_id' => $user->id,
                'email' => $normalizedEmail,
                'status' => AccessStatus::Denied,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'failure_reason' => 'Account disattivato',
            ]);

            throw ValidationException::withMessages([
                'email' => 'Questo account è stato disattivato. Contatta un amministratore.',
            ]);
        }

        Auth::login($user, $remember);

        AccessLog::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'status' => AccessStatus::Allowed,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);

        UserLoggedIn::dispatch($user->id, new DateTimeImmutable, $ipAddress);

        return $user;
    }

    public function logout(User $user, ?string $ipAddress = null): void
    {
        SystemEventLog::query()->create([
            'actor_user_id' => $user->id,
            'event_type' => 'identity.logged_out',
            'level' => 'info',
            'description' => 'Disconnessione utente effettuata.',
            'ip_address' => $ipAddress,
        ]);

        Auth::logout();
    }
}
