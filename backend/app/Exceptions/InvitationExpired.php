<?php

namespace App\Exceptions;

use RuntimeException;

class InvitationExpired extends RuntimeException
{
    public function __construct(string $message = 'This invitation has already been expired.')
    {
        parent::__construct($message);
    }
}
