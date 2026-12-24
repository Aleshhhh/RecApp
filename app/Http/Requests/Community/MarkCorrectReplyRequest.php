<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;

final class MarkCorrectReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'close_thread' => ['nullable', 'boolean'],
        ];
    }
}
