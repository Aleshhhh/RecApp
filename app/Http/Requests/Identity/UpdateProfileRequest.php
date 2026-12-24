<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('update', $user);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'first' => is_string($this->input('first')) ? trim($this->input('first')) : $this->input('first'),
            'last' => is_string($this->input('last')) ? trim($this->input('last')) : $this->input('last'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'bio' => is_string($this->input('bio')) && trim($this->input('bio')) !== ''
                ? trim($this->input('bio'))
                : null,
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
        /** @var User $user */
        $user = $this->user();
        $maxYear = (int) date('Y') + 1;

        return [
            'first' => ['required', 'string', 'max:40'],
            'last' => ['required', 'string', 'max:50'],
            'username' => [
                'required',
                'string',
                'regex:/^[a-zA-Z0-9._]{3,30}$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'enrollment_year' => ['nullable', 'integer', 'min:2010', 'max:'.$maxYear],
            'matriculation_number' => [
                'nullable',
                'string',
                'max:32',
                Rule::unique('student_profiles', 'matriculation_number')->ignore($user->id, 'user_id'),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first.required' => 'Il nome è obbligatorio.',
            'last.required' => 'Il cognome è obbligatorio.',
            'username.required' => 'Lo username è obbligatorio.',
            'username.regex' => 'Lo username deve contenere da 3 a 30 caratteri (lettere, numeri, punti o trattini bassi).',
            'username.unique' => 'Questo username è già utilizzato da un altro utente.',
            'matriculation_number.unique' => 'Questa matricola è già associata a un altro account.',
            'bio.max' => 'La biografia non può superare i 500 caratteri.',
        ];
    }
}
