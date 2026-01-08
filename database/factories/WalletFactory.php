<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        $owner = Customer::factory()->create();

        return [
            'walletable_type' => $owner::class,
            'walletable_id' => $owner->getKey(),
            'balance_cents' => $this->faker->numberBetween(0, 500_000),
        ];
    }

    public function forWalletable(Model $walletable): static
    {
        return $this->state(fn () => [
            'walletable_type' => $walletable::class,
            'walletable_id' => $walletable->getKey(),
        ]);
    }
}
