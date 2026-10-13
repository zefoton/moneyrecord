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
        // Telegram bot token is ENCRYPTED at rest. chat_id lets a user talk to
        // the bot two-way; alerts (due dates, budget overrun) are pushed there.
        Schema::create('telegram_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->text('bot_token')->nullable();              // ENCRYPTED
            $table->string('bot_username')->nullable();
            $table->text('chat_id')->nullable();                 // ENCRYPTED
            $table->enum('status', ['unknown', 'ok', 'missing_token', 'invalid_token', 'not_configured', 'chat_not_found', 'network_error'])->default('unknown');
            $table->text('status_message')->nullable();
            $table->timestamp('status_checked_at')->nullable();

            // Per-notification toggles
            $table->boolean('alert_due_date')->default(true);
            $table->boolean('alert_overdue')->default(true);
            $table->boolean('alert_budget')->default(true);
            $table->integer('reminder_days_before')->default(3);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_settings');
    }
};
