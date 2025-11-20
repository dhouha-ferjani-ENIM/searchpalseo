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
        Schema::create('page_content', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->longText('raw_html')->nullable();
            $table->longText('extracted_text')->nullable();
            $table->json('headings')->nullable();
            $table->json('images')->nullable();
            $table->json('links')->nullable();
            $table->json('schema_markup')->nullable();
            $table->timestamp('created_at');

            // Index for page relationship
            $table->index('page_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_content');
    }
};
