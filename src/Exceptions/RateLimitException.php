<?php

declare(strict_types=1);

namespace ProStackNG\Exceptions;

class RateLimitException extends ProStackException
{
    public function __construct(
        string $message,
        public readonly int $retryAfter = 60,
        array $response = []
    ) {
        parent::__construct($message, 429, $response);
    }
}
