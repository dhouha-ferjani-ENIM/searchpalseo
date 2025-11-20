<?php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\Facade;
use App\Services\DataForSEO\DataForSEOClient;

// Bootstrap Laravel
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    echo "=== Testing DataForSEO API Connection ===\n";

    $client = new DataForSEOClient();

    echo "✅ Client initialized successfully\n";
    echo "\nChecking account balance...\n";

    $balance = $client->checkBalance();

    echo "\n=== DataForSEO Account Balance ===\n";
    echo "Balance: $" . number_format($balance['balance'], 2) . " " . $balance['currency'] . "\n";
    echo "Limit: $" . number_format($balance['limit'], 2) . "\n";
    echo "Available: $" . number_format($balance['balance'] - $balance['limit'], 2) . "\n";

    echo "\n✅ DataForSEO API is WORKING\n";

} catch (Exception $e) {
    echo "\n❌ ERROR: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . "\n";
    echo "Line: " . $e->getLine() . "\n";
    exit(1);
}
