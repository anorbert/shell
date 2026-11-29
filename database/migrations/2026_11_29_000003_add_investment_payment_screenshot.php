<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_deposits', function (Blueprint $table): void {
            $table->string('transaction_hash', 100)->nullable()->change();
            $table->string('proof_path', 255)->nullable()->after('transaction_hash');
        });
    }

    public function down(): void
    {
        Schema::table('investment_deposits', function (Blueprint $table): void {
            $table->dropColumn('proof_path');
        });
    }
};
