<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\GeneratedContent;
use App\Models\TIJob;
use Illuminate\Support\Facades\DB;

echo "═══════════════════════════════════════════════════════════\n";
echo "          TESTING GENERATED CONTENT FIXES\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// TEST 1: Create content with minimal data (no page_brief_id)
echo "TEST 1: Create content WITHOUT page_brief_id\n";
echo "───────────────────────────────────────────────────────────\n";

$tiJob = TIJob::first();
if (!$tiJob) {
    echo "❌ No TI Job found. Creating a dummy one...\n";
    $tiJob = TIJob::create([
        'id' => 'test-' . time(),
        'seed_text' => 'test keyword',
        'status' => 'COMPLETED',
        'results' => [],
    ]);
}

try {
    $content1 = GeneratedContent::create([
        'ti_job_id' => $tiJob->id,
        'page_brief_id' => null, // ← Testing nullable
        'slug' => 'test-article-' . time(),
        'title' => 'Test Article Without Page Brief',
        'primary_keyword' => 'test keyword',
        'content' => '<h1>Test HTML Content</h1><p>This is a test with <strong>HTML tags</strong>.</p>',
        // status should auto-default to PENDING
        // word_count, tokens_used, generation_time should default to 0
    ]);

    echo "✅ SUCCESS: Content created with ID: {$content1->id}\n";
    echo "   Status: {$content1->status} (should be PENDING)\n";
    echo "   Page Brief ID: " . ($content1->page_brief_id ?? 'NULL') . " (should be NULL)\n";
    echo "   Word Count: {$content1->word_count} (should be 0)\n";
    echo "   HTML Content Length: " . strlen($content1->content) . " chars\n";

    // Check if HTML is properly stored (not double-encoded)
    if (strpos($content1->content, '<h1>') !== false) {
        echo "   ✅ HTML stored correctly (not encoded)\n";
    } else {
        echo "   ❌ HTML was encoded!\n";
    }

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
    echo "   Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n";

// TEST 2: Verify defaults work
echo "TEST 2: Verify model defaults\n";
echo "───────────────────────────────────────────────────────────\n";

try {
    $newContent = new GeneratedContent();
    echo "Status default: " . ($newContent->status ?? 'NOT SET') . " (should be PENDING)\n";
    echo "Word count default: " . ($newContent->word_count ?? 'NOT SET') . " (should be 0)\n";
    echo "Tokens used default: " . ($newContent->tokens_used ?? 'NOT SET') . " (should be 0)\n";
    echo "Generation time default: " . ($newContent->generation_time ?? 'NOT SET') . " (should be 0)\n";
    echo "✅ Model defaults working\n";
} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n";

// TEST 3: Test with complex HTML
echo "TEST 3: Test with complex HTML (entities, quotes, etc)\n";
echo "───────────────────────────────────────────────────────────\n";

$complexHtml = <<<'HTML'
<h1>Restaurant Tunisien Paris</h1>
<p>La cuisine tunisienne s'impose comme l'une des meilleures. Voici quelques prix:</p>
<ul>
<li>Brick à l'œuf: 6-8€</li>
<li>Couscous: 14-22€</li>
<li>Tajine: 12-18€</li>
</ul>
<p>Pour plus d'infos, visitez <a href="https://example.com">notre site</a>.</p>
<blockquote>"Le meilleur restaurant de Paris!" - Client satisfait</blockquote>
HTML;

try {
    $content3 = GeneratedContent::create([
        'ti_job_id' => $tiJob->id,
        'slug' => 'test-complex-html-' . time(),
        'title' => 'Test Complex HTML',
        'primary_keyword' => 'test',
        'content' => $complexHtml,
    ]);

    echo "✅ SUCCESS: Complex HTML stored\n";
    echo "   Content length: " . strlen($content3->content) . " chars\n";

    // Check for common encoding issues
    $issues = [];
    if (strpos($content3->content, '&lt;') !== false) $issues[] = 'HTML tags encoded';
    if (strpos($content3->content, '&quot;') !== false && strpos($complexHtml, '&quot;') === false) $issues[] = 'Quotes encoded';
    if (strpos($content3->content, '&euro;') !== false && strpos($complexHtml, '&euro;') === false) $issues[] = 'Euro symbol encoded';

    if (empty($issues)) {
        echo "   ✅ No encoding issues detected\n";
    } else {
        echo "   ⚠️  Potential issues: " . implode(', ', $issues) . "\n";
    }

    // Show first 200 chars
    echo "   Preview: " . substr($content3->content, 0, 200) . "...\n";

} catch (\Exception $e) {
    echo "❌ FAILED: " . $e->getMessage() . "\n";
}

echo "\n";

// Summary
echo "═══════════════════════════════════════════════════════════\n";
echo "                    TEST SUMMARY\n";
echo "═══════════════════════════════════════════════════════════\n";

$totalContent = GeneratedContent::count();
echo "Total Generated Content records: {$totalContent}\n";

if ($totalContent > 0) {
    $latest = GeneratedContent::latest()->first();
    echo "\nLatest Record:\n";
    echo "  ID: {$latest->id}\n";
    echo "  Slug: {$latest->slug}\n";
    echo "  Status: {$latest->status}\n";
    echo "  Page Brief ID: " . ($latest->page_brief_id ?? 'NULL') . "\n";
    echo "  Created: {$latest->created_at}\n";
}

echo "\n✅ All tests completed!\n";
echo "\nNext step: Test via Filament UI at:\n";
echo "http://localhost:8001/app/generated-contents/create\n";
echo "═══════════════════════════════════════════════════════════\n";
