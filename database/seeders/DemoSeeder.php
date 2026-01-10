<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $payer = Customer::query()->updateOrCreate(
            ['email' => 'payer@demo.test'],
            [
                'name' => 'Payer Demo',
                'document_type' => 'cpf',
                'document_number' => '11111111111',
                'password' => Hash::make('password'),
            ]
        );

        $payeeRetailer = Retailer::query()->updateOrCreate(
            ['email' => 'retailer@demo.test'],
            [
                'name' => 'Retailer Demo',
                'document_type' => 'cnpj',
                'document_number' => '22222222222222',
                'password' => Hash::make('password'),
            ]
        );

        $payeeCustomer = Customer::query()->updateOrCreate(
            ['email' => 'payee@demo.test'],
            [
                'name' => 'Payee Customer Demo',
                'document_type' => 'cpf',
                'document_number' => '33333333333',
                'password' => Hash::make('password'),
            ]
        );

        Wallet::query()->updateOrCreate(
            ['walletable_type' => Customer::class, 'walletable_id' => $payer->id],
            ['balance_cents' => 100_000]
        );

        Wallet::query()->updateOrCreate(
            ['walletable_type' => Retailer::class, 'walletable_id' => $payeeRetailer->id],
            ['balance_cents' => 0]
        );

        Wallet::query()->updateOrCreate(
            ['walletable_type' => Customer::class, 'walletable_id' => $payeeCustomer->id],
            ['balance_cents' => 0]
        );

        $this->command?->info('--- Demo users seeded ---');
        $this->command?->info("payer (customer) id: {$payer->id}");
        $this->command?->info("payee (retailer) id: {$payeeRetailer->id}");
        $this->command?->info("payee (customer) id: {$payeeCustomer->id}");
    }
}
