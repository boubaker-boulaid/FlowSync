<?php

namespace App\Exceptions;

use RuntimeException;

class EmailNotVerified extends RuntimeException
{
    public function __construct(string $message = 'Please verify your email address first.')
    {
        parent::__construct($message);
    }
}
