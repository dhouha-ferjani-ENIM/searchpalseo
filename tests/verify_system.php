<?php

/**
 * System Verification Script
 *
 * Checks that all services, APIs, and configurations are ready for testing
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "\n";
echo "========================================\n";
echo "  SearchPal System Verification\n";
echo "========================================\n\n";

$checks = [];
$errors = [];

// 1. Check Database Connection
echo "1. Checking Database Connection...\n";
try {
    DB::connection()->getPdo();
    $dbStatus = '✅ CONNECTED';
    $checks['database'] = true;
    echo "   $dbStatus\n";
    echo "   Driver: " . DB::connection()->getDriverName() . "\n";
    echo "   Database: " . DB::connection()->getDatabaseName() . "\n";
} catch (\Exception $e) {
    $dbStatus = '❌ FAILED';
    $checks['database'] = false;
    $errors[] = "Database: " . $e->getMessage();
    echo "   $dbStatus\n";
    echo "   Error: " . $e->getMessage() . "\n";
}
echo "\n";

// 2. Check Redis Connection
echo "2. Checking Redis Connection...\n";
try {
    \Illuminate\Support\Facades\Redis::connection()->ping();
    $redisStatus = '✅ CONNECTED';
    $checks['redis'] = true;
    echo "   $redisStatus\n";
    echo "   Host: " . config('database.redis.default.host') . "\n";
    echo "   Port: " . config('database.redis.default.port') . "\n";
} catch (\Exception $e) {
    $redisStatus = '⚠️  NOT AVAILABLE (Optional)';
    $checks['redis'] = false;
    echo "   $redisStatus\n";
    echo "   Note: Redis is optional but recommended\n";
}
echo "\n";

// 3. Check API Keys
echo "3. Checking API Keys...\n";

// Anthropic/Claude
$anthropicKey = config('services.anthropic.api_key');
if ($anthropicKey && str_starts_with($anthropicKey, 'sk-ant-')) {
    echo "   ✅ Anthropic API Key: Configured\n";
    echo "      " . substr($anthropicKey, 0, 15) . "...\n";
    $checks['anthropic'] = true;
} else {
    echo "   ❌ Anthropic API Key: Missing or Invalid\n";
    $checks['anthropic'] = false;
    $errors[] = "Anthropic API key not configured in .env";
}

// DataForSEO
$dataforseoLogin = env('DATAFORSEO_LOGIN');
$dataforseoPassword = env('DATAFORSEO_PASSWORD');
if ($dataforseoLogin && $dataforseoPassword) {
    echo "   ✅ DataForSEO Credentials: Configured\n";
    echo "      Login: $dataforseoLogin\n";
    $checks['dataforseo'] = true;
} else {
    echo "   ❌ DataForSEO Credentials: Missing\n";
    $checks['dataforseo'] = false;
    $errors[] = "DataForSEO credentials not configured in .env";
}

// TI Service
$tiBaseUrl = env('TI_BASE_URL');
if ($tiBaseUrl) {
    echo "   ✅ TI Service URL: $tiBaseUrl\n";
    $checks['ti_config'] = true;
} else {
    echo "   ❌ TI Service URL: Not configured\n";
    $checks['ti_config'] = false;
    $errors[] = "TI_BASE_URL not configured in .env";
}
echo "\n";

// 4. Check TI Service Connectivity
echo "4. Checking TI Service (FastAPI)...\n";
try {
    $response = \Illuminate\Support\Facades\Http::timeout(5)->get($tiBaseUrl . '/health');
    if ($response->successful()) {
        echo "   ✅ TI Service: Running\n";
        $health = $response->json();
        echo "      Status: " . ($health['status'] ?? 'unknown') . "\n";
        $checks['ti_service'] = true;
    } else {
        echo "   ❌ TI Service: Not responding correctly\n";
        echo "      HTTP Status: " . $response->status() . "\n";
        $checks['ti_service'] = false;
        $errors[] = "TI Service not responding at $tiBaseUrl";
    }
} catch (\Exception $e) {
    echo "   ❌ TI Service: Connection failed\n";
    echo "      Error: " . $e->getMessage() . "\n";
    echo "      Make sure FastAPI is running: cd ti-service && uvicorn app.main:app\n";
    $checks['ti_service'] = false;
    $errors[] = "TI Service connection failed";
}
echo "\n";

// 5. Check Queue Worker
echo "5. Checking Queue System...\n";
$queueConnection = config('queue.default');
echo "   Queue Driver: $queueConnection\n";

if ($queueConnection === 'sync') {
    echo "   ⚠️  Sync Queue: Jobs run immediately (OK for testing)\n";
    $checks['queue'] = true;
} elseif ($queueConnection === 'database') {
    echo "   ✅ Database Queue: Configured\n";
    echo "      Make sure queue worker is running: php artisan queue:work\n";
    $checks['queue'] = true;
} else {
    echo "   ✅ Queue: $queueConnection\n";
    $checks['queue'] = true;
}
echo "\n";

// 6. Check Storage
echo "6. Checking Storage...\n";
try {
    $disk = Storage::disk('local');
    $testFile = 'test_' . time() . '.txt';
    $disk->put($testFile, 'test');
    if ($disk->exists($testFile)) {
        $disk->delete($testFile);
        echo "   ✅ Local Storage: Writable\n";
        echo "      Path: " . storage_path('app') . "\n";
        $checks['storage'] = true;
    }
} catch (\Exception $e) {
    echo "   ❌ Local Storage: Failed\n";
    echo "      Error: " . $e->getMessage() . "\n";
    $checks['storage'] = false;
    $errors[] = "Storage not writable";
}
echo "\n";

// 7. Check Migrations
echo "7. Checking Database Tables...\n";
$tables = [
    'users',
    'tenants',
    'websites',
    'ti_jobs',
    'ti_page_briefs',
    'generated_contents',
    'pages',
    'page_content',
];

$missingTables = [];
foreach ($tables as $table) {
    if (Schema::hasTable($table)) {
        echo "   ✅ $table\n";
    } else {
        echo "   ❌ $table (missing)\n";
        $missingTables[] = $table;
    }
}

if (empty($missingTables)) {
    $checks['migrations'] = true;
} else {
    $checks['migrations'] = false;
    $errors[] = "Missing tables: " . implode(', ', $missingTables) . ". Run: php artisan migrate";
}
echo "\n";

// 8. Quick Smoke Test
echo "8. Running Smoke Test...\n";
try {
    // Test database query
    $userCount = DB::table('users')->count();
    echo "   ✅ Database Query: OK ($userCount users)\n";

    // Test model loading
    $websites = \App\Models\Website::count();
    echo "   ✅ Eloquent Models: OK ($websites websites)\n";

    // Test job creation (don't dispatch)
    $testJob = new \App\Jobs\GenerateContentJob('test-job-id', 1);
    echo "   ✅ Job Classes: OK\n";

    $checks['smoke_test'] = true;
} catch (\Exception $e) {
    echo "   ❌ Smoke Test Failed\n";
    echo "      Error: " . $e->getMessage() . "\n";
    $checks['smoke_test'] = false;
    $errors[] = "Smoke test failed: " . $e->getMessage();
}
echo "\n";

// Summary
echo "========================================\n";
echo "  SUMMARY\n";
echo "========================================\n\n";

$passCount = count(array_filter($checks));
$totalCount = count($checks);
$percentage = round(($passCount / $totalCount) * 100);

echo "Checks Passed: $passCount / $totalCount ($percentage%)\n\n";

if ($percentage >= 90) {
    echo "✅ System Status: READY FOR TESTING\n\n";
    echo "You can now run:\n";
    echo "  php artisan test\n";
    echo "  php artisan test --filter=E2EContentGeneration\n";
    echo "  php test_claude.php\n";
} elseif ($percentage >= 70) {
    echo "⚠️  System Status: PARTIALLY READY\n\n";
    echo "Some optional services are not available.\n";
    echo "Core functionality should work.\n\n";
} else {
    echo "❌ System Status: NOT READY\n\n";
    echo "Critical services are not configured.\n\n";
}

if (!empty($errors)) {
    echo "========================================\n";
    echo "  ERRORS TO FIX\n";
    echo "========================================\n\n";
    foreach ($errors as $i => $error) {
        echo ($i + 1) . ". $error\n";
    }
    echo "\n";
}

echo "========================================\n";
echo "  NEXT STEPS\n";
echo "========================================\n\n";

if (!$checks['anthropic']) {
    echo "1. Add ANTHROPIC_API_KEY to .env\n";
    echo "   Get key from: https://console.anthropic.com\n\n";
}

if (!$checks['dataforseo']) {
    echo "2. Add DataForSEO credentials to .env\n";
    echo "   DATAFORSEO_LOGIN=your_login\n";
    echo "   DATAFORSEO_PASSWORD=your_password\n\n";
}

if (!$checks['ti_service']) {
    echo "3. Start TI Service (FastAPI):\n";
    echo "   cd ti-service\n";
    echo "   ./venv/Scripts/python.exe -m uvicorn app.main:app --host 0.0.0.0 --port 8000\n\n";
}

if (!$checks['migrations']) {
    echo "4. Run database migrations:\n";
    echo "   php artisan migrate\n\n";
}

if ($queueConnection === 'database') {
    echo "5. Start queue worker (for async jobs):\n";
    echo "   php artisan queue:work --verbose\n\n";
}

// Exit code
exit($percentage >= 70 ? 0 : 1);
