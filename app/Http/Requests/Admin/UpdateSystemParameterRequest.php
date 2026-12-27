<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\SystemParameter;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use InvalidArgumentException;
use JsonException;
use stdClass;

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
        $key = $parameter instanceof SystemParameter ? $parameter->key : '';
        $range = self::allowedRange($key);

        return [
            'value' => [
                'required',
                static function (string $attribute, mixed $value, Closure $fail) use ($type, $key, $range): void {
                    if (! is_scalar($value)) {
                        $fail('Il valore del parametro non è valido.');

                        return;
                    }

                    $raw = trim((string) $value);

                    if ($key === 'gamification.streak_bonuses') {
                        if (! self::isStreakBonusMap($raw)) {
                            $fail('Inserisci un oggetto JSON non vuoto: giorni interi positivi come chiavi e punti interi tra 0 e 10000 come valori, es. {"5":25}.');
                        }

                        return;
                    }

                    if ($range !== null) {
                        [$min, $max] = $range;
                        $number = filter_var($raw, $type === 'float' ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT);

                        if ($number === false || $number < $min || $number > $max) {
                            $fail(sprintf('Il valore deve essere un numero%s compreso tra %d e %d.', $type === 'float' ? '' : ' intero', $min, $max));
                        }

                        return;
                    }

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
     * @return array{int, int}|null
     */
    private static function allowedRange(string $key): ?array
    {
        return match (true) {
            $key === 'study_plans.quiz_pass_threshold_percent' => [1, 100],
            // 105M is PHP's upload_max_filesize: a higher limit could never be honoured.
            $key === 'upload.max_file_size_mb' => [1, 105],
            $key === 'upload.daily_quota_per_student' => [1, 1000],
            $key === 'gamification.daily_missions.count' => [1, 10],
            $key === 'gamification.daily_missions.all_completed_bonus',
            str_starts_with($key, 'gamification.points.'),
            str_starts_with($key, 'gamification.daily_cap.') => [0, 1000],
            default => null,
        };
    }

    private static function isStreakBonusMap(string $raw): bool
    {
        // Decoded as object on purpose: a JSON list must not pass as a map.
        $decoded = json_decode($raw);

        if (! $decoded instanceof stdClass || (array) $decoded === []) {
            return false;
        }

        foreach ((array) $decoded as $days => $points) {
            if (preg_match('/^[1-9]\d*$/', (string) $days) !== 1 || ! is_int($points) || $points < 0 || $points > 10000) {
                return false;
            }
        }

        return true;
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
