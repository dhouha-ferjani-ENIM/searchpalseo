<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "═══════════════════════════════════════════════════════════\n";
echo "      FIXING GENERATED_CONTENTS TABLE IN TENANTS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$tenants = DB::table('tenants')->get();

foreach ($tenants as $tenant) {
    echo "Fixing tenant: {$tenant->id}\n";

    tenancy()->initialize($tenant->id);

    // Drop existing table
    Schema::dropIfExists('generated_contents');
    echo "  ✅ Dropped old table\n";

    // Recreate with correct schema
    Schema::create('generated_contents', function ($table) {
        $table->id();
        $table->string('ti_job_id')->index();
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
        $table->string('status')->default('PENDING');
        $table->text('error_message')->nullable();
        $table->timestamps();
    });
    echo "  ✅ Created new table (without foreign key constraint)\n";

    tenancy()->end();
    echo "\n";
}

echo "✅ All tenant databases fixed!\n";
echo "═══════════════════════════════════════════════════════════\n";
