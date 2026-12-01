<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidGoogleTokenException extends RuntimeException
{
    /**
     * Create a new exception instance.
     */
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
