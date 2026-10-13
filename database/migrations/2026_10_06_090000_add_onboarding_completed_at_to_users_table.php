<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * New regular accounts go through a setup wizard before the app is usable:
     * create an asset, create income + expense categories, optionally record a
     * first transaction, then see the "welcome, account ready" screen.
     *
     * Only role `user` is required to do this. Admins and the superadmin owner
     * are exempt — the owner's account is purely administrative and must never
     * be forced into financial setup.
     *
     * Existing accounts are marked complete: the DB holds imported legacy
     * records, and those users must not be locked out of a working dashboard.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('onboarding_completed_at')->nullable()->after('last_login_at');
        });

        \Illuminate\Support\Facades\DB::table('users')
            ->whereNotNull('role')
            ->update(['onboarding_completed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('onboarding_completed_at');
        });
    }
};