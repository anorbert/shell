<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('visitor_profiles', function (Blueprint $table) {
            $table->dropColumn('consented_at');
        });

        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->dropIndex(['ip_hash']);
            $table->dropColumn(['ip_hash', 'location_lookup_queued_at']);
        });
    }

    public function down(): void
    {
        Schema::table('visitor_profiles', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable();
        });

        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->char('ip_hash', 64)->nullable();
            $table->index('ip_hash');
            $table->timestamp('location_lookup_queued_at')->nullable();
        });
    }
};
