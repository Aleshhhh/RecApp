<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\QuestionType;

interface QuizGeneratorInterface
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
    public function generate(array $payload): array;
}
