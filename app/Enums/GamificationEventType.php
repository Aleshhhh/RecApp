<?php

declare(strict_types=1);

namespace App\Enums;

enum GamificationEventType: string
{
    case Login = 'login';
    case MaterialUploaded = 'material_uploaded';
    case ThreadPublished = 'thread_published';
    case ReplyPublished = 'reply_published';
    case ReplyMarkedCorrect = 'reply_marked_correct';
    case FileCompleted = 'file_completed';
    case QuizCompleted = 'quiz_completed';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Accesso giornaliero',
            self::MaterialUploaded => 'Caricamento materiale',
            self::ThreadPublished => 'Pubblicazione thread',
            self::ReplyPublished => 'Risposta a un thread',
            self::ReplyMarkedCorrect => 'Risposta segnata corretta',
            self::FileCompleted => 'Completamento file',
            self::QuizCompleted => 'Completamento quiz',
        };
    }
}
