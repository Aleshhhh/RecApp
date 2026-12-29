<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class AiQuizGenerationException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus,
    ) {
        parent::__construct($message);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    public static function disabled(): self
    {
        return new self(
            'La generazione automatica dei quiz con AI non è attiva in questo ambiente.',
            503,
        );
    }

    public static function notConfigured(): self
    {
        return new self(
            'Il servizio di generazione quiz AI non è configurato correttamente (chiave API o endpoint mancante).',
            503,
        );
    }

    public static function upstreamFailure(int $status): self
    {
        return new self(
            sprintf('Il provider AI esterno ha restituito un errore HTTP %d.', $status),
            502,
        );
    }

    public static function connectionFailure(): self
    {
        return new self(
            'Il servizio AI non ha risposto in tempo. Riprova tra poco, magari con meno domande.',
            502,
        );
    }

    public static function invalidResponse(string $detail): self
    {
        return new self(
            sprintf('La risposta del provider AI non è valida: %s', $detail),
            502,
        );
    }
}
