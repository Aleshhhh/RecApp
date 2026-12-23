<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SystemParameter;
use App\Models\User;

final class SystemParameterPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->is_active;
    }

    public function update(User $user, SystemParameter $parameter): bool
    {
        return $user->isAdmin() && $user->is_active;
    }
}
