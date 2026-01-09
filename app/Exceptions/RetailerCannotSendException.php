<?php

namespace App\Exceptions;

use Exception;

class RetailerCannotSendException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'Lojistas não podem enviar dinheiro. Apenas usuários comuns podem realizar transferências.',
            422
        );
    }
}
