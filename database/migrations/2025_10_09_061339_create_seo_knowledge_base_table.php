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
        Schema::create('seo_knowledge_base', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category'); // technical, semantic, architectural, offsite
            $table->string('subcategory')->nullable(); // page_speed, mobile, content, backlinks, etc.
            $table->text('content'); // The guideline/best practice content
            $table->text('description')->nullable(); // Brief description
            $table->string('priority')->default('medium'); // critical, high, medium, low (Red/Amber/Green)
            $table->json('metadata')->nullable(); // Additional context, examples, references
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(0); // Display order
            $table->timestamps();

            $table->index('category');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seo_knowledge_base');
    }
};
