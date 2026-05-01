<?php

declare(strict_types=1);

namespace ProStackNG\Exceptions;

use RuntimeException;

class ProStackException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly array $response = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
    }
}
