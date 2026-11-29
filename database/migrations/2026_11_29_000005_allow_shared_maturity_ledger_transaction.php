<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_payouts', function (Blueprint $table): void {
            // MySQL requires the supporting index to remain while a foreign key uses it.
            // Temporarily drop and then recreate the FK against a non-unique index.
            $table->dropForeign('investment_payouts_ledger_transaction_id_foreign');
            $table->dropUnique('investment_payouts_ledger_transaction_id_unique');
            $table->index('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_index');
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
            $table->dropIndex('investment_payouts_ledger_transaction_id_index');
            $table->unique('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_unique');
            $table->foreign('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_foreign')
                ->references('id')
                ->on('ledger_transactions')
                ->restrictOnDelete();
        });
    }
};
