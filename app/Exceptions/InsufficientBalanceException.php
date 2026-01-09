<?php

namespace App\Exceptions;

use Exception;

class InsufficientBalanceException extends Exception
{
    public function __construct(int $balanceCents, int $requiredCents)
    {
        $balance = number_format($balanceCents / 100, 2, ',', '.');
        $required = number_format($requiredCents / 100, 2, ',', '.');
        
        parent::__construct(
            "Saldo insuficiente. Saldo disponível: R$ {$balance}, valor necessário: R$ {$required}",
            422
        );
    }
}
