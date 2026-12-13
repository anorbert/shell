<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->string('utm_content', 190)->nullable()->after('utm_campaign');
            $table->string('utm_term', 190)->nullable()->after('utm_content');
            $table->string('click_id', 190)->nullable()->after('utm_term');
            $table->string('traffic_type', 30)->default('unknown')->after('operating_system')->index();
        });
    }

    public function down(): void
    {
        Schema::table('visitor_sessions', function (Blueprint $table) {
            $table->dropIndex(['traffic_type']);
            $table->dropColumn(['utm_content', 'utm_term', 'click_id', 'traffic_type']);
        });
    }
};
