<?php

declare(strict_types=1);

namespace App\Http\Requests\Materials;

use App\Enums\MaterialType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::enum(MaterialType::class)],
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'file' => ['required', 'file'],
            // The page to go back to, when it is not the one of the course.
            'from' => ['nullable', Rule::in(['study-plans'])],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $academicYear = $this->input('academic_year');

                if (! is_string($academicYear) || ! preg_match('/^(\d{4})\/(\d{4})$/', $academicYear, $matches)) {
                    return;
                }

                if ((int) $matches[2] !== (int) $matches[1] + 1) {
                    $validator->errors()->add('academic_year', 'L\'anno accademico deve indicare due anni consecutivi (es. 2025/2026).');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_id.required' => 'Seleziona l\'insegnamento a cui associare il materiale.',
            'course_id.exists' => 'L\'insegnamento selezionato non esiste.',
            'title.required' => 'Inserisci un titolo per il materiale didattico.',
            'title.min' => 'Il titolo deve contenere almeno 3 caratteri.',
            'title.max' => 'Il titolo non può superare i 180 caratteri.',
            'description.max' => 'La descrizione non può superare i 2.000 caratteri.',
            'type.required' => 'Seleziona la tipologia di materiale.',
            'type.enum' => 'La tipologia di materiale selezionata non è valida.',
            'academic_year.required' => 'Inserisci l\'anno accademico (es. 2025/2026).',
            'academic_year.regex' => 'L\'anno accademico deve avere il formato YYYY/YYYY (es. 2025/2026).',
            'file.required' => 'Seleziona un file da caricare.',
            'file.file' => 'Il file caricato non è valido.',
        ];
    }
}
