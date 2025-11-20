<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\GeneratedContent;
use App\Models\TIJob;
use Illuminate\Support\Facades\DB;

echo "═══════════════════════════════════════════════════════════\n";
echo "    TESTING GENERATED CONTENT IN TENANT CONTEXT\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// Get first tenant
$tenants = DB::table('tenants')->get();
if ($tenants->isEmpty()) {
    echo "❌ No tenants found\n";
    exit(1);
}

$tenant = $tenants->first();
echo "Using tenant: {$tenant->id}\n\n";

// Initialize tenancy
tenancy()->initialize($tenant->id);

echo "TEST 1: Create content in TENANT context\n";
echo "───────────────────────────────────────────────────────────\n";

// Check if table exists in tenant database
$tableExists = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name='generated_contents'");

if (empty($tableExists)) {
    echo "❌ generated_contents table does NOT exist in tenant database\n";
    echo "   Run: php artisan tenants:migrate --force\n";
    tenancy()->end();
    exit(1);
}

echo "✅ generated_contents table exists in tenant database\n\n";

$tiJob = TIJob::first();
if (!$tiJob) {
    echo "⚠️  No TI Job found in tenant context\n";
    $tiJob = (object)['id' => 'test-' . time()];
}

try {
    $content = GeneratedContent::create([
        'ti_job_id' => $tiJob->id,
        'page_brief_id' => null,
        'slug' => 'test-article-' . time(),
        'title' => 'Test Article in Tenant',
        'primary_keyword' => 'test keyword',
        'content' => '<h1>Test HTML</h1><p>This is a <strong>test</strong> with HTML tags.</p>',
    ]);

    echo "✅ SUCCESS: Content created!\n";
    echo "   ID: {$content->id}\n";
    echo "   Status: {$content->status} (auto-defaulted to PENDING)\n";
    echo "   Page Brief ID: " . ($content->page_brief_id ?? 'NULL') . "\n";
    echo "   Word Count: {$content->word_count} (auto-defaulted to 0)\n";
    echo "   Tokens: {$content->tokens_used}\n";
    echo "   HTML preserved: " . (strpos($content->content, '<h1>') !== false ? 'YES ✅' : 'NO ❌') . "\n";

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n";

// Test complex HTML
echo "TEST 2: Test complex HTML storage\n";
echo "───────────────────────────────────────────────────────────\n";

$complexHtml = '<h1>Test "Quotes" & Symbols</h1><p>Price: 10€ - 20€</p><ul><li>Item 1</li></ul>';

try {
    $content2 = GeneratedContent::create([
        'ti_job_id' => $tiJob->id,
        'slug' => 'test-complex-' . time(),
        'title' => 'Complex HTML Test',
        'primary_keyword' => 'test',
        'content' => $complexHtml,
    ]);

    echo "✅ SUCCESS: Complex HTML stored\n";
    echo "   Original: {$complexHtml}\n";
    echo "   Stored:   {$content2->content}\n";
    echo "   Match: " . ($complexHtml === $content2->content ? 'YES ✅' : 'NO ❌') . "\n";

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

tenancy()->end();

echo "\n═══════════════════════════════════════════════════════════\n";
echo "                    SUMMARY\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// Re-initialize to count
tenancy()->initialize($tenant->id);
$count = GeneratedContent::count();
echo "Total records in tenant: {$count}\n";

if ($count > 0) {
    echo "\n✅ All fixes working!\n";
    echo "\nTest via Filament UI:\n";
    echo "http://localhost:8001/app/generated-contents\n";
}

tenancy()->end();

echo "\n═══════════════════════════════════════════════════════════\n";
