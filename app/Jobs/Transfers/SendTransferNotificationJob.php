<?php

namespace App\Jobs\Transfers;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;

class SendTransferNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(public string $transactionId) {}

    public function handle(): void
    {
        $tx = Transaction::query()->findOrFail($this->transactionId);

        $url = 'https://util.devi.tools/api/v1/notify';

        /** @var Response $response */
        $response = Http::timeout(3)->post($url, [
            'transactionId' => $tx->id,
            'amount_cents' => $tx->amount_cents,
        ]);

        if ($response->successful()) {
            $tx->update(['notification_status' => 'sent']);
            return;
        }

        throw new \RuntimeException('Notification request failed with status ' . $response->status());
    }

    public function failed(): void
    {
        Transaction::query()
            ->whereKey($this->transactionId)
            ->update(['notification_status' => 'failed']);
    }
}
