<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

class LoggingService
{
    /**
     * Log de transação criada com sucesso
     */
    public function logTransactionCreated(string $transactionId, int $amountCents, string $payerId, string $payeeId): void
    {
        Log::info('Transaction created', [
            'transaction_id' => $transactionId,
            'amount_cents' => $amountCents,
            'payer_id' => $payerId,
            'payee_id' => $payeeId,
            'type' => 'transaction.created',
        ]);
    }
    
    /**
     * Log de falha na autorização
     */
    public function logAuthorizationFailed(string $payerId, string $payeeId, int $amountCents): void
    {
        Log::warning('Transfer authorization failed', [
            'payer_id' => $payerId,
            'payee_id' => $payeeId,
            'amount_cents' => $amountCents,
            'type' => 'authorization.failed',
        ]);
    }
    
    /**
     * Log de saldo insuficiente
     */
    public function logInsufficientBalance(string $payerId, int $balanceCents, int $requiredCents): void
    {
        Log::warning('Insufficient balance', [
            'payer_id' => $payerId,
            'balance_cents' => $balanceCents,
            'required_cents' => $requiredCents,
            'type' => 'balance.insufficient',
        ]);
    }
    
    /**
     * Log de tentativa de transferência por lojista
     */
    public function logRetailerTransferAttempt(string $retailerId): void
    {
        Log::warning('Retailer attempted to send money', [
            'retailer_id' => $retailerId,
            'type' => 'transfer.retailer_attempt',
        ]);
    }
    
    /**
     * Log de falha em serviço externo
     */
    public function logExternalServiceFailure(string $service, string $url, int $statusCode, ?string $error = null): void
    {
        Log::error('External service failure', [
            'service' => $service,
            'url' => $url,
            'status_code' => $statusCode,
            'error' => $error,
            'type' => 'external_service.failure',
        ]);
    }
    
    /**
     * Log de timeout em serviço externo
     */
    public function logExternalServiceTimeout(string $service, string $url): void
    {
        Log::warning('External service timeout', [
            'service' => $service,
            'url' => $url,
            'type' => 'external_service.timeout',
        ]);
    }
    
    /**
     * Log de notificação enviada
     */
    public function logNotificationSent(string $transactionId): void
    {
        Log::info('Notification sent', [
            'transaction_id' => $transactionId,
            'type' => 'notification.sent',
        ]);
    }
    
    /**
     * Log de falha na notificação
     */
    public function logNotificationFailed(string $transactionId, int $statusCode, ?string $error = null): void
    {
        Log::error('Notification failed', [
            'transaction_id' => $transactionId,
            'status_code' => $statusCode,
            'error' => $error,
            'type' => 'notification.failed',
        ]);
    }
}
