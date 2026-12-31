<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class BsreException extends RuntimeException
{
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly bool $isServerUnavailable = false,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
