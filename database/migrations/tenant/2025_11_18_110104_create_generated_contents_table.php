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
        Schema::create('generated_contents', function (Blueprint $table) {
            $table->id();
            $table->string('ti_job_id')->nullable()->index();
            $table->unsignedBigInteger('page_brief_id')->nullable()->index();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('primary_keyword');
            $table->longText('content')->nullable();
            $table->integer('word_count')->default(0);
            $table->integer('tokens_used')->default(0);
            $table->decimal('generation_time', 8, 2)->default(0);
            $table->string('status')->default('PENDING'); // PENDING, GENERATING, COMPLETE, FAILED
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generated_contents');
    }
};
