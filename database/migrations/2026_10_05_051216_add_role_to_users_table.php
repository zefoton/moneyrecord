<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // user < admin < superadmin. superadmin is the protected owner
            // account and can never be removed or demoted by the UI.
            $table->enum('role', ['user', 'admin', 'superadmin'])
                ->default('user')
                ->after('email')
                ->index();

            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->boolean('is_suspended')->default(false)->after('last_login_at');
        });

        // Every existing account becomes a regular user.
        DB::table('users')->update(['role' => 'user']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'last_login_at', 'is_suspended']);
        });
    }
};
