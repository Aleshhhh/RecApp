<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;

final class UnenrollCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $course = $this->route('course');

        return $user !== null && $course instanceof Course && $user->can('unenroll', $course);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }
}
