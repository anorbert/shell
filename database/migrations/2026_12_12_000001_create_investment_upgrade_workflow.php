<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_treasury_reconciliations', function (Blueprint $table): void {
            $table->foreignId('investment_id')->nullable()->after('deposit_id')->constrained('investments')->restrictOnDelete();
        });
        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->unsignedBigInteger('investment_upgrade_id')->nullable()->unique()->after('user_id');
            $table->index(['investment_upgrade_id', 'status'], 'investment_applications_upgrade_status_idx');
        });

        Schema::create('investment_upgrades', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_id')->constrained('investments')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_package_id')->constrained('investment_packages')->restrictOnDelete();
            $table->foreignId('to_package_id')->constrained('investment_packages')->restrictOnDelete();
            $table->foreignId('application_id')->nullable()->unique()->constrained('investment_applications')->restrictOnDelete();
            $table->decimal('previous_principal', 20, 8);
            $table->decimal('target_principal', 20, 8);
            $table->decimal('upgrade_amount', 20, 8);
            $table->decimal('wallet_amount', 20, 8)->default(0);
            $table->decimal('external_amount', 20, 8)->default(0);
            $table->decimal('new_period_roi_percent', 9, 4);
            $table->unsignedSmallInteger('new_lock_days');
            $table->unsignedSmallInteger('new_profit_period_days');
            $table->json('terms_snapshot');
            $table->string('status', 24)->default('pending_funding')->index();
            $table->string('idempotency_key', 120)->unique();
            $table->unsignedBigInteger('wallet_reservation_transaction_id')->nullable()->unique();
            $table->unsignedBigInteger('wallet_release_transaction_id')->nullable()->unique();
            $table->unsignedBigInteger('activation_transaction_id')->nullable()->unique();
            $table->foreign('wallet_reservation_transaction_id')->references('id')->on('ledger_transactions')->restrictOnDelete();
            $table->foreign('wallet_release_transaction_id')->references('id')->on('ledger_transactions')->restrictOnDelete();
            $table->foreign('activation_transaction_id')->references('id')->on('ledger_transactions')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
            $table->index(['investment_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->foreign('investment_upgrade_id')->references('id')->on('investment_upgrades')->nullOnDelete();
        });

        Schema::create('investment_upgrade_funding_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('upgrade_id')->constrained('investment_upgrades')->cascadeOnDelete();
            $table->string('source_type', 32);
            $table->string('source_reference', 120);
            $table->decimal('amount_usd', 20, 8);
            $table->string('status', 16)->default('reserved');
            $table->timestamps();
            $table->unique(['upgrade_id', 'source_type', 'source_reference'], 'investment_upgrade_funding_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_upgrade_funding_allocations');
        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->dropForeign(['investment_upgrade_id']);
        });
        Schema::dropIfExists('investment_upgrades');
        Schema::table('investment_treasury_reconciliations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('investment_id');
        });
        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->dropIndex('investment_applications_upgrade_status_idx');
            $table->dropUnique(['investment_upgrade_id']);
            $table->dropColumn('investment_upgrade_id');
        });
    }
};
