<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'payer_wallet_id',
        'payee_wallet_id',
        'amount_cents',
        'status',
        'authorized',
        'notification_status',
    ];

    protected $casts = [
        'authorized' => 'boolean',
    ];

    public function payerWallet()
    {
        return $this->belongsTo(Wallet::class, 'payer_wallet_id');
    }

    public function payeeWallet()
    {
        return $this->belongsTo(Wallet::class, 'payee_wallet_id');
    }
}
