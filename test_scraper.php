<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$scraper = new \App\Services\Scraper\ContentScraperService();

echo "=== TEST 1: example.com ===\n";
$result = $scraper->scrape('https://example.com');
echo "Success: " . ($result['success'] ? 'YES' : 'NO') . "\n";
echo "H1: " . ($result['data']['h1'] ?? 'null') . "\n";
echo "Word count: " . ($result['data']['word_count'] ?? 0) . "\n";
echo "Title: " . ($result['data']['title'] ?? 'null') . "\n\n";

echo "=== TEST 2: Invalid domain ===\n";
$result2 = $scraper->scrape('https://this-does-not-exist-99999.com');
echo "Success: " . ($result2['success'] ? 'YES' : 'NO') . "\n";
echo "Error: " . ($result2['error'] ?? 'none') . "\n";
