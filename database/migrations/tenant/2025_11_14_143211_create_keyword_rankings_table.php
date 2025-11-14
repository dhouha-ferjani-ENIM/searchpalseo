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
        Schema::create('keyword_rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_id')->constrained()->onDelete('cascade');
            $table->decimal('position', 5, 2)->comment('Average position from GSC');
            $table->string('url', 2048)->comment('Page URL from GSC');
            $table->integer('clicks')->default(0);
            $table->integer('impressions')->default(0);
            $table->decimal('ctr', 5, 4)->default(0)->comment('Click-through rate (0 to 1)');
            $table->string('search_engine', 50)->default('google');
            $table->string('location', 10)->default('USA')->comment('Country code from GSC');
            $table->enum('device', ['desktop', 'mobile', 'tablet'])->default('desktop');
            $table->date('checked_at')->comment('Date of this ranking snapshot');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['keyword_id', 'checked_at']);
            $table->index(['checked_at']);
            $table->index(['position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('keyword_rankings');
    }
};
