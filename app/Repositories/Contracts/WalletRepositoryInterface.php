<?php

namespace App\Repositories\Contracts;

use App\Models\Wallet;

interface WalletRepositoryInterface
{
    public function findForPayer(string $customerId): ?Wallet;
    
    public function findForPayerOrFail(string $customerId): Wallet;
    
    public function findForPayee(string $payeeId, string $payeeType): ?Wallet;
    
    public function findForPayeeOrFail(string $payeeId, string $payeeType): Wallet;
    
    public function updateBalance(Wallet $wallet, int $newBalanceCents): bool;
    
    public function lockForUpdate(Wallet $wallet): Wallet;
}
