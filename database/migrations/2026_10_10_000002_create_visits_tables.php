<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('session_key', 64)->index();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path', 255);
            $table->string('referrer', 255)->nullable();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 190)->nullable();
            $table->string('utm_term', 190)->nullable();
            $table->string('utm_content', 190)->nullable();
            // Salted SHA-256 so the raw IP never rests in the database (GDPR).
            $table->char('ip_hash', 64)->nullable()->index();
            $table->string('user_agent', 255)->nullable();
            $table->string('device', 16)->default('other');
            $table->char('country', 2)->nullable();
            $table->timestamps();

            $table->index(['session_key', 'created_at']);
            $table->index(['created_at']);
            $table->index('path');
            $table->index('utm_source');
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('visit_geo_cache', function (Blueprint $table) {
            $table->char('ip_hash', 64)->primary();
            $table->char('country', 2)->nullable();
            $table->timestamp('checked_at')->nullable();
        });

        Schema::create('user_attributions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 190)->nullable();
            $table->string('utm_term', 190)->nullable();
            $table->string('utm_content', 190)->nullable();
            $table->string('last_utm_source', 120)->nullable();
            $table->string('last_utm_medium', 120)->nullable();
            $table->string('last_utm_campaign', 190)->nullable();
            $table->string('last_utm_term', 190)->nullable();
            $table->string('last_utm_content', 190)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique('user_id');
            $table->index('utm_source');
            $table->index('utm_campaign');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_attributions');
        Schema::dropIfExists('visit_geo_cache');
        Schema::dropIfExists('visits');
    }
};