<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Keep these as separate ALTER TABLE operations. MySQL can otherwise
        // evaluate the index removal while the FK still depends on that index.
        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropForeign('investment_payouts_ledger_transaction_id_foreign');
        });

        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropUnique('investment_payouts_ledger_transaction_id_unique');
            $table->index('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_index');
        });

        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->foreign('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_foreign')
                ->references('id')
                ->on('ledger_transactions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropForeign('investment_payouts_ledger_transaction_id_foreign');
        });

        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropIndex('investment_payouts_ledger_transaction_id_index');
            $table->unique('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_unique');
        });

        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->foreign('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_foreign')
                ->references('id')
                ->on('ledger_transactions')
                ->restrictOnDelete();
        });
    }
};
