<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Chat transcript for the AI assistant sidebar
        Schema::create('ai_chats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['user', 'assistant', 'system']); // message author
            $table->text('content');
            $table->string('model', 100)->nullable();
            $table->json('meta')->nullable();          // tokens used, error code, receipt-scan payload
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });

        // Receipt / bank-statement scans proposed by the AI for user review
        Schema::create('receipt_scans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('image_path');
            $table->enum('status', ['processing', 'review', 'completed', 'failed'])->default('processing');
            $table->json('extracted')->nullable();     // detected items
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('receipt_scans');
        Schema::dropIfExists('ai_chats');
    }
};
