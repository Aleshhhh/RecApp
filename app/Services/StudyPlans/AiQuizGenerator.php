<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Contracts\QuizGeneratorInterface;
use App\Enums\QuestionType;
use App\Exceptions\AiQuizGenerationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use JsonException;

final class AiQuizGenerator implements QuizGeneratorInterface
{
    private const array ALLOWED_DIFFICULTIES = ['base', 'intermedio', 'avanzato'];

    private const int MIN_QUESTIONS = 1;

    private const int MAX_QUESTIONS = 15;

    private const int DEFAULT_QUESTIONS = 5;

    public function __construct(
        private readonly string $baseUrl,
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $timeoutSeconds,
        private readonly ManualQuizGenerator $validator,
    ) {}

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
        if (array_key_exists('questions', $payload)) {
            return $this->validator->generate($payload);
        }

        $trimmedBaseUrl = rtrim(trim($this->baseUrl), '/');
        $trimmedApiKey = $this->apiKey !== null ? trim($this->apiKey) : '';
        $trimmedModel = trim($this->model);

        if ($trimmedBaseUrl === '' || $trimmedApiKey === '' || $trimmedModel === '') {
            throw AiQuizGenerationException::notConfigured();
        }

        $materialTitle = $this->requireMaterialTitle($payload['material_title'] ?? null);
        $questionCount = $this->resolveQuestionCount($payload['question_count'] ?? null);
        $difficulty = $this->resolveDifficulty($payload['difficulty'] ?? null);
        $includeOpenEnded = $this->resolveIncludeOpenEnded($payload['include_open_ended'] ?? null);

        $courseName = $this->optionalTrimmedString($payload['course_name'] ?? null);
        $materialType = $this->optionalTrimmedString($payload['material_type'] ?? null);
        $materialDescription = $this->optionalTrimmedString($payload['material_description'] ?? null);
        $focusNotes = $this->optionalTrimmedString($payload['focus_notes'] ?? ($payload['source_text'] ?? null));

        $systemPrompt = $this->buildSystemPrompt($includeOpenEnded);
        $userPrompt = $this->buildUserPrompt(
            materialTitle: $materialTitle,
            questionCount: $questionCount,
            difficulty: $difficulty,
            includeOpenEnded: $includeOpenEnded,
            courseName: $courseName,
            materialType: $materialType,
            materialDescription: $materialDescription,
            focusNotes: $focusNotes,
        );

        try {
            $response = Http::baseUrl($trimmedBaseUrl)
                ->withToken($trimmedApiKey)
                ->acceptJson()
                ->asJson()
                ->timeout(max(1, $this->timeoutSeconds))
                ->post('/chat/completions', [
                    'model' => $trimmedModel,
                    'temperature' => 0.3,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw AiQuizGenerationException::connectionFailure($e->getMessage());
        }

        if (! $response->successful()) {
            throw AiQuizGenerationException::upstreamFailure($response->status());
        }

        $content = $response->json('choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw AiQuizGenerationException::invalidResponse('contenuto choices.0.message.content assente o vuoto.');
        }

        $cleaned = $this->stripCodeFences($content);

        try {
            $decoded = json_decode($cleaned, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw AiQuizGenerationException::invalidResponse('JSON non valido.');
        }

        if (! is_array($decoded)) {
            throw AiQuizGenerationException::invalidResponse('il payload decodificato non è un oggetto JSON.');
        }

        /** @var array<string, mixed> $decodedPayload */
        $decodedPayload = $decoded;

        try {
            return $this->validator->generate($decodedPayload);
        } catch (InvalidArgumentException $e) {
            throw AiQuizGenerationException::invalidResponse($e->getMessage());
        }
    }

    private function requireMaterialTitle(mixed $rawTitle): string
    {
        if (! is_string($rawTitle) || trim($rawTitle) === '') {
            throw new InvalidArgumentException('Il titolo del materiale è obbligatorio per generare un quiz AI.');
        }

        return trim($rawTitle);
    }

    private function resolveQuestionCount(mixed $rawCount): int
    {
        if ($rawCount === null) {
            return self::DEFAULT_QUESTIONS;
        }

        if (is_int($rawCount)) {
            $count = $rawCount;
        } elseif (is_numeric($rawCount) && (string) (int) $rawCount === trim((string) $rawCount)) {
            $count = (int) $rawCount;
        } else {
            throw new InvalidArgumentException(
                sprintf('Il numero di domande deve essere un intero compreso tra %d e %d.', self::MIN_QUESTIONS, self::MAX_QUESTIONS)
            );
        }

        if ($count < self::MIN_QUESTIONS || $count > self::MAX_QUESTIONS) {
            throw new InvalidArgumentException(
                sprintf('Il numero di domande deve essere compreso tra %d e %d.', self::MIN_QUESTIONS, self::MAX_QUESTIONS)
            );
        }

        return $count;
    }

    private function resolveDifficulty(mixed $rawDifficulty): string
    {
        if ($rawDifficulty === null) {
            return 'intermedio';
        }

        if (! is_string($rawDifficulty)) {
            throw new InvalidArgumentException('La difficoltà del quiz non è valida.');
        }

        $normalized = strtolower(trim($rawDifficulty));

        if (! in_array($normalized, self::ALLOWED_DIFFICULTIES, true)) {
            throw new InvalidArgumentException('La difficoltà deve essere una tra: base, intermedio, avanzato.');
        }

        return $normalized;
    }

    private function resolveIncludeOpenEnded(mixed $rawIncludeOpenEnded): bool
    {
        if ($rawIncludeOpenEnded === null) {
            return true;
        }

        return (bool) $rawIncludeOpenEnded;
    }

    private function optionalTrimmedString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function buildSystemPrompt(bool $includeOpenEnded): string
    {
        $typeConstraint = $includeOpenEnded
            ? 'Usa i tipi "multiple_choice" e "open_ended".'
            : 'Usa esclusivamente il tipo "multiple_choice" (non includere domande a risposta aperta).';

        return implode(' ', [
            'Sei un docente universitario italiano esperto in active recall e valutazione formativa.',
            'Rispondi esclusivamente con un oggetto JSON valido nel formato {"questions": [...]}, senza testo aggiuntivo.',
            'Ogni domanda deve contenere: "type", "prompt", "options", "correct_answer", "explanation".',
            $typeConstraint,
            'Per "multiple_choice": "options" deve essere un array di 3 o 4 stringhe distinte e "correct_answer" deve coincidere esattamente con uno degli elementi di "options".',
            'Per "open_ended": "options" deve essere null e "correct_answer" deve contenere la soluzione di riferimento concisa.',
            'Scrivi tutte le domande, le opzioni, le risposte e le spiegazioni in italiano accademico chiaro.',
        ]);
    }

    private function buildUserPrompt(
        string $materialTitle,
        int $questionCount,
        string $difficulty,
        bool $includeOpenEnded,
        ?string $courseName,
        ?string $materialType,
        ?string $materialDescription,
        ?string $focusNotes,
    ): string {
        $lines = [
            sprintf('Genera esattamente %d domande di verifica universitaria.', $questionCount),
            sprintf('Difficoltà richiesta: %s.', $difficulty),
            sprintf('Titolo materiale: %s', $materialTitle),
        ];

        if ($courseName !== null) {
            $lines[] = sprintf('Insegnamento: %s', $courseName);
        }

        if ($materialType !== null) {
            $lines[] = sprintf('Tipologia materiale: %s', $materialType);
        }

        if ($materialDescription !== null) {
            $lines[] = sprintf('Descrizione materiale: %s', $materialDescription);
        }

        if ($focusNotes !== null) {
            $lines[] = sprintf('Note o argomenti specifici su cui concentrarsi: %s', $focusNotes);
        }

        $lines[] = $includeOpenEnded
            ? 'Includi un buon bilanciamento tra risposta multipla e risposta aperta.'
            : 'Genera solo domande a risposta multipla.';

        return implode("\n", $lines);
    }

    private function stripCodeFences(string $content): string
    {
        $trimmed = trim($content);
        $stripped = preg_replace('/^```(?:json)?\s*\R?(.*?)\R?\s*```$/is', '$1', $trimmed);

        return trim(is_string($stripped) ? $stripped : $trimmed);
    }
}
