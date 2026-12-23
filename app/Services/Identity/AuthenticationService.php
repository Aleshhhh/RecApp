<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\AccessStatus;
use App\Events\UserLoggedIn;
use App\Models\AccessLog;
use App\Models\SystemEventLog;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthenticationService
{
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
