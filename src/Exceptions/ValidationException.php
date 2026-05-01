<?php

declare(strict_types=1);

namespace ProStackNG\Exceptions;

class ValidationException extends ProStackException
{
    /** @var array<string,string> */
    public readonly array $fields;

    public function __construct(string $message, array $response = [])
    {
        parent::__construct($message, 422, $response);
        $this->fields = $response['fields'] ?? [];
    }
}
