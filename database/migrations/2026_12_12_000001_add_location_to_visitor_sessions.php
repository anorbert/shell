<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->char('country_code', 2)->nullable()->after('operating_system');
            $table->string('region', 120)->nullable()->after('country_code');
            $table->string('city', 120)->nullable()->after('region');
            $table->index(['country_code', 'city']);
        });
    }

    public function down(): void
    {
        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->dropIndex(['country_code', 'city']);
            $table->dropColumn(['country_code', 'region', 'city']);
        });
    }
};
