<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Models\StudyPlan;
use App\Models\StudyPlanReview;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

final class StoreStudyPlanReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $studyPlan = $this->route('studyPlan');

        if (! $user instanceof User || ! $studyPlan instanceof StudyPlan) {
            return false;
        }

        return Gate::forUser($user)->allows('create', [StudyPlanReview::class, $studyPlan]);
    }

    protected function prepareForValidation(): void
    {
        $rawRating = $this->input('rating');
        $rawComment = $this->input('comment');

        $this->merge([
            'rating' => $rawRating === '' || $rawRating === null ? null : $rawRating,
            'comment' => is_string($rawComment) && trim($rawComment) !== '' ? trim($rawComment) : null,
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rating = $this->input('rating');
            $comment = $this->input('comment');

            if ($rating === null && ($comment === null || ! is_string($comment) || trim($comment) === '')) {
                $validator->errors()->add('rating', 'Inserisci almeno una valutazione in stelle (da 1 a 5) oppure un commento.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.integer' => 'La valutazione deve essere un numero intero da 1 a 5.',
            'rating.min' => 'La valutazione minima è 1 stella.',
            'rating.max' => 'La valutazione massima è 5 stelle.',
            'comment.max' => 'Il commento non può superare i 1000 caratteri.',
        ];
    }
}
