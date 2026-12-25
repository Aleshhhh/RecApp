<?php

declare(strict_types=1);

namespace App\Http\Requests\Identity;

use App\Models\Course;
use App\Models\DegreeProgram;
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
        $rawPreviousIds = $this->input('previous_course_ids');
        $normalizedPreviousIds = is_array($rawPreviousIds)
            ? array_values(array_filter(
                $rawPreviousIds,
                static fn (mixed $value): bool => $value !== null && $value !== '',
            ))
            : $rawPreviousIds;

        $this->merge([
            'first' => is_string($this->input('first')) ? trim($this->input('first')) : $this->input('first'),
            'last' => is_string($this->input('last')) ? trim($this->input('last')) : $this->input('last'),
            'username' => is_string($this->input('username')) ? trim($this->input('username')) : $this->input('username'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'matriculation_number' => is_string($this->input('matriculation_number')) && trim($this->input('matriculation_number')) !== ''
                ? trim($this->input('matriculation_number'))
                : null,
            'previous_course_ids' => $normalizedPreviousIds,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedDomain = strtolower((string) config('recapp.allowed_student_email_domain', 'studenti.poliba.it'));
        $maxYear = (int) date('Y') + 1;
        $rawDegreeProgramId = $this->input('degree_program_id');
        $degreeProgramId = is_numeric($rawDegreeProgramId) ? (int) $rawDegreeProgramId : null;
        $rawYearOfStudy = $this->input('year_of_study');
        $yearOfStudy = is_numeric($rawYearOfStudy) ? (int) $rawYearOfStudy : null;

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
            'year_of_study' => [
                'required',
                'integer',
                'min:1',
                static function (string $attribute, mixed $value, Closure $fail) use ($degreeProgramId): void {
                    if (! is_numeric($value) || $degreeProgramId === null) {
                        return;
                    }

                    $durationYears = DegreeProgram::query()
                        ->active()
                        ->whereKey($degreeProgramId)
                        ->value('duration_years');

                    if (is_numeric($durationYears) && (int) $value > (int) $durationYears) {
                        $fail(sprintf('L\'anno di corso selezionato supera la durata del Corso di Laurea (%d anni).', (int) $durationYears));
                    }
                },
            ],
            'previous_course_ids' => [
                'nullable',
                'array',
                static function (string $attribute, mixed $value, Closure $fail) use ($degreeProgramId, $yearOfStudy): void {
                    if (! is_array($value) || $value === []) {
                        return;
                    }

                    if ($yearOfStudy === null || $yearOfStudy <= 1) {
                        $fail('Puoi selezionare esami di anni precedenti solo se sei iscritto al 2° anno o successivo.');

                        return;
                    }

                    if ($degreeProgramId === null) {
                        return;
                    }

                    $ids = [];
                    foreach ($value as $item) {
                        if (! is_numeric($item)) {
                            return;
                        }
                        $ids[] = (int) $item;
                    }

                    $uniqueIds = array_values(array_unique($ids));
                    $validCount = Course::query()
                        ->active()
                        ->notArchived()
                        ->forDegreeProgram($degreeProgramId)
                        ->where('year_of_study', '<', $yearOfStudy)
                        ->whereIn('id', $uniqueIds)
                        ->count();

                    if ($validCount !== count($uniqueIds)) {
                        $fail('Uno o più esami di anni precedenti selezionati non sono validi per il tuo Corso di Laurea e anno di corso.');
                    }
                },
            ],
            'previous_course_ids.*' => ['integer', 'distinct'],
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
            'year_of_study.required' => 'Seleziona l\'anno di corso a cui sei iscritto.',
            'year_of_study.integer' => 'L\'anno di corso deve essere un numero intero.',
            'year_of_study.min' => 'L\'anno di corso deve essere almeno il 1° anno.',
            'previous_course_ids.array' => 'Gli esami di anni precedenti selezionati non sono in un formato valido.',
            'previous_course_ids.*.integer' => 'Ogni esame selezionato deve avere un identificativo valido.',
            'enrollment_year.integer' => 'L\'anno di immatricolazione deve essere un numero intero.',
            'matriculation_number.unique' => 'Questo numero di matricola è già associato a un altro account.',
        ];
    }
}
