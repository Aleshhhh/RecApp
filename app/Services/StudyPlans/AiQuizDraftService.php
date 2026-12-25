<?php

declare(strict_types=1);

namespace App\Services\StudyPlans;

use App\Exceptions\AiQuizGenerationException;
use App\Models\Material;

final class AiQuizDraftService
{
    public function __construct(
        private readonly AiQuizGenerator $generator,
        private readonly bool $enabled,
    ) {}

    /**
     * @return array{
     *     suggested_title: string,
     *     questions: list<array{
     *         type: string,
     *         prompt: string,
     *         options: list<string>|null,
     *         correct_answer: string,
     *         explanation: string|null
     *     }>
     * }
     */
    public function generateDraftForMaterial(
        Material $material,
        int $questionCount,
        string $difficulty,
        bool $includeOpenEnded,
        ?string $focusNotes = null,
    ): array {
        if (! $this->enabled) {
            throw AiQuizGenerationException::disabled();
        }

        $material->loadMissing('course');

        $questions = $this->generator->generate([
            'material_title' => $material->title,
            'course_name' => $material->course?->name,
            'material_type' => $material->type->label(),
            'material_description' => $material->description,
            'question_count' => $questionCount,
            'difficulty' => $difficulty,
            'include_open_ended' => $includeOpenEnded,
            'focus_notes' => $focusNotes,
        ]);

        return [
            'suggested_title' => mb_substr(sprintf('Verifica AI: %s', trim($material->title)), 0, 180),
            'questions' => array_map(static fn (array $question): array => [
                'type' => $question['type']->value,
                'prompt' => $question['prompt'],
                'options' => $question['options'],
                'correct_answer' => $question['correct_answer'],
                'explanation' => $question['explanation'],
            ], $questions),
        ];
    }
}
