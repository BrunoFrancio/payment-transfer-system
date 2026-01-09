<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Repositories\Contracts\TransactionRepositoryInterface;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function create(array $data): Transaction
    {
        return Transaction::query()->create($data);
    }
    
    public function find(string $id): ?Transaction
    {
        return Transaction::query()->find($id);
    }
    
    public function findOrFail(string $id): Transaction
    {
        return Transaction::query()->findOrFail($id);
    }
    
    public function update(string $id, array $data): bool
    {
        return Transaction::query()
            ->whereKey($id)
            ->update($data) > 0;
    }
}
