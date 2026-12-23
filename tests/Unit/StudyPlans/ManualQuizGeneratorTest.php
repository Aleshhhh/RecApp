<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Services\StudyPlans\ManualQuizGenerator;

test('ManualQuizGenerator normalizes valid multiple choice and open-ended questions', function (): void {
    $generator = new ManualQuizGenerator;

    $result = $generator->generate([
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => '  Qual è la complessità media di QuickSort?  ',
                'options' => ['O(n)', ' O(n log n) ', 'O(n^2)', 'O(n log n)'],
                'correct_answer' => 'O(n log n)',
                'explanation' => '  Partizionamento bilanciato in media.  ',
            ],
            [
                'type' => QuestionType::OpenEnded,
                'prompt' => 'Spiega il teorema di Bayes.',
                'options' => ['ignorata'],
                'correct_answer' => 'P(A|B) = P(B|A)P(A)/P(B)',
                'explanation' => '   ',
            ],
        ],
    ]);

    expect($result)->toHaveCount(2)
        ->and($result[0])->toBe([
            'type' => QuestionType::MultipleChoice,
            'prompt' => 'Qual è la complessità media di QuickSort?',
            'options' => ['O(n)', 'O(n log n)', 'O(n^2)'],
            'correct_answer' => 'O(n log n)',
            'explanation' => 'Partizionamento bilanciato in media.',
        ])
        ->and($result[1])->toBe([
            'type' => QuestionType::OpenEnded,
            'prompt' => 'Spiega il teorema di Bayes.',
            'options' => null,
            'correct_answer' => 'P(A|B) = P(B|A)P(A)/P(B)',
            'explanation' => null,
        ]);
});

test('ManualQuizGenerator fails fast on invalid payloads', function (array $payload): void {
    $generator = new ManualQuizGenerator;

    expect(fn () => $generator->generate($payload))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty payload' => [[]],
    'empty questions' => [['questions' => []]],
    'invalid type' => [['questions' => [['type' => 'true_false', 'prompt' => 'Q?', 'correct_answer' => 'Si']]]],
    'empty prompt' => [['questions' => [['type' => 'open_ended', 'prompt' => '   ', 'correct_answer' => 'A']]]],
    'mcq too few options' => [['questions' => [['type' => 'multiple_choice', 'prompt' => 'Q?', 'options' => ['Solo una'], 'correct_answer' => 'Solo una']]]],
    'mcq answer not in options' => [['questions' => [['type' => 'multiple_choice', 'prompt' => 'Q?', 'options' => ['A', 'B'], 'correct_answer' => 'C']]]],
]);
