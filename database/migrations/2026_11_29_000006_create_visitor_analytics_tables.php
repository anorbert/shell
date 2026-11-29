<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('visitor_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_key')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('first_seen_at')->useCurrent()->index();
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->timestamps();
            $table->index(['user_id', 'last_seen_at']);
        });

        Schema::create('visitor_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visitor_profile_id')->constrained()->cascadeOnDelete();
            $table->char('session_fingerprint', 64)->unique();
            $table->string('landing_path', 500)->nullable();
            $table->string('exit_path', 500)->nullable();
            $table->string('referrer_domain', 190)->nullable();
            $table->string('utm_source', 190)->nullable();
            $table->string('utm_medium', 190)->nullable();
            $table->string('utm_campaign', 190)->nullable();
            $table->string('device_type', 30)->nullable();
            $table->string('browser', 80)->nullable();
            $table->string('operating_system', 80)->nullable();
            $table->timestamp('started_at')->useCurrent()->index();
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->timestamps();
            $table->index(['visitor_profile_id', 'started_at']);
        });

        Schema::create('visitor_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_key')->unique();
            $table->foreignId('visitor_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visitor_session_id')->nullable()->constrained('visitor_sessions')->nullOnDelete();
            $table->string('event_name', 80)->index();
            $table->string('path', 500)->nullable();
            $table->json('properties')->nullable();
            $table->timestamp('occurred_at')->useCurrent()->index();
            $table->index(['visitor_profile_id', 'occurred_at']);
            $table->index(['event_name', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_events');
        Schema::dropIfExists('visitor_sessions');
        Schema::dropIfExists('visitor_profiles');
    }
};
