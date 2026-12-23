<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use Illuminate\Foundation\Http\FormRequest;

class RecordPageProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'page' => ['required', 'integer', 'min:1', 'max:10000'],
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
        ];
    }
}
