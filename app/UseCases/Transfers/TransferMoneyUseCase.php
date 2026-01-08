<?php

namespace App\UseCases\Transfers;

use App\Jobs\Transfers\SendTransferNotificationJob;
use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\AuthorizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferMoneyUseCase
{
    public function __construct(
        private AuthorizationService $authorizationService,
    ) {}

    /**
     * @param int $amountCents Valor da transferência em centavos
     * @param string $payerId UUID do Customer que está enviando (não pode ser Retailer)
     * @param string $payeeId UUID do Customer ou Retailer que está recebendo
     */
    public function execute(int $amountCents, string $payerId, string $payeeId): Transaction
    {
        if ($amountCents < 1) {
            throw ValidationException::withMessages(['value' => 'Valor inválido.']);
        }
        
        $payer = $this->ensurePayerIsCustomer($payerId);

        $payeeCustomer = Customer::query()->find($payeeId);
        $payeeRetailer = $payeeCustomer ? null : Retailer::query()->find($payeeId);

        if (!$payeeCustomer && !$payeeRetailer) {
            throw ValidationException::withMessages(['payee' => 'Recebedor não encontrado.']);
        }

        if ($payer->id === ($payeeCustomer?->id ?? $payeeRetailer->id)) {
            throw ValidationException::withMessages(['payee' => 'Payer e payee devem ser diferentes.']);
        }

        if (!$this->authorizationService->authorize()) {
            throw ValidationException::withMessages(['authorization' => 'Transferência não autorizada.']);
        }

        return DB::transaction(function () use ($payer, $payeeCustomer, $payeeRetailer, $amountCents) {
            $payerWallet = Wallet::query()
                ->where('walletable_type', Customer::class)
                ->where('walletable_id', $payer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $payeeType = $payeeCustomer ? Customer::class : Retailer::class;
            $payeeId = $payeeCustomer?->id ?? $payeeRetailer->id;

            $payeeWallet = Wallet::query()
                ->where('walletable_type', $payeeType)
                ->where('walletable_id', $payeeId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payerWallet->balance_cents < $amountCents) {
                throw ValidationException::withMessages(['value' => 'Saldo insuficiente.']);
            }

            $payerWallet->update(['balance_cents' => $payerWallet->balance_cents - $amountCents]);
            $payeeWallet->update(['balance_cents' => $payeeWallet->balance_cents + $amountCents]);

            $tx = Transaction::query()->create([
                'payer_wallet_id' => $payerWallet->id,
                'payee_wallet_id' => $payeeWallet->id,
                'amount_cents' => $amountCents,
                'status' => 'completed',
                'authorized' => true,
                'notification_status' => 'pending',
            ]);

            SendTransferNotificationJob::dispatch($tx->id)->afterCommit();

            return $tx;
        }, 3);
    }

    /**
     * Garante que o payer é um Customer e não um Retailer.
     * 
     * @param string $payerId UUID do payer
     * @return Customer
     * @throws ValidationException Se o payer for um Retailer
     */
    private function ensurePayerIsCustomer(string $payerId): Customer
    {
        $payerRetailer = Retailer::query()->find($payerId);
        if ($payerRetailer) {
            throw ValidationException::withMessages([
                'payer' => 'Lojistas não podem enviar dinheiro. Apenas usuários comuns podem realizar transferências.'
            ]);
        }

        return Customer::query()->findOrFail($payerId);
    }
}
