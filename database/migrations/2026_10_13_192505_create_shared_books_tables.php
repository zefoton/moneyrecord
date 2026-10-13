<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_books', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('icon', 80)->default('fa-solid fa-users');
            $table->string('color', 30)->default('#f97316');
            $table->timestamps();

            $table->index('owner_id');
        });

        Schema::create('shared_book_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shared_book_id')->constrained('shared_books')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('role', ['owner', 'member'])->default('member');
            $table->timestamps();

            $table->unique(['shared_book_id', 'user_id']);
            $table->index(['user_id', 'shared_book_id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignUuid('shared_book_id')->nullable()->after('user_id')->constrained('shared_books')->cascadeOnDelete();
            $table->index(['shared_book_id', 'date']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->foreignUuid('shared_book_id')->nullable()->after('user_id')->constrained('shared_books')->cascadeOnDelete();
            $table->index(['shared_book_id', 'display_order']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->foreignUuid('shared_book_id')->nullable()->after('user_id')->constrained('shared_books')->cascadeOnDelete();
            $table->index(['shared_book_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['shared_book_id']);
            $table->dropColumn('shared_book_id');
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['shared_book_id']);
            $table->dropColumn('shared_book_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['shared_book_id']);
            $table->dropColumn('shared_book_id');
        });

        Schema::dropIfExists('shared_book_members');
        Schema::dropIfExists('shared_books');
    }
};
