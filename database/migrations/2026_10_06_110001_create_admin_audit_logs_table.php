<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Who changed what, and when" for every administrative action.
     *
     * The example in the brief is the whole point: "Admin A changed the Saweria
     * donation link at 14:00". Without this, settings that can be edited from a
     * web form are unattributable — nobody can tell who broke or changed a
     * value, least of all after a settings pass by a second staff member.
     *
     * Kept append-only on purpose: rows are never updated, and only the
     * retention job deletes them.
     */
    public function up(): void
    {
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Who did it. Foreign keys are intentionally NOT declared: the
            // actor must stay attributable after their account is deleted, and
            // a cascade delete would erase the evidence with it.
            $table->string('actor_id', 36)->nullable()->index();
            $table->string('actor_name', 100)->nullable();
            $table->string('actor_role', 20)->nullable();

            $table->string('action', 80)->index();
            $table->string('subject_type', 100)->nullable();
            $table->string('subject_id', 36)->nullable();
            $table->string('subject_label', 190)->nullable();

            // Old and new values are redacted before they get here — passwords
            // and API keys must never land in an audit row.
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            $table->text('summary')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent()->index();

            // The audit screen is always "this action" or "this subject",
            // newest first. Declared with the column instead of raw ALTER
            // TABLE so it also works on the SQLite connection the test suite
            // runs against.
            $table->index(['action', 'created_at']);
            $table->index(['subject_type', 'subject_id', 'created_at'], 'idx_audit_subject');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
    }
};