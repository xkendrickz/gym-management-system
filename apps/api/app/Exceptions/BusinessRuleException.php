<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;

/**
 * A request that is valid input but breaks a business rule. Rendered as
 * {"message": ...} with status 400, or 409 when the thing is already done.
 * It is a normal answer, so it is not logged as an error.
 */
class BusinessRuleException extends RuntimeException implements ShouldntReport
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
