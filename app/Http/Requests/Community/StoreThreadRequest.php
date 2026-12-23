<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;

final class StoreThreadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * Optional attachment validation is intentionally deferred to CommunityService /
     * SiloFileStorageService so an invalid attachment never blocks thread creation (UML 3.5).
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'tags' => ['nullable', 'string', 'max:200'],
            'attachment' => ['nullable'],
            'file' => ['nullable'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'course_id.required' => 'Seleziona l\'insegnamento per la discussione.',
            'course_id.exists' => 'L\'insegnamento selezionato non esiste.',
            'title.required' => 'Inserisci un titolo per la discussione.',
            'title.min' => 'Il titolo deve contenere almeno 5 caratteri.',
            'title.max' => 'Il titolo non può superare i 180 caratteri.',
            'body.required' => 'Scrivi il testo della discussione.',
            'body.min' => 'Il testo deve contenere almeno 10 caratteri.',
            'body.max' => 'Il testo non può superare i 10.000 caratteri.',
            'tags.max' => 'I tag non possono superare i 200 caratteri complessivi.',
        ];
    }
}
