<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = ['balance_cents'];

    public function walletable()
    {
        return $this->morphTo();
    }
}
