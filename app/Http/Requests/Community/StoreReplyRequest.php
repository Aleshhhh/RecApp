<?php

declare(strict_types=1);

namespace App\Http\Requests\Community;

use Illuminate\Foundation\Http\FormRequest;

final class StoreReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->is_active;
    }

    /**
     * Optional attachment validation is intentionally deferred to CommunityService /
     * SiloFileStorageService so an invalid attachment never blocks reply creation (UML 3.6).
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:3', 'max:10000'],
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
            'body.required' => 'Scrivi il testo della risposta.',
            'body.min' => 'La risposta deve contenere almeno 3 caratteri.',
            'body.max' => 'La risposta non può superare i 10.000 caratteri.',
        ];
    }
}
