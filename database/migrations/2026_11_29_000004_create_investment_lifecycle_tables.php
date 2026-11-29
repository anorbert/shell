<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_packages', function (Blueprint $table): void {
            $table->unsignedSmallInteger('profit_period_days')->nullable()->after('duration_days');
        });
        DB::table('investment_packages')->update(['profit_period_days' => DB::raw('duration_days')]);

        Schema::create('investments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('investment_applications')->restrictOnDelete();
            $table->foreignId('deposit_id')->unique()->constrained('investment_deposits')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('principal_amount', 20, 8);
            $table->string('currency', 8)->default('USD');
            $table->unsignedSmallInteger('principal_lock_days');
            $table->unsignedSmallInteger('profit_period_days');
            $table->decimal('period_roi_percent', 9, 4);
            $table->string('calculation_method', 16)->default('simple');
            $table->dateTime('activated_at');
            $table->dateTime('matures_at');
            $table->decimal('total_profit_due', 20, 8);
            $table->decimal('total_profit_paid', 20, 8)->default(0);
            $table->decimal('principal_returned', 20, 8)->default(0);
            $table->string('status', 24)->default('active')->index();
            $table->json('terms_snapshot');
            $table->timestamps();
            $table->index(['user_id', 'status', 'matures_at']);
            $table->index(['status', 'matures_at']);
        });

        Schema::create('investment_payouts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_id')->constrained('investments')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence_number');
            $table->string('payout_type', 16);
            $table->boolean('is_final')->default(false);
            $table->dateTime('due_at');
            $table->decimal('amount_due', 20, 8);
            $table->decimal('amount_paid', 20, 8)->default(0);
            $table->string('status', 16)->default('scheduled')->index();
            $table->string('idempotency_key', 120)->unique();
            $table->unsignedBigInteger('ledger_transaction_id')->nullable()->unique();
            $table->dateTime('paid_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();
            $table->unique(['investment_id', 'sequence_number', 'payout_type'], 'investment_payout_sequence_unique');
            $table->foreign('ledger_transaction_id')->references('id')->on('ledger_transactions')->restrictOnDelete();
            $table->index(['status', 'due_at']);
        });

        Schema::create('investment_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_id')->nullable()->constrained('investments')->restrictOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('investment_applications')->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 60);
            $table->string('correlation_id', 80)->nullable()->index();
            $table->json('details')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->index(['investment_id', 'created_at']);
        });

        Schema::create('investment_funding_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payout_id')->unique()->constrained('investment_payouts')->restrictOnDelete();
            $table->string('reconciliation_reference', 120);
            $table->decimal('reserved_amount', 20, 8);
            $table->string('status', 16)->default('reserved');
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at');
            $table->dateTime('consumed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_funding_reservations');
        Schema::dropIfExists('investment_audit_logs');
        Schema::dropIfExists('investment_payouts');
        Schema::dropIfExists('investments');
        Schema::table('investment_packages', function (Blueprint $table): void {
            $table->dropColumn('profit_period_days');
        });
    }
};
