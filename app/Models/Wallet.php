<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Wallet extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['balance_cents'];

    public function walletable()
    {
        return $this->morphTo();
    }
}
