<?php

namespace App\Exceptions;

use Exception;

class PayeeNotFoundException extends Exception
{
    public function __construct(string $payeeId)
    {
        parent::__construct("Recebedor não encontrado: {$payeeId}", 404);
    }
}
