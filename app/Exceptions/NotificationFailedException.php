<?php

namespace App\Exceptions;

use Exception;

class NotificationFailedException extends Exception
{
    public function __construct(string $transactionId, int $statusCode, string $message = '')
    {
        $errorMessage = "Falha ao enviar notificação para transação {$transactionId}. Status: {$statusCode}";
        
        if ($message) {
            $errorMessage .= " - {$message}";
        }
        
        parent::__construct($errorMessage, 500);
    }
}
