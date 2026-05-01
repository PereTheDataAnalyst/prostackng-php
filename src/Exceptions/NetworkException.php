<?php

declare(strict_types=1);

namespace ProStackNG\Exceptions;

class NetworkException extends ProStackException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, [], $previous);
    }
}
