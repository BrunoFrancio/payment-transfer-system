<?php

namespace App\Repositories\Contracts;

use App\Models\Customer;

interface CustomerRepositoryInterface
{
    public function find(string $id): ?Customer;
    
    public function findOrFail(string $id): Customer;
}
