<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\QuizGeneratorInterface;
use App\Enums\QuestionType;
use InvalidArgumentException;

final class ManualQuizGenerator implements QuizGeneratorInterface
{
    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{
     *     type: QuestionType,
     *     prompt: string,
     *     options: list<string>|null,
     *     correct_answer: string,
     *     explanation: string|null
     * }>
     */
    public function generate(array $payload): array
    {
        if (! isset($payload['questions']) || ! is_array($payload['questions']) || $payload['questions'] === []) {
            throw new InvalidArgumentException('Il quiz deve contenere almeno una domanda valida.');
        }

        $normalized = [];

        foreach ($payload['questions'] as $index => $rawQuestion) {
            if (! is_array($rawQuestion)) {
                throw new InvalidArgumentException(sprintf('La domanda #%d non ha un formato valido.', (int) $index + 1));
            }

            $type = $this->resolveType($rawQuestion['type'] ?? null, (int) $index + 1);
            $prompt = $this->requireNonEmptyString($rawQuestion['prompt'] ?? null, sprintf('Il testo della domanda #%d è obbligatorio.', (int) $index + 1));
            $correctAnswer = $this->requireNonEmptyString($rawQuestion['correct_answer'] ?? null, sprintf('La risposta corretta della domanda #%d è obbligatoria.', (int) $index + 1));
            $explanation = isset($rawQuestion['explanation']) && is_string($rawQuestion['explanation']) && trim($rawQuestion['explanation']) !== ''
                ? trim($rawQuestion['explanation'])
                : null;

            $options = null;

            if ($type === QuestionType::MultipleChoice) {
                $options = $this->normalizeOptions($rawQuestion['options'] ?? null, (int) $index + 1);

                if (! in_array($correctAnswer, $options, true)) {
                    throw new InvalidArgumentException(
                        sprintf('La risposta corretta della domanda #%d deve corrispondere a una delle opzioni disponibili.', (int) $index + 1)
                    );
                }
            }

            $normalized[] = [
                'type' => $type,
                'prompt' => $prompt,
                'options' => $options,
                'correct_answer' => $correctAnswer,
                'explanation' => $explanation,
            ];
        }

        return $normalized;
    }

    private function resolveType(mixed $rawType, int $questionNumber): QuestionType
    {
        if ($rawType instanceof QuestionType) {
            return $rawType;
        }

        if (is_string($rawType)) {
            $parsed = QuestionType::tryFrom(trim($rawType));
            if ($parsed !== null) {
                return $parsed;
            }
        }

        throw new InvalidArgumentException(sprintf('Tipo di domanda non valido per la domanda #%d.', $questionNumber));
    }

    private function requireNonEmptyString(mixed $value, string $errorMessage): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($errorMessage);
        }

        return trim($value);
    }

    /**
     * @return list<string>
     */
    private function normalizeOptions(mixed $rawOptions, int $questionNumber): array
    {
        if (! is_array($rawOptions)) {
            throw new InvalidArgumentException(
                sprintf('La domanda a risposta multipla #%d deve includere almeno 2 opzioni.', $questionNumber)
            );
        }

        $options = [];
        foreach ($rawOptions as $option) {
            if (! is_string($option)) {
                continue;
            }

            $trimmed = trim($option);
            if ($trimmed !== '' && ! in_array($trimmed, $options, true)) {
                $options[] = $trimmed;
            }
        }

        if (count($options) < 2) {
            throw new InvalidArgumentException(
                sprintf('La domanda a risposta multipla #%d deve avere almeno 2 opzioni distinte.', $questionNumber)
            );
        }

        return $options;
    }
}
