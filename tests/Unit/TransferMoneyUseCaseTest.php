<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\PayeeNotFoundException;
use App\Exceptions\RetailerCannotSendException;
use App\Exceptions\UnauthorizedTransferException;
use App\Jobs\Transfers\SendTransferNotificationJob;
use App\Models\Customer;
use App\Models\Retailer;
use App\Models\Transaction;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\RetailerRepositoryInterface;
use App\Repositories\Contracts\TransactionRepositoryInterface;
use App\Repositories\Contracts\WalletRepositoryInterface;
use App\Services\AuthorizationService;
use App\Services\LoggingService;
use App\UseCases\Transfers\TransferMoneyUseCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class TransferMoneyUseCaseTest extends TestCase
{
    use DatabaseTransactions;

    /** @var \Mockery\MockInterface&AuthorizationService */
    private $authorizationService;
    private TransferMoneyUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorizationService = Mockery::mock(AuthorizationService::class);
        $this->useCase = new TransferMoneyUseCase(
            $this->authorizationService,
            app(CustomerRepositoryInterface::class),
            app(RetailerRepositoryInterface::class),
            app(WalletRepositoryInterface::class),
            app(TransactionRepositoryInterface::class),
            app(LoggingService::class)
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_execute_transfers_money_successfully(): void
    {
        Queue::fake();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $transaction = $this->useCase->execute(
            amountCents: 50_000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals('completed', $transaction->status);
        $this->assertEquals(50_000, $transaction->amount_cents);
        $this->assertTrue($transaction->authorized);

        $payer->wallet->refresh();
        $payee->wallet->refresh();

        $this->assertEquals(50_000, $payer->wallet->balance_cents);
        $this->assertEquals(50_000, $payee->wallet->balance_cents);

        Queue::assertPushed(SendTransferNotificationJob::class, function ($job) use ($transaction) {
            return $job->transactionId === $transaction->id;
        });
    }

    public function test_execute_transfers_from_customer_to_retailer(): void
    {
        Queue::fake();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Retailer::factory()->withWallet(0)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $transaction = $this->useCase->execute(
            amountCents: 75_000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );

        $this->assertInstanceOf(Transaction::class, $transaction);

        $payer->wallet->refresh();
        $payee->wallet->refresh();

        $this->assertEquals(25_000, $payer->wallet->balance_cents);
        $this->assertEquals(75_000, $payee->wallet->balance_cents);
    }

    public function test_execute_throws_exception_when_insufficient_balance(): void
    {
        $payer = Customer::factory()->withWallet(10_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $this->expectException(InsufficientBalanceException::class);
        $this->expectExceptionMessage('Saldo insuficiente');

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );

        $payer->wallet->refresh();
        $this->assertEquals(10_000, $payer->wallet->balance_cents);
    }

    public function test_execute_throws_exception_when_retailer_is_payer(): void
    {
        $retailer = Retailer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->expectException(RetailerCannotSendException::class);
        $this->expectExceptionMessage('Lojistas não podem enviar dinheiro');

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $retailer->id,
            payeeId: $payee->id,
        );
    }

    public function test_execute_throws_exception_when_authorization_fails(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(false);

        $this->expectException(UnauthorizedTransferException::class);
        $this->expectExceptionMessage('Transferência não autorizada');

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );

        $this->assertDatabaseMissing('transactions', [
            'payer_wallet_id' => $payer->wallet->id,
        ]);
    }

    public function test_execute_throws_exception_when_amount_is_zero(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Valor inválido');

        $this->useCase->execute(
            amountCents: 0,
            payerId: $payer->id,
            payeeId: $payee->id,
        );
    }

    public function test_execute_throws_exception_when_amount_is_negative(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Valor inválido');

        $this->useCase->execute(
            amountCents: -1000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );
    }

    public function test_execute_throws_exception_when_payer_not_found(): void
    {
        $payee = Customer::factory()->withWallet(0)->create();
        $nonExistentPayerId = '00000000-0000-0000-0000-000000000000';

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $nonExistentPayerId,
            payeeId: $payee->id,
        );
    }

    public function test_execute_throws_exception_when_payee_not_found(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();
        $nonExistentPayeeId = '00000000-0000-0000-0000-000000000000';

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $this->expectException(PayeeNotFoundException::class);
        $this->expectExceptionMessage('Recebedor não encontrado');

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $payer->id,
            payeeId: $nonExistentPayeeId,
        );
    }

    public function test_execute_throws_exception_when_payer_and_payee_are_same(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Payer e payee devem ser diferentes');

        $this->useCase->execute(
            amountCents: 50_000,
            payerId: $payer->id,
            payeeId: $payer->id,
        );
    }

    public function test_execute_is_atomic_on_failure(): void
    {
        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $initialPayerBalance = $payer->wallet->balance_cents;
        $initialPayeeBalance = $payee->wallet->balance_cents;

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(false);

        try {
            $this->useCase->execute(
                amountCents: 50_000,
                payerId: $payer->id,
                payeeId: $payee->id,
            );
        } catch (UnauthorizedTransferException $e) {
            $this->assertStringContainsString('Transferência não autorizada', $e->getMessage());
        }

        $payer->wallet->refresh();
        $payee->wallet->refresh();
        $this->assertEquals($initialPayerBalance, $payer->wallet->balance_cents);
        $this->assertEquals($initialPayeeBalance, $payee->wallet->balance_cents);

        $this->assertDatabaseMissing('transactions', [
            'payer_wallet_id' => $payer->wallet->id,
        ]);
    }

    public function test_execute_creates_transaction_with_correct_data(): void
    {
        Queue::fake();

        $payer = Customer::factory()->withWallet(100_000)->create();
        $payee = Customer::factory()->withWallet(0)->create();

        $this->authorizationService
            ->shouldReceive('authorize')
            ->once()
            ->andReturn(true);

        $transaction = $this->useCase->execute(
            amountCents: 30_000,
            payerId: $payer->id,
            payeeId: $payee->id,
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'payer_wallet_id' => $payer->wallet->id,
            'payee_wallet_id' => $payee->wallet->id,
            'amount_cents' => 30_000,
            'status' => 'completed',
            'authorized' => true,
            'notification_status' => 'pending',
        ]);
    }
}
