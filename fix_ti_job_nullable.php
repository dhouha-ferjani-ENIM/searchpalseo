<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "═══════════════════════════════════════════════════════════\n";
echo "   FIXING TI_JOB_ID NULLABLE CONSTRAINT IN TENANTS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$tenants = DB::table('tenants')->get();

foreach ($tenants as $tenant) {
    echo "Fixing tenant: {$tenant->id}\n";

    tenancy()->initialize($tenant->id);

    // Check if table exists
    if (!Schema::hasTable('generated_contents')) {
        echo "  ⚠️  Table doesn't exist, skipping\n\n";
        tenancy()->end();
        continue;
    }

    // Backup existing data
    $existingData = DB::table('generated_contents')->get()->toArray();
    $count = count($existingData);
    echo "  📦 Backed up {$count} existing records\n";

    // Drop existing table
    Schema::dropIfExists('generated_contents');
    echo "  🗑️  Dropped old table\n";

    // Recreate with correct schema (ti_job_id nullable)
    Schema::create('generated_contents', function ($table) {
        $table->id();
        $table->string('ti_job_id')->nullable()->index();  // ← NOW NULLABLE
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
    echo "  ✅ Created new table (ti_job_id is now nullable)\n";

    // Restore data
    if (!empty($existingData)) {
        foreach ($existingData as $record) {
            DB::table('generated_contents')->insert((array) $record);
        }
        echo "  📥 Restored {$count} records\n";
    }

    tenancy()->end();
    echo "\n";
}

echo "✅ All tenant databases updated!\n";
echo "   ti_job_id is now NULLABLE in generated_contents table\n";
echo "═══════════════════════════════════════════════════════════\n";
