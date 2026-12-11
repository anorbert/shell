<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_withdrawal_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('method_id')->constrained('crypto_payment_methods')->cascadeOnDelete();
            $table->string('wallet_address', 255);
            $table->string('wallet_memo', 255)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'method_id'], 'client_withdrawal_address_user_method_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_withdrawal_addresses');
    }
};
