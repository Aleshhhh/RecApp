<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class UserPolicy
{
    public function update(User $actor, User $target): bool
    {
        return $actor->id === $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->id === $target->id;
    }
}
