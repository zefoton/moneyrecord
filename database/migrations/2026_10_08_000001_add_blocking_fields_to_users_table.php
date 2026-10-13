<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Separate "temporary suspension" from a permanent "ban" (Modul 2).
     *
     * is_suspended stays as the persisted "is blocked right now" flag — it is
     * what every existing guard and view already reads. The new columns say
     * WHY and for HOW LONG:
     *
     *   - suspended_until  nullable, a temporary suspension that auto-expires.
     *   - suspension_reason reason shown to the user on any login attempt.
     *   - banned_at + banned_reason a permanent block; only a superadmin can
     *     lift it.
     *
     * The model derives isBanned()/isSuspended()/isBlocked() from these and
     * auto-releases an expired suspension at check time, so no scheduled job
     * has to wake up to unblock people.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_until')->nullable()->after('is_suspended');
            $table->string('suspension_reason', 200)->nullable()->after('suspended_until');
            $table->timestamp('banned_at')->nullable()->after('suspension_reason');
            $table->string('banned_reason', 200)->nullable()->after('banned_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['suspended_until', 'suspension_reason', 'banned_at', 'banned_reason']);
        });
    }
};