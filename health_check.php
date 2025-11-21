<?php
/**
 * Complete Infrastructure Health Check
 * Audits all required services before testing
 */

echo "========================================\n";
echo "SearchPal Infrastructure Health Check\n";
echo "========================================\n\n";

$services = [];
$allHealthy = true;

// 1. Check Laravel (SQLite)
echo "[1/8] Laravel Application...\n";
try {
    $db = new PDO('sqlite:' . __DIR__ . '/database/database.sqlite');
    $result = $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table'")->fetchColumn();
    $services['Laravel DB (SQLite)'] = ['status' => 'OK', 'details' => "$result tables"];
    echo "  ✓ SQLite database: $result tables\n";
} catch (Exception $e) {
    $services['Laravel DB (SQLite)'] = ['status' => 'FAIL', 'details' => $e->getMessage()];
    echo "  ✗ SQLite: " . $e->getMessage() . "\n";
    $allHealthy = false;
}

// 2. Check Laravel HTTP
echo "\n[2/8] Laravel HTTP Server...\n";
$ch = curl_init('http://localhost:8001');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
curl_setopt($ch, CURLOPT_NOBODY, true);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode > 0 && $httpCode < 500) {
    $services['Laravel HTTP'] = ['status' => 'OK', 'details' => "http://localhost:8001 → $httpCode"];
    echo "  ✓ Laravel responding on port 8001\n";
} else {
    $services['Laravel HTTP'] = ['status' => 'FAIL', 'details' => 'Not responding'];
    echo "  ✗ Laravel not responding on port 8001\n";
    $allHealthy = false;
}

// 3. Check Redis
echo "\n[3/8] Redis Cache/Queue...\n";
try {
    $redis = new Redis();
    $connected = @$redis->connect('127.0.0.1', 6379, 2);
    if ($connected) {
        $redis->ping();
        $keyCount = $redis->dbSize();
        $services['Redis'] = ['status' => 'OK', 'details' => "$keyCount keys"];
        echo "  ✓ Redis: $keyCount keys\n";
    } else {
        throw new Exception("Connection failed");
    }
} catch (Exception $e) {
    $services['Redis'] = ['status' => 'FAIL', 'details' => $e->getMessage()];
    echo "  ✗ Redis: " . $e->getMessage() . "\n";
    $allHealthy = false;
}

// 4. Check Laravel Queue Worker
echo "\n[4/8] Laravel Queue Worker...\n";
exec('wmic process where "CommandLine like \'%queue:work%\'" get ProcessId 2>nul', $output, $return);
if (count($output) > 1) {
    $services['Laravel Queue Worker'] = ['status' => 'OK', 'details' => 'Running'];
    echo "  ✓ Queue worker is running\n";
} else {
    $services['Laravel Queue Worker'] = ['status' => 'FAIL', 'details' => 'Not running'];
    echo "  ✗ Queue worker NOT running\n";
    $allHealthy = false;
}

// 5. Check TI Service (FastAPI)
echo "\n[5/8] TI Service API...\n";
$ch = curl_init('http://localhost:8000/health');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $data = json_decode($result, true);
    $services['TI Service'] = ['status' => 'OK', 'details' => 'http://localhost:8000'];
    echo "  ✓ TI Service API responding\n";
} else {
    $services['TI Service'] = ['status' => 'FAIL', 'details' => "HTTP $httpCode"];
    echo "  ✗ TI Service not responding\n";
    $allHealthy = false;
}

// 6. Check Celery Worker
echo "\n[6/8] Celery Worker...\n";
exec('wmic process where "CommandLine like \'%celery%worker%\'" get ProcessId 2>nul', $output, $return);
if (count($output) > 1) {
    $services['Celery Worker'] = ['status' => 'OK', 'details' => 'Running'];
    echo "  ✓ Celery worker is running\n";
} else {
    $services['Celery Worker'] = ['status' => 'FAIL', 'details' => 'Not running'];
    echo "  ✗ Celery worker NOT running\n";
    $allHealthy = false;
}

// 7. Check MinIO Storage
echo "\n[7/8] MinIO Object Storage...\n";
$ch = curl_init('http://localhost:9000/minio/health/live');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $services['MinIO'] = ['status' => 'OK', 'details' => 'http://localhost:9000'];
    echo "  ✓ MinIO storage available\n";
    echo "  ✓ MinIO Console: http://localhost:9001\n";
} else {
    $services['MinIO'] = ['status' => 'FAIL', 'details' => 'Not responding'];
    echo "  ✗ MinIO NOT running on port 9000\n";
    $allHealthy = false;
}

// 8. Check DataForSEO API (optional - may cost credits)
echo "\n[8/8] External APIs...\n";
$dataforseoLogin = getenv('DATAFORSEO_LOGIN') ?: 'admin@otospex.com';
$dataforseoPassword = getenv('DATAFORSEO_PASSWORD') ?: 'a4837a8fce96df09';

if ($dataforseoLogin && $dataforseoPassword) {
    $services['DataForSEO'] = ['status' => 'CONFIGURED', 'details' => 'Credentials set'];
    echo "  ✓ DataForSEO API credentials configured\n";
} else {
    $services['DataForSEO'] = ['status' => 'WARN', 'details' => 'Not configured'];
    echo "  ⚠ DataForSEO API not configured\n";
}

// OpenAI API
$openaiKey = getenv('OPENAI_API_KEY');
if ($openaiKey && strlen($openaiKey) > 20) {
    $services['OpenAI'] = ['status' => 'CONFIGURED', 'details' => 'API key set'];
    echo "  ✓ OpenAI API key configured\n";
} else {
    $services['OpenAI'] = ['status' => 'WARN', 'details' => 'Not configured'];
    echo "  ⚠ OpenAI API key not configured\n";
}

// Summary
echo "\n========================================\n";
echo "SUMMARY\n";
echo "========================================\n";

$okCount = 0;
$failCount = 0;
$warnCount = 0;

foreach ($services as $name => $info) {
    $status = $info['status'];
    $symbol = $status === 'OK' || $status === 'CONFIGURED' ? '✓' : ($status === 'WARN' ? '⚠' : '✗');
    echo sprintf("%-25s [%s] %s\n", $name, $status, $info['details']);

    if ($status === 'OK' || $status === 'CONFIGURED') $okCount++;
    elseif ($status === 'WARN') $warnCount++;
    else $failCount++;
}

echo "\nStatus: $okCount OK, $warnCount WARNINGS, $failCount FAILED\n";

if ($allHealthy) {
    echo "\n✓ ALL CRITICAL SERVICES ARE HEALTHY\n";
    echo "✓ System is ready for testing\n";
    exit(0);
} else {
    echo "\n✗ SOME CRITICAL SERVICES ARE DOWN\n";
    echo "✗ Please start missing services before testing\n";
    exit(1);
}
