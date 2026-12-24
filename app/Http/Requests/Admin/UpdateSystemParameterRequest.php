<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\SystemParameter;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;
use JsonException;

final class UpdateSystemParameterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $parameter = $this->route('parameter');

        return $user instanceof User
            && $parameter instanceof SystemParameter
            && $user->can('update', $parameter);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $parameter = $this->route('parameter');
        $type = $parameter instanceof SystemParameter ? $parameter->type : 'string';

        return [
            'value' => [
                'required',
                static function (string $attribute, mixed $value, Closure $fail) use ($type): void {
                    if (! is_scalar($value)) {
                        $fail('Il valore del parametro non è valido.');

                        return;
                    }

                    $raw = trim((string) $value);

                    switch ($type) {
                        case 'int':
                            if (filter_var($raw, FILTER_VALIDATE_INT) === false) {
                                $fail('Il parametro richiede un valore numerico intero.');
                            }
                            break;
                        case 'float':
                            if (! is_numeric($raw)) {
                                $fail('Il parametro richiede un valore numerico decimale.');
                            }
                            break;
                        case 'bool':
                            if (filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null) {
                                $fail('Il parametro richiede un valore booleano (true/false o 1/0).');
                            }
                            break;
                        case 'json':
                            try {
                                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                                if (! is_array($decoded)) {
                                    $fail('Il parametro richiede un oggetto o array JSON valido.');
                                }
                            } catch (JsonException) {
                                $fail('Il valore inserito non è un JSON valido.');
                            }
                            break;
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'value.required' => 'Il valore del parametro è obbligatorio.',
        ];
    }

    public function typedValue(SystemParameter $parameter): mixed
    {
        $raw = trim((string) $this->validated('value'));

        return match ($parameter->type) {
            'int' => (int) $raw,
            'float' => (float) $raw,
            'bool' => (bool) filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE),
            'string' => $raw,
            'json' => json_decode($raw, true, 512, JSON_THROW_ON_ERROR),
            default => throw new InvalidArgumentException(
                sprintf('Tipo parametro non supportato [%s].', $parameter->type)
            ),
        };
    }
}
