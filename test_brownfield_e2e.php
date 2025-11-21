<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "===========================================\n";
echo "BROWNFIELD End-to-End Test\n";
echo "===========================================\n\n";

// Step 1: Check if users exist
echo "[1/8] Checking users...\n";
$users = App\Models\User::limit(5)->get(['id', 'name', 'email']);
if ($users->count() > 0) {
    echo "  Found " . $users->count() . " users:\n";
    foreach ($users as $user) {
        echo "    - {$user->name} ({$user->email})\n";
    }
} else {
    echo "  No users found. Creating test user...\n";
    $user = App\Models\User::create([
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);
    echo "  Created user: {$user->email}\n";
}

// Step 2: Check tenants
echo "\n[2/8] Checking tenants...\n";
$tenants = App\Models\Tenant::limit(5)->get(['id', 'name']);
if ($tenants->count() > 0) {
    echo "  Found " . $tenants->count() . " tenants:\n";
    foreach ($tenants as $tenant) {
        echo "    - {$tenant->id}: {$tenant->name}\n";
    }
    $testTenant = $tenants->first();
} else {
    echo "  No tenants found. Creating test tenant...\n";
    $testTenant = App\Models\Tenant::create([
        'id' => 'test-tenant',
        'name' => 'Test Tenant',
    ]);
    $testTenant->domains()->create(['domain' => 'test.localhost']);
    echo "  Created tenant: {$testTenant->name}\n";
}

// Step 3: Switch to tenant context
echo "\n[3/8] Switching to tenant context...\n";
$testTenant->run(function() use ($testTenant) {
    echo "  Inside tenant: {$testTenant->id}\n";

    // Step 4: Check existing GeneratedContent records
    echo "\n[4/8] Checking existing GeneratedContent records...\n";
    $existingContent = App\Models\GeneratedContent::where('mode', 'optimize')->latest()->limit(3)->get();
    echo "  Found " . $existingContent->count() . " BROWNFIELD records\n";

    foreach ($existingContent as $content) {
        echo "    - ID: {$content->id}, Job: {$content->ti_job_id}, Status: {$content->status}\n";
    }

    // Step 5: Create a new BROWNFIELD test
    echo "\n[5/8] Creating new BROWNFIELD content optimization request...\n";

    $testUrl = 'https://en.wikipedia.org/wiki/Search_engine_optimization';
    $testKeyword = 'SEO Testing ' . time();
    $tiJobId = 'test-' . uniqid();

    $newContent = App\Models\GeneratedContent::create([
        'ti_job_id' => $tiJobId,
        'page_brief_id' => null,
        'slug' => 'test-seo-' . time(),
        'title' => null,
        'meta_title' => null,
        'meta_description' => null,
        'primary_keyword' => $testKeyword,
        'content' => null,
        'original_content' => null,
        'word_count' => 0,
        'tokens_used' => 0,
        'generation_time' => 0,
        'status' => 'PENDING',
        'mode' => 'optimize',
        'source_type' => 'url',
        'source_value' => $testUrl,
    ]);

    echo "  ✓ Created GeneratedContent record:\n";
    echo "    - ID: {$newContent->id}\n";
    echo "    - TI Job ID: {$tiJobId}\n";
    echo "    - URL: {$testUrl}\n";
    echo "    - Keyword: {$testKeyword}\n";
    echo "    - Status: {$newContent->status}\n";

    // Step 6: Queue the job
    echo "\n[6/8] Dispatching ContentProcessingJob...\n";
    App\Jobs\ContentProcessingJob::forOptimization($tiJobId, $testUrl, $testKeyword)->dispatch();
    echo "  ✓ Job dispatched to queue\n";

    // Step 7: Monitor job progress
    echo "\n[7/8] Monitoring job progress (max 180 seconds)...\n";
    $startTime = time();
    $maxWait = 180;
    $lastStatus = 'PENDING';

    while (time() - $startTime < $maxWait) {
        sleep(5);
        $newContent->refresh();

        if ($newContent->status !== $lastStatus) {
            echo "  [" . (time() - $startTime) . "s] Status changed: {$lastStatus} → {$newContent->status}\n";
            $lastStatus = $newContent->status;
        }

        if ($newContent->status === 'COMPLETE') {
            echo "  ✓ Job completed successfully!\n";
            break;
        }

        if ($newContent->status === 'FAILED') {
            echo "  ✗ Job failed: {$newContent->error_message}\n";
            break;
        }

        if ((time() - $startTime) % 30 === 0) {
            echo "  [" . (time() - $startTime) . "s] Still waiting... (Status: {$newContent->status})\n";
        }
    }

    if (time() - $startTime >= $maxWait) {
        echo "  ⚠ Timeout reached after {$maxWait} seconds\n";
        echo "  Final status: {$newContent->status}\n";
    }

    // Step 8: Display results
    echo "\n[8/8] Final Results:\n";
    $newContent->refresh();
    echo "  Status: {$newContent->status}\n";
    echo "  Word Count: {$newContent->word_count}\n";
    echo "  Tokens Used: {$newContent->tokens_used}\n";
    echo "  Generation Time: {$newContent->generation_time}s\n";

    if ($newContent->content) {
        $contentPreview = substr(strip_tags($newContent->content), 0, 200);
        echo "  Content Preview: {$contentPreview}...\n";
    }

    if ($newContent->ai_metadata) {
        $metadata = json_decode(json_encode($newContent->ai_metadata), true);
        if (isset($metadata['coverage_percentage'])) {
            echo "  Coverage: {$metadata['coverage_percentage']}%\n";
        }
        if (isset($metadata['recommendations'])) {
            echo "  Recommendations: " . count($metadata['recommendations']) . "\n";
        }
    }

    // Summary
    echo "\n===========================================\n";
    if ($newContent->status === 'COMPLETE') {
        echo "✓ END-TO-END TEST PASSED\n";
        echo "===========================================\n";
        echo "\nAccess URL:\n";
        echo "  Admin Panel: http://localhost:8001/admin\n";
        echo "  App Panel: http://localhost:8001/app\n";
        echo "  Record ID: {$newContent->id}\n";
        exit(0);
    } else {
        echo "✗ END-TO-END TEST FAILED\n";
        echo "===========================================\n";
        echo "  Final Status: {$newContent->status}\n";
        if ($newContent->error_message) {
            echo "  Error: {$newContent->error_message}\n";
        }
        exit(1);
    }
});
