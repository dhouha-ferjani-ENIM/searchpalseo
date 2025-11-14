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
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->onDelete('cascade');
            $table->string('keyword')->index();
            $table->string('language', 10)->default('en');
            $table->integer('search_volume')->default(0)->comment('From GSC impressions or DataForSEO');
            $table->integer('difficulty')->nullable()->comment('For future DataForSEO integration');
            $table->decimal('cpc', 8, 2)->nullable()->comment('For future DataForSEO integration');
            $table->integer('opportunity_score')->nullable()->comment('Calculated score based on volume, difficulty, current ranking');
            $table->foreignId('target_page_id')->nullable()->constrained('pages')->onDelete('set null')->comment('Target page for this keyword');
            $table->timestamps();

            // Ensure one keyword per website
            $table->unique(['website_id', 'keyword']);
            $table->index(['website_id', 'opportunity_score']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};
