<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Models\Material;
use App\Models\MaterialReview;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class StoreMaterialReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $material = $this->route('material');

        return $user instanceof User
            && $material instanceof Material
            && $user->can('create', [MaterialReview::class, $material]);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Seleziona un punteggio da 1 a 5 stelle.',
            'rating.integer' => 'La valutazione deve essere un numero intero tra 1 e 5.',
            'rating.min' => 'La valutazione minima consentita è 1 stella.',
            'rating.max' => 'La valutazione massima consentita è 5 stelle.',
            'comment.max' => 'Il commento non può superare i 1000 caratteri.',
        ];
    }
}
