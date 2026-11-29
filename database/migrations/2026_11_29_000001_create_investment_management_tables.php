<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 60)->unique();
            $table->decimal('min_amount_usd', 18, 2);
            $table->decimal('max_amount_usd', 18, 2);
            $table->decimal('roi_min_percent', 7, 4);
            $table->decimal('roi_max_percent', 7, 4);
            $table->unsignedSmallInteger('duration_days');
            $table->boolean('is_active')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('investment_applications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('investment_package_id')->constrained('investment_packages')->restrictOnDelete();
            $table->decimal('amount_usd', 18, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->text('client_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        $packages = [
            ['Starter', 'starter', 1000, 5000, 2.5, 3.0, 1, 10],
            ['Silver', 'silver', 5000, 50000, 5.5, 6.5, 7, 20],
            ['Gold', 'gold', 50000, 250000, 7.0, 8.4, 15, 30],
            ['Diamond', 'diamond', 250000, 1000000, 10.1, 10.6, 30, 40],
            ['Platinum', 'platinum', 1000000, 3000000, 11.0, 12.5, 35, 50],
            ['VIP Elite', 'vip-elite', 3000000, 5000000, 13.0, 14.0, 45, 60],
        ];

        foreach ($packages as [$name, $slug, $min, $max, $roiMin, $roiMax, $days, $order]) {
            DB::table('investment_packages')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $name, 'min_amount_usd' => $min, 'max_amount_usd' => $max,
                    'roi_min_percent' => $roiMin, 'roi_max_percent' => $roiMax,
                    'duration_days' => $days, 'is_active' => false, 'sort_order' => $order,
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_applications');
        Schema::dropIfExists('investment_packages');
    }
};
