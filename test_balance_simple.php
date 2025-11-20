<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;

echo "=== DataForSEO Balance Check (Direct API Call) ===\n\n";

try {
    $login = config('services.dataforseo.login');
    $password = config('services.dataforseo.password');

    echo "Account: $login\n";
    echo "Calling API...\n\n";

    $response = Http::withOptions(['verify' => false]) // Skip SSL verification in dev
        ->withBasicAuth($login, $password)
        ->get('https://api.dataforseo.com/v3/appendix/user_data');

    if (!$response->successful()) {
        throw new Exception("API Error: " . $response->status());
    }

    $data = $response->json();

    // FIX: Add [0] index to access result array element
    $money = $data['tasks'][0]['result'][0]['money'] ?? null;

    if (!$money) {
        echo "❌ Could not parse money data\n";
        echo "Response structure:\n";
        print_r($data['tasks'][0]['result']);
        exit(1);
    }

    echo "✅ API Response Received\n\n";

    echo "=== ACCOUNT BALANCE ===\n";
    echo "Total Purchased: $" . number_format($money['total'], 2) . " USD\n";
    echo "Current Balance: $" . number_format($money['balance'], 4) . " USD\n";
    echo "Credits Used:    $" . number_format($money['total'] - $money['balance'], 4) . " USD\n";
    echo "Daily Limit:     " . number_format($money['limits']['day']['total']) . " calls/day\n\n";

    if ($money['balance'] > 0) {
        $estimatedTests = floor($money['balance'] / 0.024);
        echo "✅ STATUS: READY FOR TESTING\n";
        echo "   Estimated full tests: ~{$estimatedTests}\n";
        echo "   Cost per test: ~$0.024\n\n";
        echo "🚀 You can now proceed with Step 2!\n";
    } else {
        echo "❌ STATUS: NO CREDITS\n";
        echo "   Add credits at: https://app.dataforseo.com\n";
    }

} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
