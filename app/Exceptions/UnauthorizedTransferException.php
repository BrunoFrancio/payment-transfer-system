<?php

namespace App\Exceptions;

use Exception;

class UnauthorizedTransferException extends Exception
{
    public function __construct(string $message = 'Transferência não autorizada pelo serviço externo.')
    {
        parent::__construct($message, 403);
    }
}
