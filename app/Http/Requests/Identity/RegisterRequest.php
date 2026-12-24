<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'first' => is_string($this->input('first')) ? trim($this->input('first')) : $this->input('first'),
            'last' => is_string($this->input('last')) ? trim($this->input('last')) : $this->input('last'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'matriculation_number' => is_string($this->input('matriculation_number')) && trim($this->input('matriculation_number')) !== ''
                ? trim($this->input('matriculation_number'))
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedDomain = strtolower((string) config('recapp.allowed_student_email_domain', 'studenti.poliba.it'));
        $maxYear = (int) date('Y') + 1;

        return [
            'first' => ['required', 'string', 'max:40'],
            'last' => ['required', 'string', 'max:50'],
            'username' => ['required', 'string', 'regex:/^[a-zA-Z0-9._]{3,30}$/', 'unique:users,username'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                static function (string $attribute, mixed $value, Closure $fail) use ($allowedDomain): void {
                    if (! is_string($value)) {
                        $fail('Inserisci un indirizzo email valido.');

                        return;
                    }

                    $parts = explode('@', strtolower(trim($value)));
                    $domain = count($parts) === 2 ? $parts[1] : '';

                    if ($domain !== $allowedDomain) {
                        $fail(sprintf('È consentita esclusivamente la registrazione con email @%s.', $allowedDomain));
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'degree_program_id' => [
                'required',
                'integer',
                Rule::exists('degree_programs', 'id')->where('is_active', true),
            ],
            'enrollment_year' => ['nullable', 'integer', 'min:2010', 'max:'.$maxYear],
            'matriculation_number' => ['nullable', 'string', 'max:32', 'unique:student_profiles,matriculation_number'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first.required' => 'Il nome è obbligatorio.',
            'first.max' => 'Il nome non può superare i 40 caratteri.',
            'last.required' => 'Il cognome è obbligatorio.',
            'last.max' => 'Il cognome non può superare i 50 caratteri.',
            'username.required' => 'Lo username è obbligatorio.',
            'username.regex' => 'Lo username deve contenere da 3 a 30 caratteri (lettere, numeri, punti o trattini bassi).',
            'username.unique' => 'Questo username è già in uso.',
            'email.required' => 'L\'email universitaria è obbligatoria.',
            'email.email' => 'Inserisci un indirizzo email valido.',
            'email.unique' => 'Questo indirizzo email è già registrato.',
            'password.required' => 'La password è obbligatoria.',
            'password.min' => 'La password deve contenere almeno 8 caratteri.',
            'password.confirmed' => 'La conferma password non coincide.',
            'degree_program_id.required' => 'Seleziona il tuo Corso di Laurea.',
            'degree_program_id.exists' => 'Il Corso di Laurea selezionato non è valido o non è attivo.',
            'enrollment_year.integer' => 'L\'anno di immatricolazione deve essere un numero intero.',
            'matriculation_number.unique' => 'Questo numero di matricola è già associato a un altro account.',
        ];
    }
}
