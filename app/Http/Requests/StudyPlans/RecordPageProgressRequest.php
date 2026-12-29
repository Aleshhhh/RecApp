<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use App\Contracts\FileStorageContract;
use Illuminate\Foundation\Http\FormRequest;

final class RecordPageProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'page' => ['required', 'integer', 'min:1', 'max:'.FileStorageContract::MAX_PAGES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'page.required' => 'Il numero di pagina è obbligatorio.',
            'page.integer' => 'Il numero di pagina deve essere un intero positivo.',
            'page.min' => 'Il numero di pagina deve essere almeno 1.',
            'page.max' => 'Il numero di pagina non può superare 10.000.',
        ];
    }
}
