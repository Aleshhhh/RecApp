<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class UniqueUsername implements ValidationRule
{
    public function __construct(
        private readonly string $message,
        private readonly ?User $self = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Keeping one's own username must stay possible even if a case-only twin already exists.
        if (! is_string($value) || $value === $this->self?->username) {
            return;
        }

        $taken = User::query()
            ->whereRaw('lower(username) = ?', [mb_strtolower($value)])
            ->when($this->self, static fn ($query, User $self) => $query->whereKeyNot($self->id))
            ->exists();

        if ($taken) {
            $fail($this->message);
        }
    }
}
