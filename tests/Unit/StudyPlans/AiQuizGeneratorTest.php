<?php

declare(strict_types=1);

use App\Enums\QuestionType;
use App\Exceptions\AiQuizGenerationException;
use App\Services\StudyPlans\AiQuizGenerator;
use App\Services\StudyPlans\ManualQuizGenerator;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

function makeAiQuizGenerator(
    ?string $apiKey = 'sk-test-123',
    string $baseUrl = 'https://ai.example.test/v1/',
    string $model = 'gpt-4o-mini',
    int $timeoutSeconds = 15,
): AiQuizGenerator {
    return new AiQuizGenerator(
        baseUrl: $baseUrl,
        apiKey: $apiKey,
        model: $model,
        timeoutSeconds: $timeoutSeconds,
        validator: new ManualQuizGenerator,
    );
}

test('AiQuizGenerator calls OpenAI-compatible chat completions endpoint and hydrates validated questions', function (): void {
    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'choices' => [
                [
                    'message' => [
                        'content' => json_encode([
                            'questions' => [
                                [
                                    'type' => 'multiple_choice',
                                    'prompt' => '  Qual è la complessità media di MergeSort?  ',
                                    'options' => ['O(n)', ' O(n log n) ', 'O(n^2)', 'O(n log n)'],
                                    'correct_answer' => 'O(n log n)',
                                    'explanation' => '  Divide il vettore in due metà ad ogni passo ricorsivo.  ',
                                ],
                                [
                                    'type' => 'open_ended',
                                    'prompt' => 'Descrivi il teorema master.',
                                    'options' => ['ignorata'],
                                    'correct_answer' => 'Fornisce la complessità asintotica delle ricorrenze divide-et-impera.',
                                    'explanation' => '   ',
                                ],
                            ],
                        ], JSON_THROW_ON_ERROR),
                    ],
                ],
            ],
        ], 200),
    ]);

    $result = makeAiQuizGenerator()->generate([
        'material_title' => 'Algoritmi di ordinamento',
        'course_name' => 'Algoritmi e Strutture Dati',
        'material_type' => 'Dispense',
        'material_description' => 'Analisi asintotica e divide-et-impera.',
        'question_count' => 2,
        'difficulty' => 'avanzato',
        'include_open_ended' => true,
        'focus_notes' => 'MergeSort e ricorrenze',
    ]);

    Http::assertSent(static function (Request $request): bool {
        $data = $request->data();

        return $request->url() === 'https://ai.example.test/v1/chat/completions'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer sk-test-123')
            && ($data['model'] ?? null) === 'gpt-4o-mini'
            && ($data['response_format']['type'] ?? null) === 'json_object'
            && is_array($data['messages'] ?? null)
            && count($data['messages']) === 2;
    });

    expect($result)->toHaveCount(2)
        ->and($result[0])->toBe([
            'type' => QuestionType::MultipleChoice,
            'prompt' => 'Qual è la complessità media di MergeSort?',
            'options' => ['O(n)', 'O(n log n)', 'O(n^2)'],
            'correct_answer' => 'O(n log n)',
            'explanation' => 'Divide il vettore in due metà ad ogni passo ricorsivo.',
        ])
        ->and($result[1])->toBe([
            'type' => QuestionType::OpenEnded,
            'prompt' => 'Descrivi il teorema master.',
            'options' => null,
            'correct_answer' => 'Fornisce la complessità asintotica delle ricorrenze divide-et-impera.',
            'explanation' => null,
        ]);
});

test('AiQuizGenerator strips markdown code fences from JSON response', function (): void {
    $fenced = "```json\n".json_encode([
        'questions' => [
            [
                'type' => 'multiple_choice',
                'prompt' => 'Quale struttura implementa una coda LIFO?',
                'options' => ['Pila', 'Coda', 'Grafo'],
                'correct_answer' => 'Pila',
                'explanation' => 'Last-In First-Out.',
            ],
        ],
    ], JSON_THROW_ON_ERROR)."\n```";

    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response([
            'choices' => [['message' => ['content' => $fenced]]],
        ], 200),
    ]);

    $result = makeAiQuizGenerator()->generate([
        'material_title' => 'Strutture dati lineari',
        'include_open_ended' => false,
    ]);

    expect($result)->toHaveCount(1)
        ->and($result[0]['type'])->toBe(QuestionType::MultipleChoice)
        ->and($result[0]['correct_answer'])->toBe('Pila');
});

test('AiQuizGenerator passes explicit manual questions straight through without HTTP call', function (): void {
    Http::fake();

    $generator = makeAiQuizGenerator(apiKey: null);

    $result = $generator->generate([
        'questions' => [
            [
                'type' => 'open_ended',
                'prompt' => 'Definisci un albero binario di ricerca.',
                'correct_answer' => 'Ogni nodo sinistro ha chiave minore e ogni destro maggiore.',
            ],
        ],
    ]);

    Http::assertNothingSent();

    expect($result)->toHaveCount(1)
        ->and($result[0]['type'])->toBe(QuestionType::OpenEnded);

    expect(static fn () => $generator->generate(['questions' => []]))
        ->toThrow(InvalidArgumentException::class);
});

test('AiQuizGenerator fails fast with 503 when API key is missing', function (): void {
    Http::fake();

    try {
        makeAiQuizGenerator(apiKey: '   ')->generate([
            'material_title' => 'Analisi Matematica I',
        ]);
        $this->fail('Expected AiQuizGenerationException to be thrown.');
    } catch (AiQuizGenerationException $e) {
        expect($e->httpStatus())->toBe(503);
    }

    Http::assertNothingSent();
});

test('AiQuizGenerator fails fast on invalid input payloads', function (array $payload): void {
    Http::fake();

    expect(static fn () => makeAiQuizGenerator()->generate($payload))
        ->toThrow(InvalidArgumentException::class);

    Http::assertNothingSent();
})->with([
    'missing material title' => [[]],
    'empty material title' => [['material_title' => '   ']],
    'question count zero' => [['material_title' => 'Appunti', 'question_count' => 0]],
    'question count too high' => [['material_title' => 'Appunti', 'question_count' => 16]],
    'invalid difficulty' => [['material_title' => 'Appunti', 'difficulty' => 'impossibile']],
]);

test('AiQuizGenerator fails fast with 502 on upstream HTTP error status', function (int $status): void {
    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response(['error' => 'upstream'], $status),
    ]);

    try {
        makeAiQuizGenerator()->generate([
            'material_title' => 'Fisica Generale',
        ]);
        $this->fail('Expected AiQuizGenerationException to be thrown.');
    } catch (AiQuizGenerationException $e) {
        expect($e->httpStatus())->toBe(502)
            ->and($e->getMessage())->toContain((string) $status);
    }
})->with([429, 500]);

test('AiQuizGenerator fails fast with 502 on invalid or inconsistent model output', function (array $body): void {
    Http::fake([
        'https://ai.example.test/v1/chat/completions' => Http::response($body, 200),
    ]);

    try {
        makeAiQuizGenerator()->generate([
            'material_title' => 'Basi di Dati',
        ]);
        $this->fail('Expected AiQuizGenerationException to be thrown.');
    } catch (AiQuizGenerationException $e) {
        expect($e->httpStatus())->toBe(502);
    }
})->with([
    'empty content' => [['choices' => [['message' => ['content' => '   ']]]]],
    'malformed json' => [['choices' => [['message' => ['content' => '{invalid-json']]]]],
    'mcq answer not in options' => [[
        'choices' => [[
            'message' => [
                'content' => json_encode([
                    'questions' => [[
                        'type' => 'multiple_choice',
                        'prompt' => 'Domanda?',
                        'options' => ['A', 'B'],
                        'correct_answer' => 'C',
                    ]],
                ], JSON_THROW_ON_ERROR),
            ],
        ]],
    ]],
]);
