<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_deposits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('investment_application_id')->unique()->constrained('investment_applications')->cascadeOnDelete();
            $table->unsignedBigInteger('crypto_payment_method_id')->nullable()->index();
            $table->string('asset', 12);
            $table->string('network', 80);
            $table->string('wallet_address', 255);
            $table->string('memo_label', 80)->nullable();
            $table->string('memo_value', 255)->nullable();
            $table->decimal('asset_amount', 30, 8);
            $table->string('transaction_hash', 100);
            $table->string('status', 20)->default('pending')->index();
            $table->decimal('verified_amount_usd', 18, 2)->nullable();
            $table->text('client_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['network', 'transaction_hash'], 'investment_deposits_network_hash_unique');
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_deposits');
    }
};
