<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['cpf', 'cnpj']);

        $doc = $type === 'cpf'
            ? $this->faker->unique()->numerify('###########')
            : $this->faker->unique()->numerify('##############');

        return [
            'name' => $this->faker->name(),
            'document_type' => $type,
            'document_number' => $doc,
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password'),
        ];
    }

    public function withWallet(int $balanceCents = 0): static
    {
        return $this->afterCreating(function (\Illuminate\Database\Eloquent\Model $customer) use ($balanceCents) {
            /** @var Customer $customer */
            Wallet::factory()
                ->forWalletable($customer)
                ->create(['balance_cents' => $balanceCents]);
        });
    }
}
