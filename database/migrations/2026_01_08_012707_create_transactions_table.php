<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('payer_wallet_id');
            $table->uuid('payee_wallet_id');

            $table->unsignedBigInteger('amount_cents');
            $table->string('status', 20)->default('completed'); // completed|failed etc

            $table->boolean('authorized')->default(false);
            $table->string('notification_status', 20)->default('pending'); // pending|sent|failed

            $table->timestamps();

            $table->foreign('payer_wallet_id')->references('id')->on('wallets');
            $table->foreign('payee_wallet_id')->references('id')->on('wallets');

            $table->index(['payer_wallet_id', 'created_at']);
            $table->index(['payee_wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
