<?php

declare(strict_types=1);

namespace App\Http\Requests\Gamification;

use Illuminate\Foundation\Http\FormRequest;

final class IndexLeaderboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'plan' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
