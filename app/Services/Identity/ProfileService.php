<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Enums\UserRole;
use App\Models\AccessLog;
use App\Models\StudentProfile;
use App\Models\SystemEventLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ProfileService
{
    /**
     * @param  array{
     *     first: string,
     *     last: string,
     *     username: string,
     *     enrollment_year?: int|string|null,
     *     matriculation_number?: string|null,
     *     bio?: string|null
     * }  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $user->update([
                'name' => trim($data['first'].' '.$data['last']),
                'username' => $data['username'],
            ]);

            if ($user->isStudent()) {
                $existingProfile = StudentProfile::query()->where('user_id', $user->id)->first();

                StudentProfile::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'degree_program_id' => $existingProfile?->degree_program_id,
                        'enrollment_year' => array_key_exists('enrollment_year', $data) && $data['enrollment_year'] !== null && $data['enrollment_year'] !== ''
                            ? (int) $data['enrollment_year']
                            : $existingProfile?->enrollment_year,
                        'matriculation_number' => array_key_exists('matriculation_number', $data)
                            ? $data['matriculation_number']
                            : $existingProfile?->matriculation_number,
                        'bio' => array_key_exists('bio', $data)
                            ? $data['bio']
                            : $existingProfile?->bio,
                    ],
                );
            }

            SystemEventLog::query()->create([
                'actor_user_id' => $user->id,
                'event_type' => 'identity.profile_updated',
                'level' => 'info',
                'description' => 'Profilo utente aggiornato.',
            ]);

            return $user->fresh(['studentProfile']) ?? $user;
        });
    }

    /**
     * Guard against deleting the sole active administrator before logging out or deleting.
     *
     * @throws ValidationException
     */
    public function ensureCanDelete(User $user, bool $lock = false): void
    {
        if (! $user->isAdmin()) {
            return;
        }

        $query = User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true);

        if ($lock) {
            $query->lockForUpdate();
        }

        $activeAdminIds = $query->limit(2)->pluck('id')->all();

        if (count($activeAdminIds) <= 1) {
            throw ValidationException::withMessages([
                'current_password' => 'Impossibile eliminare l\'unico account amministratore attivo della piattaforma.',
            ]);
        }
    }

    /**
     * Atomically delete user account and anonymize personal audit trails per GDPR (RNF-3.6).
     *
     * @throws ValidationException
     */
    public function deleteAccountGdpr(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->ensureCanDelete($user, lock: true);

            $userId = $user->id;
            $userEmail = $user->email;
            $roleValue = $user->role->value;

            AccessLog::query()
                ->where('user_id', $userId)
                ->orWhere('email', $userEmail)
                ->update([
                    'user_id' => null,
                    'email' => sprintf('deleted-user-%d@anonymized.local', $userId),
                    'ip_address' => null,
                    'user_agent' => null,
                ]);

            SystemEventLog::query()->create([
                'actor_user_id' => null,
                'event_type' => 'identity.gdpr_account_deleted',
                'level' => 'warning',
                'description' => 'Account eliminato su richiesta utente (GDPR RNF-3.6).',
                'context' => [
                    'deleted_user_id' => $userId,
                    'role' => $roleValue,
                ],
                'ip_address' => null,
            ]);

            $user->delete();
        });
    }
}
