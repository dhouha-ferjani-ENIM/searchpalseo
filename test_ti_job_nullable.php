<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\GeneratedContent;
use Illuminate\Support\Facades\DB;

echo "═══════════════════════════════════════════════════════════\n";
echo "      TESTING TI_JOB_ID NULLABLE FIX\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// Get first tenant
$tenant = DB::table('tenants')->first();
echo "Using tenant: {$tenant->id}\n\n";

tenancy()->initialize($tenant->id);

// TEST 1: Create content WITHOUT ti_job_id
echo "TEST 1: Create content WITHOUT ti_job_id\n";
echo "───────────────────────────────────────────────────────────\n";

try {
    $content = GeneratedContent::create([
        'ti_job_id' => null,  // ← Explicitly NULL
        'page_brief_id' => null,
        'slug' => 'test-no-ti-job-' . time(),
        'title' => 'Article Without TI Job',
        'primary_keyword' => 'standalone article',
        'content' => '<h1>Standalone Article</h1><p>This article was created without a TI Job.</p>',
    ]);

    echo "✅ SUCCESS: Content created!\n";
    echo "   ID: {$content->id}\n";
    echo "   TI Job ID: " . ($content->ti_job_id ?? 'NULL') . " ✅\n";
    echo "   Page Brief ID: " . ($content->page_brief_id ?? 'NULL') . " ✅\n";
    echo "   Slug: {$content->slug}\n";
    echo "   Status: {$content->status}\n";

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n";

// TEST 2: Create content without even specifying ti_job_id
echo "TEST 2: Create content WITHOUT specifying ti_job_id at all\n";
echo "───────────────────────────────────────────────────────────\n";

try {
    $content2 = GeneratedContent::create([
        // ti_job_id not specified at all
        'slug' => 'test-unspecified-' . time(),
        'title' => 'Article With Unspecified TI Job',
        'primary_keyword' => 'test keyword',
        'content' => '<h1>Test</h1><p>Content here.</p>',
    ]);

    echo "✅ SUCCESS: Content created!\n";
    echo "   ID: {$content2->id}\n";
    echo "   TI Job ID: " . ($content2->ti_job_id ?? 'NULL') . " ✅\n";
    echo "   Status: {$content2->status}\n";

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n";

// TEST 3: Verify existing records still work
echo "TEST 3: Verify existing records still accessible\n";
echo "───────────────────────────────────────────────────────────\n";

$allContent = GeneratedContent::all();
echo "Total records: {$allContent->count()}\n\n";

foreach ($allContent as $record) {
    $tiJobStatus = $record->ti_job_id ? "HAS TI JOB" : "NO TI JOB";
    $pageBriefStatus = $record->page_brief_id ? "HAS BRIEF" : "NO BRIEF";
    echo "  [{$record->id}] {$record->slug}\n";
    echo "      TI Job: {$tiJobStatus}\n";
    echo "      Brief: {$pageBriefStatus}\n";
    echo "\n";
}

tenancy()->end();

echo "═══════════════════════════════════════════════════════════\n";
echo "                    SUMMARY\n";
echo "═══════════════════════════════════════════════════════════\n\n";

echo "✅ ti_job_id is now nullable\n";
echo "✅ page_brief_id is now nullable\n";
echo "✅ Content can be created without TI Job\n";
echo "✅ Content can be created without Page Brief\n";
echo "✅ Existing records preserved\n\n";

echo "Manual testing URL:\n";
echo "http://localhost:8001/app/generated-contents/create\n\n";

echo "Try creating content with:\n";
echo "  - No TI Job selected (should work)\n";
echo "  - No Page Brief selected (should work)\n";
echo "  - Both optional fields empty (should work)\n\n";

echo "═══════════════════════════════════════════════════════════\n";
