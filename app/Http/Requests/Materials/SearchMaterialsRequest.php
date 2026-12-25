<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class SearchMaterialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('viewAny', Material::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'course' => ['nullable', 'integer', 'min:1'],
            'mine' => ['nullable', 'boolean'],
            'type' => ['nullable', 'string', 'max:32'],
            'academic_year' => ['nullable', 'string', 'max:16'],
            'q' => ['nullable', 'string', 'max:200'],
            'title' => ['nullable', 'string', 'max:200'],
            'author' => ['nullable', 'string', 'max:150'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'min_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'sort' => ['nullable', 'string', 'in:newest,oldest,downloads,title,rating'],
        ];
    }

    /**
     * @return array{
     *     course_id: int|null,
     *     type: string|null,
     *     academic_year: string|null,
     *     q: string|null,
     *     author: string|null,
     *     author_id: int|null,
     *     date_from: string|null,
     *     date_to: string|null,
     *     min_rating: int|null,
     *     sort: string
     * }
     */
    public function toFilters(User $user, ?int $forcedCourseId = null): array
    {
        $courseId = $forcedCourseId;
        if ($courseId === null && is_numeric($this->validated('course'))) {
            $courseId = (int) $this->validated('course');
        }

        $rawType = $this->validated('type');
        $rawYear = $this->validated('academic_year');
        $rawQuery = $this->validated('q') ?? $this->validated('title');
        $rawAuthor = $this->validated('author');
        $rawDateFrom = $this->validated('date_from');
        $rawDateTo = $this->validated('date_to');
        $rawMinRating = $this->validated('min_rating');
        $rawSort = $this->validated('sort');
        $mine = (bool) ($this->validated('mine') ?? false);

        return [
            'course_id' => $courseId,
            'type' => is_string($rawType) ? $rawType : null,
            'academic_year' => is_string($rawYear) ? $rawYear : null,
            'q' => is_string($rawQuery) ? $rawQuery : null,
            'author' => is_string($rawAuthor) ? $rawAuthor : null,
            'author_id' => $mine ? $user->id : null,
            'date_from' => is_string($rawDateFrom) ? $rawDateFrom : null,
            'date_to' => is_string($rawDateTo) ? $rawDateTo : null,
            'min_rating' => is_numeric($rawMinRating) ? (int) $rawMinRating : null,
            'sort' => is_string($rawSort) ? $rawSort : 'newest',
        ];
    }
}
