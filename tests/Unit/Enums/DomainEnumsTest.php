<?php

declare(strict_types=1);

use App\Enums\AccessStatus;
use App\Enums\FileFormat;
use App\Enums\GamificationEventType;
use App\Enums\MaterialType;
use App\Enums\QuestionType;
use App\Enums\StudyItemStatus;
use App\Enums\ThreadStatus;
use App\Enums\UserRole;

test('all domain backed enums match GLOSSARY values and provide Italian labels', function (): void {
    expect(array_column(UserRole::cases(), 'value'))->toBe(['student', 'admin']);
    expect(array_column(AccessStatus::cases(), 'value'))->toBe(['allowed', 'denied']);
    expect(array_column(MaterialType::cases(), 'value'))->toBe([
        'notes',
        'concept_maps',
        'handouts',
        'solved_exercises',
    ]);
    expect(array_column(FileFormat::cases(), 'value'))->toBe(['pdf', 'docx', 'pptx', 'png', 'jpg']);
    expect(array_column(ThreadStatus::cases(), 'value'))->toBe(['open', 'closed']);
    expect(array_column(StudyItemStatus::cases(), 'value'))->toBe(['locked', 'unlocked', 'completed']);
    expect(array_column(QuestionType::cases(), 'value'))->toBe(['multiple_choice', 'open_ended']);
    expect(array_column(GamificationEventType::cases(), 'value'))->toBe([
        'login',
        'material_uploaded',
        'thread_published',
        'reply_published',
        'reply_marked_correct',
        'file_completed',
        'quiz_completed',
    ]);

    foreach ([
        ...UserRole::cases(),
        ...AccessStatus::cases(),
        ...MaterialType::cases(),
        ...FileFormat::cases(),
        ...ThreadStatus::cases(),
        ...StudyItemStatus::cases(),
        ...QuestionType::cases(),
        ...GamificationEventType::cases(),
    ] as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
    }
});

test('FileFormat resolves allowed extensions and MIME types accurately', function (): void {
    expect(FileFormat::fromExtension('PDF'))->toBe(FileFormat::Pdf);
    expect(FileFormat::fromExtension('.jpeg'))->toBe(FileFormat::Jpg);
    expect(FileFormat::fromExtension('docx'))->toBe(FileFormat::Docx);
    expect(FileFormat::fromExtension('pptx'))->toBe(FileFormat::Pptx);
    expect(FileFormat::fromExtension('png'))->toBe(FileFormat::Png);
    expect(FileFormat::fromExtension('exe'))->toBeNull();

    expect(FileFormat::allAllowedMimeTypes())->toBe([
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'image/png',
        'image/jpeg',
    ]);
});
