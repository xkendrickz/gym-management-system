<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A request that is valid input but breaks a business rule. Rendered as
 * {"message": ...} with status 400, or 409 when the thing is already done.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, private int $status = 400)
    {
        parent::__construct($message);
    }

    public function render()
    {
        return response()->json(['message' => $this->getMessage()], $this->status);
    }
}
