<?php

namespace App\Repositories;

use App\Models\Retailer;
use App\Repositories\Contracts\RetailerRepositoryInterface;

class RetailerRepository implements RetailerRepositoryInterface
{
    public function find(string $id): ?Retailer
    {
        return Retailer::query()->find($id);
    }
    
    public function findOrFail(string $id): Retailer
    {
        return Retailer::query()->findOrFail($id);
    }
}
