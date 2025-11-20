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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained('websites')->cascadeOnDelete();
            $table->string('url')->index();
            $table->string('title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('h1')->nullable();
            $table->integer('word_count')->default(0);
            $table->string('language')->default('en');
            $table->enum('page_type', ['homepage', 'product', 'category', 'blog', 'other'])->default('other');
            $table->timestamp('last_crawled_at')->nullable();
            $table->timestamp('last_modified_at')->nullable();
            $table->integer('status_code')->nullable();
            $table->integer('seo_score')->nullable();
            $table->string('content_hash')->nullable();
            $table->timestamps();

            // Indexes for common queries
            $table->index(['website_id', 'page_type']);
            $table->index('last_crawled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
