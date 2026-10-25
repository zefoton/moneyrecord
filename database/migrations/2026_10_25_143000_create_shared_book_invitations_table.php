<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_book_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shared_book_id')->constrained('shared_books')->cascadeOnDelete();
            $table->foreignUuid('inviter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('invitee_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->string('role', 30)->default('member');
            $table->timestamps();

            $table->index(['invitee_id', 'status']);
            $table->index(['shared_book_id', 'invitee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_book_invitations');
    }
};