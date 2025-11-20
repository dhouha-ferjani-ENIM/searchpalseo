<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing DataForSEO API Connection (FIXED) ===\n\n";

try {
    // Make raw HTTP request to bypass broken PHP code
    $login = config('services.dataforseo.login');
    $password = config('services.dataforseo.password');

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, 'https://api.dataforseo.com/v3/appendix/user_data');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, "$login:$password");
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        throw new Exception("HTTP Error: $httpCode");
    }

    $data = json_decode($response, true);

    // Use CORRECT path with [0] index
    $money = $data['tasks'][0]['result'][0]['money'] ?? [];

    echo "✅ API Connection: SUCCESS\n";
    echo "✅ Account: $login\n\n";

    echo "=== DataForSEO Account Balance (CORRECT) ===\n";
    echo "Total Credits Purchased: $" . number_format($money['total'] ?? 0, 2) . " USD\n";
    echo "Current Balance: $" . number_format($money['balance'] ?? 0, 4) . " USD\n";
    echo "Credits Used: $" . number_format(($money['total'] ?? 0) - ($money['balance'] ?? 0), 4) . " USD\n";
    echo "Daily Limit: " . ($money['limits']['day']['total'] ?? 'N/A') . " calls\n\n";

    $balance = $money['balance'] ?? 0;

    if ($balance > 0) {
        echo "✅ CREDITS AVAILABLE - Ready for testing!\n";
        echo "   Estimated tests possible: ~" . floor($balance / 0.024) . " full tests\n\n";
    } else {
        echo "❌ NO CREDITS - Cannot proceed with testing\n\n";
    }

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
