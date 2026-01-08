<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'name',
        'document_type',
        'document_number',
        'email'
    ];

    public function wallet()
    {
        return $this->morphOne(Wallet::class, 'walletable');
    }
}
