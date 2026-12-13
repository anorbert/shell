<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_broadcast_recipients', function (Blueprint $table): void {
            $table->string('in_app_status', 24)->default('pending')->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('client_broadcast_recipients', function (Blueprint $table): void {
            $table->dropIndex(['in_app_status']);
            $table->dropColumn('in_app_status');
        });
    }
};
