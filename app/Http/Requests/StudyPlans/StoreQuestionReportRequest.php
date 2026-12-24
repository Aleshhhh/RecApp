<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use Illuminate\Foundation\Http\FormRequest;

final class StoreQuestionReportRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Indica il motivo della segnalazione.',
            'reason.max' => 'Il motivo non può superare i 120 caratteri.',
            'details.max' => 'I dettagli non possono superare i 1000 caratteri.',
        ];
    }
}
