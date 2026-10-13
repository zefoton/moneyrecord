<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every sign-in, sign-out, failure, ban and impersonation session, in one
     * place.
     *
     * The brief asks for admin logins and regular-user logins to both be
     * recorded, and they are: `actor_role` separates them, so the panel can
     * filter "admin activity" without a second table. The existing
     * `login_attempts` table only kept failures; this keeps everything.
     *
     * `user_id` has no foreign key on purpose — when an account is deleted
     * under a GDPR request its audit history must survive it.
     *
     * Indexes are chosen for the two real access patterns: "events for one
     * user" and "this event type, newest first" (which is also what the
     * retention job uses to find rows to purge).
     */
    public function up(): void
    {
        Schema::create('security_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('user_id', 36)->nullable()->index();
            $table->string('user_name', 100)->nullable();
            $table->string('actor_role', 20)->nullable();

            $table->string('event', 60)->index();
            $table->string('outcome', 20)->default('success')->index();

            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->string('context', 190)->nullable();
            $table->json('meta')->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['event', 'created_at']);
            $table->index(['user_id', 'created_at'], 'idx_sec_user_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_logs');
    }
};