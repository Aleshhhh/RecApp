<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Services\Identity\InstitutionalEmailValidator;
use Illuminate\Foundation\Http\FormRequest;

final class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email)) {
            $this->merge(['email' => strtolower(trim($email))]);
        }
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'regex:'.InstitutionalEmailValidator::resetServerRegex(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Inserisci il tuo indirizzo email universitario.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.regex' => sprintf(
                'Inserisci un indirizzo email istituzionale (@%s).',
                InstitutionalEmailValidator::allowedStudentDomain(),
            ),
        ];
    }
}
