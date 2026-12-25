<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\MaterialReview;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class DeleteMaterialReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $review = $this->route('review');

        return $user instanceof User
            && $review instanceof MaterialReview
            && $user->can('delete', $review);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }
}
