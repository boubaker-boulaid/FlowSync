<?php

namespace App\Exceptions;

use RuntimeException;

class InvitationExpired extends RuntimeException
{
    public function __construct(string $message = 'This invitation has expired.')
    {
        parent::__construct($message);
    }
}
