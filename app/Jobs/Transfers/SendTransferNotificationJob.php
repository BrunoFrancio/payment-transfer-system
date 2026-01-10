<?php

namespace App\Jobs\Transfers;

use App\Exceptions\NotificationFailedException;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Services\LoggingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendTransferNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(
        public string $transactionId,
        private ?TransactionRepositoryInterface $transactionRepository = null,
        private ?LoggingService $loggingService = null,
    ) {
        $this->transactionRepository = $transactionRepository ?? app(TransactionRepositoryInterface::class);
        $this->loggingService = $loggingService ?? app(LoggingService::class);
    }

    public function handle(): void
    {
        $tx = $this->transactionRepository->findOrFail($this->transactionId);
        $transactionId = (string) $tx->id;

        $url = 'https://util.devi.tools/api/v1/notify';

        try {
            /** @var Response $response */
            $response = Http::timeout(3)->post($url, [
                'transactionId' => $tx->id,
                'amount_cents' => $tx->amount_cents,
            ]);

            if ($response->successful()) {
                $this->transactionRepository->update($transactionId, ['notification_status' => 'sent']);
                $this->loggingService->logNotificationSent($transactionId);

                return;
            }

            $statusCode = $response->status();
            $this->loggingService->logNotificationFailed($transactionId, $statusCode, $response->body());
            throw new NotificationFailedException($transactionId, $statusCode, $response->body());
        } catch (ConnectionException $e) {
            $this->loggingService->logExternalServiceTimeout('notification', $url);
            $this->loggingService->logNotificationFailed($transactionId, 0, $e->getMessage());
            throw new NotificationFailedException($transactionId, 0, 'Connection timeout: '.$e->getMessage());
        }
    }

    public function failed(): void
    {
        $this->transactionRepository->update($this->transactionId, ['notification_status' => 'failed']);
    }
}
