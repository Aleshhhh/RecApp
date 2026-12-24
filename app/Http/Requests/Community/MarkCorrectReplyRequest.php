<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Models\Thread;
use Illuminate\Foundation\Http\FormRequest;

final class MarkCorrectReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $thread = $this->route('thread');

        return $user !== null
            && $user->is_active
            && (! $thread instanceof Thread || $user->can('markCorrectReply', $thread));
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

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'close_thread.boolean' => 'L\'opzione di chiusura discussione deve essere booleana.',
        ];
    }
}
