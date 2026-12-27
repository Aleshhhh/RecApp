<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class InvalidEmailTokenException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $expired = false,
        public readonly ?string $email = null,
    ) {
        parent::__construct($message);
    }
}
