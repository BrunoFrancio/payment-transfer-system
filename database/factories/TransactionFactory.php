<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    protected $model = Transaction::class;

    public function definition(): array
    {
        return [
            'payer_wallet_id' => function () {
                $payer = Customer::factory()->create();
                return Wallet::factory()
                    ->forWalletable($payer)
                    ->create(['balance_cents' => 200_000])
                    ->id;
            },
            'payee_wallet_id' => function () {
                $payee = Retailer::factory()->create();
                return Wallet::factory()
                    ->forWalletable($payee)
                    ->create(['balance_cents' => 0])
                    ->id;
            },
            'amount_cents' => $this->faker->numberBetween(1_00, 50_000),
            'status' => 'completed',
            'authorized' => true,
            'notification_status' => 'pending',
        ];
    }
}
