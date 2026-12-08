<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A business rule was violated (maps to HTTP 422 with a stable error code).
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, protected string $errorCode = 'business_rule_violation')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
