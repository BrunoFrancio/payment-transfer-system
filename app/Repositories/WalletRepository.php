<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Wallet;
use App\Repositories\Contracts\WalletRepositoryInterface;

class WalletRepository implements WalletRepositoryInterface
{
    public function findForPayer(string $customerId): ?Wallet
    {
        return Wallet::query()
            ->where('walletable_type', Customer::class)
            ->where('walletable_id', $customerId)
            ->first();
    }
    
    public function findForPayerOrFail(string $customerId): Wallet
    {
        return Wallet::query()
            ->where('walletable_type', Customer::class)
            ->where('walletable_id', $customerId)
            ->lockForUpdate()
            ->firstOrFail();
    }
    
    public function findForPayee(string $payeeId, string $payeeType): ?Wallet
    {
        return Wallet::query()
            ->where('walletable_type', $payeeType)
            ->where('walletable_id', $payeeId)
            ->first();
    }
    
    public function findForPayeeOrFail(string $payeeId, string $payeeType): Wallet
    {
        return Wallet::query()
            ->where('walletable_type', $payeeType)
            ->where('walletable_id', $payeeId)
            ->lockForUpdate()
            ->firstOrFail();
    }
    
    public function updateBalance(Wallet $wallet, int $newBalanceCents): bool
    {
        return $wallet->update(['balance_cents' => $newBalanceCents]);
    }
    
    public function lockForUpdate(Wallet $wallet): Wallet
    {
        // O lock já é aplicado nos métodos findForPayerOrFail e findForPayeeOrFail
        // Este método mantém compatibilidade mas apenas retorna a wallet atualizada
        return Wallet::query()
            ->where('id', $wallet->id)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
