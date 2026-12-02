<?php

namespace App\Exceptions;

use RuntimeException;

class RegistrationDisabled extends RuntimeException
{
    public function __construct(string $message = 'Registration is disabled.')
    {
        parent::__construct($message);
    }
}
