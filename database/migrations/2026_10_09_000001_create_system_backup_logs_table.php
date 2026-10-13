<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_backup_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('file_name');
            $table->string('location')->default('local'); // local | s3
            $table->string('status');                     // success | failed
            $table->bigInteger('size_bytes')->nullable();
            $table->string('sha256')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('file_name');
            $table->index(['location', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_backup_logs');
    }
};