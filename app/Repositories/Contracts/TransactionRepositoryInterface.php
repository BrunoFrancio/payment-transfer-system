<?php

namespace App\Repositories\Contracts;

use App\Models\Transaction;

interface TransactionRepositoryInterface
{
    public function create(array $data): Transaction;
    
    public function find(string $id): ?Transaction;
    
    public function findOrFail(string $id): Transaction;
    
    public function update(string $id, array $data): bool;
}
