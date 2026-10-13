<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A single key/value store for every setting the admin panel edits.
     *
     * The point of this table is operational: the app is free, so donation
     * links, banners, SEO, email provider and backup target all have to change
     * at runtime. Anything written into config or .env instead would require a
     * redeploy to change one URL.
     *
     * `key` is namespaced by group (donation.url.trakteer, seo.title, ...) so
     * the panel can load one group per screen without a join.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 150)->unique();
            $table->string('group', 60)->default('general')->index();
            $table->string('label', 120)->nullable();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->boolean('is_secret')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};