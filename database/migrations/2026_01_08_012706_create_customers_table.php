<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name');
            $table->enum('document_type', ['cpf', 'cnpj']);
            $table->string('document_number', 20);
            $table->string('email')->unique();

            $table->unique(['document_type', 'document_number']);
            $table->index(['document_type', 'document_number']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
