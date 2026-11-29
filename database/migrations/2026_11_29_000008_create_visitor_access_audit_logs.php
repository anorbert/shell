<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visitor_access_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('visitor_profile_id')->nullable()->constrained('visitor_profiles')->nullOnDelete();
            $table->uuid('visitor_key');
            $table->timestamp('accessed_at')->index();
            $table->index(['admin_id', 'accessed_at']);
            $table->index(['visitor_key', 'accessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_access_audit_logs');
    }
};
