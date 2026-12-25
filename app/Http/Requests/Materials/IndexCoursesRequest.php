<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

final class IndexCoursesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', Course::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'degree_program' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:200'],
            'scope' => ['nullable', 'string', 'in:enrolled,all,archived'],
        ];
    }
}
