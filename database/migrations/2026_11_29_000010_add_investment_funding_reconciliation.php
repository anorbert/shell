<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_deposits', function (Blueprint $table): void {
            $table->decimal('verified_asset_amount', 30, 8)->nullable()->after('asset_amount');
        });

        Schema::create('investment_treasury_reconciliations', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 32);
            $table->foreignId('deposit_id')->nullable()->unique()->constrained('investment_deposits')->restrictOnDelete();
            $table->string('reference', 120)->unique();
            $table->decimal('amount_usd', 20, 8);
            $table->string('currency', 8)->default('USD');
            $table->string('status', 16)->default('active')->index();
            $table->text('admin_note');
            $table->foreignId('verified_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('verified_at');
            $table->timestamps();
            $table->index(['source_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_treasury_reconciliations');
        Schema::table('investment_deposits', function (Blueprint $table): void {
            $table->dropColumn('verified_asset_amount');
        });
    }
};
