<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Help articles move from a PHP array into the database so an admin can
        // write and edit them from the panel.
        Schema::create('articles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 100)->unique();
            $table->string('title', 150);
            $table->string('group', 50)->index();
            $table->string('icon', 80)->default('fa-solid fa-file-lines');
            $table->text('summary');
            // [[{heading, body: [..]}], ..]
            $table->json('sections');
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignUuid('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'group', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
