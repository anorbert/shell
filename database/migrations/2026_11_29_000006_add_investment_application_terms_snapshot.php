<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->json('terms_snapshot')->nullable()->after('amount_usd');
        });
    }

    public function down(): void
    {
        Schema::table('investment_applications', function (Blueprint $table): void {
            $table->dropColumn('terms_snapshot');
        });
    }
};
