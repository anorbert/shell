<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropUnique('investment_payouts_ledger_transaction_id_unique');
            $table->index('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('investment_payouts', function (Blueprint $table): void {
            $table->dropIndex('investment_payouts_ledger_transaction_id_index');
            $table->unique('ledger_transaction_id', 'investment_payouts_ledger_transaction_id_unique');
        });
    }
};
