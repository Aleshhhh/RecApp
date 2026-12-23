<?php

declare(strict_types=1);

use App\Contracts\DTO\StoredFileData;
use App\Enums\FileFormat;
use App\Events\MaterialUploaded;
use App\Events\QuizCompleted;
use App\Events\ReplyCreated;
use App\Events\ReplyMarkedCorrect;
use App\Events\StudyFileCompleted;
use App\Events\ThreadCreated;
use App\Events\UserLoggedIn;

test('all domain events and DTOs are final readonly classes', function (string $className): void {
    $reflection = new ReflectionClass($className);

    expect($reflection->isFinal())->toBeTrue();
    expect($reflection->isReadOnly())->toBeTrue();
})->with([
    UserLoggedIn::class,
    MaterialUploaded::class,
    ThreadCreated::class,
    ReplyCreated::class,
    ReplyMarkedCorrect::class,
    StudyFileCompleted::class,
    QuizCompleted::class,
    StoredFileData::class,
]);

test('domain events and StoredFileData preserve typed immutable payloads', function (): void {
    $now = new DateTimeImmutable('2026-12-23T12:00:00+01:00');

    $loggedIn = new UserLoggedIn(userId: 10, occurredAt: $now, ipAddress: '127.0.0.1');
    expect($loggedIn->userId)->toBe(10);
    expect($loggedIn->ipAddress)->toBe('127.0.0.1');

    $uploaded = new MaterialUploaded(materialId: 1, courseId: 2, uploaderId: 3, occurredAt: $now);
    expect($uploaded->materialId)->toBe(1);
    expect($uploaded->courseId)->toBe(2);
    expect($uploaded->uploaderId)->toBe(3);

    $thread = new ThreadCreated(threadId: 5, courseId: 2, authorId: 3, occurredAt: $now);
    expect($thread->threadId)->toBe(5);

    $reply = new ReplyCreated(replyId: 8, threadId: 5, threadAuthorId: 3, authorId: 4, occurredAt: $now);
    expect($reply->replyId)->toBe(8);
    expect($reply->threadAuthorId)->toBe(3);

    $correct = new ReplyMarkedCorrect(replyId: 8, threadId: 5, threadAuthorId: 3, replyAuthorId: 4, occurredAt: $now);
    expect($correct->replyAuthorId)->toBe(4);

    $fileDone = new StudyFileCompleted(userId: 10, studyPlanId: 11, studyPlanItemId: 12, occurredAt: $now);
    expect($fileDone->studyPlanItemId)->toBe(12);

    $quizDone = new QuizCompleted(
        userId: 10,
        studyPlanId: 11,
        quizId: 13,
        quizAttemptId: 14,
        scorePercentage: 87.5,
        passed: true,
        occurredAt: $now,
    );
    expect($quizDone->scorePercentage)->toBe(87.5);
    expect($quizDone->passed)->toBeTrue();

    $fileData = new StoredFileData(
        uuid: '01944200-0000-7000-8000-000000000000',
        storagePath: 'materials/01944200-0000-7000-8000-000000000000.pdf',
        originalName: 'appunti-analisi.pdf',
        mimeType: 'application/pdf',
        format: FileFormat::Pdf,
        sizeBytes: 204800,
    );
    expect($fileData->format)->toBe(FileFormat::Pdf);
    expect($fileData->disk)->toBe('s3');
});
