<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\SystemParameter;
use Illuminate\Foundation\Http\FormRequest;

final class IndexAdminLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', SystemParameter::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'event_type' => ['nullable', 'string', 'max:100'],
            'level' => ['nullable', 'string', 'in:info,warning,error,critical'],
            'q' => ['nullable', 'string', 'max:200'],
            'course_q' => ['nullable', 'string', 'max:200'],
        ];
    }
}
