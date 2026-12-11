<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trading_payout_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('duration_seconds')->unique();
            $table->unsignedInteger('profit_basis_points');
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_enabled', 'sort_order']);
        });

        $now = now();
        DB::table('trading_payout_rules')->insert([
            ['duration_seconds' => 60, 'profit_basis_points' => 2000, 'is_enabled' => true, 'sort_order' => 10, 'created_at' => $now, 'updated_at' => $now],
            ['duration_seconds' => 120, 'profit_basis_points' => 2500, 'is_enabled' => true, 'sort_order' => 20, 'created_at' => $now, 'updated_at' => $now],
            ['duration_seconds' => 300, 'profit_basis_points' => 3500, 'is_enabled' => true, 'sort_order' => 30, 'created_at' => $now, 'updated_at' => $now],
            // Preserve the previous 80% net-profit economics for existing longer choices.
            ['duration_seconds' => 900, 'profit_basis_points' => 8000, 'is_enabled' => true, 'sort_order' => 40, 'created_at' => $now, 'updated_at' => $now],
            ['duration_seconds' => 3600, 'profit_basis_points' => 8000, 'is_enabled' => true, 'sort_order' => 50, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('trading_payout_rules');
    }
};
