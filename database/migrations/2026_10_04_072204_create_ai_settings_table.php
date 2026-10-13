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
        /*
         * Per-user BYOK settings. `api_key` + `base_url` are stored ENCRYPTED
         * at rest (AES-256-GCM via Laravel Crypt) — never plaintext in DB.
         * `status` / `status_message` carry human-readable diagnostics so the UI
         * can tell a beginner exactly what is wrong (missing key, expired, rate
         * limited, incompatible model, network failure, ...).
         */
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);          // master switch
            $table->string('provider', 50)->default('openai');   // openai|anthropic|gemini|openrouter|ollama|custom
            $table->text('api_key')->nullable();                  // ENCRYPTED
            $table->text('base_url')->nullable();                 // ENCRYPTED (custom provider / ollama)
            $table->string('model', 100)->nullable();
            $table->unsignedSmallInteger('max_tokens')->default(1024);
            $table->decimal('temperature', 3, 2)->default(0.70);

            // Last known health of the connection (never blocks the app if stale)
            $table->enum('status', ['unknown', 'ok', 'missing_key', 'invalid_key', 'expired', 'rate_limited', 'network_error', 'model_unavailable'])->default('unknown');
            $table->text('status_message')->nullable();
            $table->timestamp('status_checked_at')->nullable();
            $table->json('available_models')->nullable();         // cached model list
            $table->timestamp('models_fetched_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_settings');
    }
};
