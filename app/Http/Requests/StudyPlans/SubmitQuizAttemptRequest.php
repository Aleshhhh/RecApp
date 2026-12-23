<?php

declare(strict_types=1);

namespace App\Http\Requests\StudyPlans;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuizAttemptRequest extends FormRequest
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
            'answers' => ['required', 'array', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answers.required' => 'Invia almeno una risposta per completare il quiz.',
            'answers.array' => 'Il formato delle risposte non è valido.',
            'answers.min' => 'Invia almeno una risposta per completare il quiz.',
        ];
    }
}
