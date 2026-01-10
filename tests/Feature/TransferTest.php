<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Retailer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Configura fake para autorização bem-sucedida
     */
    protected function fakeAuthorizationSuccess(): void
    {
        Http::fake([
            'https://util.devi.tools/api/v2/authorize' => Http::response([
                'data' => ['authorization' => true]
            ], 200),
            'https://util.devi.tools/api/v1/notify' => Http::response([
                'message' => 'Success'
            ], 200),
        ]);
    }

    /**
     * Configura fake para falha de autorização
     */
    protected function fakeAuthorizationFailure(): void
    {
        Http::fake([
            'https://util.devi.tools/api/v2/authorize' => Http::response([
                'data' => ['authorization' => false]
            ], 200),
        ]);
    }

    public function test_can_transfer_money_from_customer_to_customer(): void
    {
        Queue::fake();
        $this->fakeAuthorizationSuccess();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => 50.00,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'transactionId',
                'status',
                'amount_cents',
                'notification_status',
            ])
            ->assertJson([
                'status' => 'completed',
                'amount_cents' => 5000,
                'notification_status' => 'pending',
            ]);

        // Verificar saldos atualizados (100_000 - 5_000 = 95_000)
        $payer->wallet->refresh();
        $payee->wallet->refresh();
        
        $this->assertEquals(95_000, $payer->wallet->balance_cents);
        $this->assertEquals(5_000, $payee->wallet->balance_cents);

        // Verificar transação criada
        $this->assertDatabaseHas('transactions', [
            'payer_wallet_id' => $payer->wallet->id,
            'payee_wallet_id' => $payee->wallet->id,
            'amount_cents' => 5000,
            'status' => 'completed',
            'authorized' => true,
        ]);
    }

    public function test_can_transfer_money_from_customer_to_retailer(): void
    {
        Queue::fake();
        $this->fakeAuthorizationSuccess();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Retailer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => 75.50,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'completed',
                'amount_cents' => 7550,
            ]);

        // Verificar saldos (100_000 - 7_550 = 92_450)
        $payer->wallet->refresh();
        $payee->wallet->refresh();

        $this->assertEquals(92_450, $payer->wallet->balance_cents);
        $this->assertEquals(7_550, $payee->wallet->balance_cents);
    }

    public function test_cannot_transfer_when_insufficient_balance(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $payer = Customer::factory()->withWallet(10_000)->create(); // R$ 100,00
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => 150.00,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'error' => 'Saldo insuficiente',
            ])
            ->assertJsonStructure([
                'error',
                'message'
            ]);

        $payer->wallet->refresh();
        $this->assertEquals(10_000, $payer->wallet->balance_cents);
    }

    public function test_cannot_transfer_when_retailer_is_payer(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $retailer = Retailer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => 50.00,
            'payer' => $retailer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'error' => 'Lojista não pode enviar dinheiro',
                'message' => 'Lojistas não podem enviar dinheiro. Apenas usuários comuns podem realizar transferências.'
            ]);
    }

    public function test_cannot_transfer_when_authorization_fails(): void
    {
        $this->fakeAuthorizationFailure();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => 50.00,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'error' => 'Transferência não autorizada',
                'message' => 'Transferência não autorizada pelo serviço externo.'
            ]);

        // Verificar que os saldos não mudaram
        $payer->wallet->refresh();
        $payee->wallet->refresh();
        $this->assertEquals(100_000, $payer->wallet->balance_cents);
        $this->assertEquals(0, $payee->wallet->balance_cents);
    }

    public function test_cannot_transfer_when_payer_and_payee_are_same(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $payer = Customer::factory()->withWallet(100_000)->create();

        $response = $this->postJson('/transfer', [
            'value' => 50.00,
            'payer' => $payer->id,
            'payee' => $payer->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payee']);
    }

    public function test_cannot_transfer_with_invalid_value(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => '0',
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['value']);
    }

    public function test_cannot_transfer_with_negative_value(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => '-10.00',
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['value']);
    }

    public function test_cannot_transfer_with_invalid_payer_uuid(): void
    {
        $payee = Customer::factory()->withWallet(0)->create();

        $response = $this->postJson('/transfer', [
            'value' => '50.00',
            'payer' => 'invalid-uuid',
            'payee' => $payee->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payer']);
    }

    public function test_cannot_transfer_when_payer_not_found(): void
    {
        $payee = Customer::factory()->withWallet(0)->create();
        $nonExistentPayerId = '00000000-0000-0000-0000-000000000000';

        $response = $this->postJson('/transfer', [
            'value' => '50.00',
            'payer' => $nonExistentPayerId,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(404);
    }

    public function test_cannot_transfer_when_payee_not_found(): void
    {
        $this->fakeAuthorizationSuccess();
        
        $payer = Customer::factory()->withWallet(100_000)->create();
        $nonExistentPayeeId = '00000000-0000-0000-0000-000000000000';

        $response = $this->postJson('/transfer', [
            'value' => '50.00',
            'payer' => $payer->id,
            'payee' => $nonExistentPayeeId,
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'error' => 'Recebedor não encontrado',
            ])
            ->assertJsonStructure([
                'error',
                'message'
            ]);
    }

    public function test_transfer_is_atomic_when_authorization_fails(): void
    {
        $this->fakeAuthorizationFailure();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $initialPayerBalance = $payer->wallet->balance_cents;
        $initialPayeeBalance = $payee->wallet->balance_cents;

        $response = $this->postJson('/transfer', [
            'value' => 50.00,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'error' => 'Transferência não autorizada',
            ]);

        // Verificar que nenhuma transação foi criada
        $this->assertDatabaseMissing('transactions', [
            'payer_wallet_id' => $payer->wallet->id,
            'payee_wallet_id' => $payee->wallet->id,
        ]);

        // Verificar que os saldos não mudaram
        $payer->wallet->refresh();
        $payee->wallet->refresh();
        $this->assertEquals($initialPayerBalance, $payer->wallet->balance_cents);
        $this->assertEquals($initialPayeeBalance, $payee->wallet->balance_cents);
    }

    public function test_transfer_handles_decimal_values_correctly(): void
    {
        Queue::fake();
        $this->fakeAuthorizationSuccess();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        // Testar com ponto (formato internacional) - valor numérico
        $response = $this->postJson('/transfer', [
            'value' => 99.99,
            'payer' => $payer->id,
            'payee' => $payee->id,
        ]);

        $response->assertStatus(201)
            ->assertJson(['amount_cents' => 9999]);

        // Testar com string contendo ponto (formato internacional como string)
        $payer2 = Customer::factory()->withWallet(100_000)->create();
        $payee2 = Customer::factory()->withWallet(0)->create();

        $response2 = $this->postJson('/transfer', [
            'value' => '50.25',
            'payer' => $payer2->id,
            'payee' => $payee2->id,
        ]);

        $response2->assertStatus(201)
            ->assertJson(['amount_cents' => 5025]);
    }
}
