<?php

namespace App\Repositories;

use App\Models\Customer;
use App\Repositories\Contracts\CustomerRepositoryInterface;

class CustomerRepository implements CustomerRepositoryInterface
{
    public function find(string $id): ?Customer
    {
        return Customer::query()->find($id);
    }
    
    public function findOrFail(string $id): Customer
    {
        return Customer::query()->findOrFail($id);
    }
}
