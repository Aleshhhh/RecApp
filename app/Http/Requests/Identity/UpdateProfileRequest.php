<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Models\StudentProfile;
use App\Models\User;
use App\Services\Identity\AcademicYearResolver;
use App\Services\Identity\UniqueUsername;
use Closure;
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
        $rawEnrollmentYear = $this->input('enrollment_year');
        $rawYearOfStudy = $this->input('year_of_study');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'enrollment_year' => $rawEnrollmentYear === '' ? null : $rawEnrollmentYear,
            'year_of_study' => $rawYearOfStudy === '' ? null : $rawYearOfStudy,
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
        $maxYear = max(AcademicYearResolver::currentAcademicYear(), (int) date('Y')) + 1;

        return [
            // 91 = registration limits (40 first + space + 50 last).
            'name' => ['required', 'string', 'max:91'],
            'username' => [
                'required',
                'string',
                'regex:/^[a-zA-Z0-9._]{3,30}$/',
                new UniqueUsername('Questo username è già utilizzato da un altro utente.', $user),
            ],
            'enrollment_year' => ['nullable', 'integer', 'min:'.AcademicYearResolver::MIN_ENROLLMENT_YEAR, 'max:'.$maxYear],
            'year_of_study' => [
                'nullable',
                'integer',
                'min:1',
                static function (string $attribute, mixed $value, Closure $fail) use ($user): void {
                    if (! is_numeric($value)) {
                        return;
                    }

                    $profile = StudentProfile::query()
                        ->with('degreeProgram:id,duration_years')
                        ->where('user_id', $user->id)
                        ->first();

                    $durationYears = max(1, (int) ($profile?->degreeProgram->duration_years ?? 3));

                    if ((int) $value > $durationYears) {
                        $fail(sprintf('L\'anno di corso selezionato supera la durata del Corso di Laurea (%d anni).', $durationYears));
                    }
                },
            ],
            'enroll_year_courses' => ['nullable', 'boolean'],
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
            'name.required' => 'Il nome e cognome è obbligatorio.',
            'name.max' => 'Il nome e cognome non può superare i 91 caratteri.',
            'username.required' => 'Lo username è obbligatorio.',
            'username.regex' => 'Lo username deve contenere da 3 a 30 caratteri (lettere, numeri, punti o trattini bassi).',
            'enrollment_year.integer' => 'L\'anno di immatricolazione deve essere un numero intero.',
            'year_of_study.integer' => 'L\'anno di corso deve essere un numero intero.',
            'year_of_study.min' => 'L\'anno di corso deve essere almeno il 1° anno.',
            'matriculation_number.unique' => 'Questa matricola è già associata a un altro account.',
            'bio.max' => 'La biografia non può superare i 500 caratteri.',
        ];
    }
}
