<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_app_releases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('version', 50)->default('1.3.0');
            $table->string('filename', 255);
            $table->string('original_name', 255);
            $table->string('size', 50)->default('0 MB');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('file_path', 255);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index('version');
            $table->index('is_active');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_app_releases');
    }
};