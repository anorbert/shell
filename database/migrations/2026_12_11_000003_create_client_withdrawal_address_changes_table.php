<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_withdrawal_address_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('method_id')->constrained('crypto_payment_methods')->cascadeOnDelete();
            $table->string('old_wallet_address', 255)->nullable();
            $table->string('new_wallet_address', 255);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'method_id', 'created_at'], 'client_withdrawal_addr_changes_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_withdrawal_address_changes');
    }
};
