<?php

declare(strict_types=1);

namespace ProStackNG\Exceptions;

class InsufficientBalanceException extends ProStackException
{
    public function __construct(
        string $message,
        public readonly float $balance = 0.0,
        public readonly float $required = 0.0,
        array $response = []
    ) {
        parent::__construct($message, 402, $response);
    }
}
