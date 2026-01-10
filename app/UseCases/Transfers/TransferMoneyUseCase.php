<?php

namespace App\UseCases\Transfers;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\PayeeNotFoundException;
use App\Exceptions\RetailerCannotSendException;
use App\Exceptions\UnauthorizedTransferException;
use App\Jobs\Transfers\SendTransferNotificationJob;
use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Transaction;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\RetailerRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\AuthorizationService;
use App\Services\LoggingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferMoneyUseCase
{
    public function __construct(
        private AuthorizationService $authorizationService,
        private CustomerRepositoryInterface $customerRepository,
        private RetailerRepositoryInterface $retailerRepository,
        private WalletRepositoryInterface $walletRepository,
        private TransactionRepositoryInterface $transactionRepository,
        private LoggingService $loggingService,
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

        $payee = $this->findPayee($payeeId);

        if ($payer->id === $payee['id']) {
            throw ValidationException::withMessages(['payee' => 'Payer e payee devem ser diferentes.']);
        }

        if (!$this->authorizationService->authorize()) {
            $this->loggingService->logAuthorizationFailed($payerId, $payeeId, $amountCents);
            throw new UnauthorizedTransferException();
        }

        return DB::transaction(function () use ($payer, $payee, $amountCents, $payerId, $payeeId) {
            // Lock já é aplicado dentro dos métodos findForPayerOrFail e findForPayeeOrFail
            $payerWallet = $this->walletRepository->findForPayerOrFail((string) $payer->id);

            $payeeWallet = $this->walletRepository->findForPayeeOrFail($payee['id'], $payee['type']);

            if ($payerWallet->balance_cents < $amountCents) {
                $this->loggingService->logInsufficientBalance(
                    $payerId,
                    $payerWallet->balance_cents,
                    $amountCents
                );
                throw new InsufficientBalanceException($payerWallet->balance_cents, $amountCents);
            }

            $newPayerBalance = $payerWallet->balance_cents - $amountCents;
            $newPayeeBalance = $payeeWallet->balance_cents + $amountCents;

            $this->walletRepository->updateBalance($payerWallet, $newPayerBalance);
            $this->walletRepository->updateBalance($payeeWallet, $newPayeeBalance);

            $tx = $this->transactionRepository->create([
                'payer_wallet_id' => $payerWallet->id,
                'payee_wallet_id' => $payeeWallet->id,
                'amount_cents' => $amountCents,
                'status' => 'completed',
                'authorized' => true,
                'notification_status' => 'pending',
            ]);

            $this->loggingService->logTransactionCreated((string) $tx->id, $amountCents, $payerId, $payeeId);

            SendTransferNotificationJob::dispatch((string) $tx->id)->afterCommit();

            return $tx;
        }, 3);
    }

    /**
     * Encontra o payee (Customer ou Retailer) pelo ID.
     * 
     * @param string $payeeId UUID do payee
     * @return array{entity: Customer|Retailer, type: class-string, id: string}
     * @throws PayeeNotFoundException Se o payee não for encontrado
     */
    private function findPayee(string $payeeId): array
    {
        $payeeCustomer = $this->customerRepository->find($payeeId);
        
        if ($payeeCustomer) {
            return [
                'entity' => $payeeCustomer,
                'type' => Customer::class,
                'id' => (string) $payeeCustomer->id,
            ];
        }

        $payeeRetailer = $this->retailerRepository->find($payeeId);
        
        if ($payeeRetailer) {
            return [
                'entity' => $payeeRetailer,
                'type' => Retailer::class,
                'id' => (string) $payeeRetailer->id,
            ];
        }

        throw new PayeeNotFoundException($payeeId);
    }

    /**
     * Garante que o payer é um Customer e não um Retailer.
     * 
     * @param string $payerId UUID do payer
     * @return Customer
     * @throws RetailerCannotSendException Se o payer for um Retailer
     */
    private function ensurePayerIsCustomer(string $payerId): Customer
    {
        $payerRetailer = $this->retailerRepository->find($payerId);
        if ($payerRetailer) {
            $this->loggingService->logRetailerTransferAttempt($payerId);
            throw new RetailerCannotSendException();
        }

        return $this->customerRepository->findOrFail($payerId);
    }
}
