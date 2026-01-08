<?php

namespace Database\Factories;

use App\Models\Retailer;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

class RetailerFactory extends Factory
{
    protected $model = Retailer::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->company(),
            'document_type' => 'cnpj',
            'document_number' => $this->faker->unique()->numerify('##############'), // 14
            'email' => $this->faker->unique()->companyEmail(),
        ];
    }

    public function withWallet(int $balanceCents = 0): static
    {
        return $this->afterCreating(function (Retailer $retailer) use ($balanceCents) {
            Wallet::factory()
                ->forWalletable($retailer)
                ->create(['balance_cents' => $balanceCents]);
        });
    }
}
