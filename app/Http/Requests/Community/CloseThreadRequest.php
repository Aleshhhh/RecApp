<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Models\Thread;
use Illuminate\Foundation\Http\FormRequest;

final class CloseThreadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $thread = $this->route('thread');

        return $user !== null && $thread instanceof Thread && $user->can('close', $thread);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
