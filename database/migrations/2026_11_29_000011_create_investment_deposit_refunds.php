<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_deposit_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deposit_id')->unique()->constrained('investment_deposits')->restrictOnDelete();
            $table->string('asset', 12);
            $table->string('network', 80);
            $table->decimal('refund_asset_amount', 30, 8);
            $table->decimal('refund_amount_usd', 20, 8);
            $table->string('transaction_hash', 100);
            $table->string('reference', 120)->nullable();
            $table->text('admin_note');
            $table->foreignId('refunded_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('refunded_at');
            $table->timestamps();
            $table->unique(['network', 'transaction_hash'], 'investment_refunds_network_tx_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_deposit_refunds');
    }
};
