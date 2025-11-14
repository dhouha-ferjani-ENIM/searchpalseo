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
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->onDelete('cascade');
            $table->enum('service', ['gsc', 'ga4', 'dataforseo'])->comment('Integration service type');
            $table->text('credentials')->comment('Encrypted JSON: access_token, refresh_token, expires_at, etc.');
            $table->enum('status', ['active', 'inactive', 'error', 'pending'])->default('pending');
            $table->string('site_url')->nullable()->comment('For GSC: property URL');
            $table->timestamp('last_sync_at')->nullable();
            $table->timestamps();

            // Ensure one integration per service per website
            $table->unique(['website_id', 'service']);
            $table->index(['website_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('integrations');
    }
};
