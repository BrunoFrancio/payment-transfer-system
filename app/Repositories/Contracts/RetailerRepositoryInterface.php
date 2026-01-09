<?php

namespace App\Repositories\Contracts;

use App\Models\Retailer;

interface RetailerRepositoryInterface
{
    public function find(string $id): ?Retailer;
    
    public function findOrFail(string $id): Retailer;
}
