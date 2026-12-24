<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use App\Models\Thread;
use Illuminate\Foundation\Http\FormRequest;

final class IndexThreadsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', Thread::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'course' => ['nullable', 'integer', 'min:1'],
            'filter' => ['nullable', 'string', 'in:all,unresolved,resolved,open,closed'],
            'q' => ['nullable', 'string', 'max:200'],
        ];
    }
}
