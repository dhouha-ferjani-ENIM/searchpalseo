<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Website;
use App\Models\TIJob;
use App\Models\User;
use Stancl\Tenancy\Database\Models\Tenant;

$tenant = Tenant::first();
tenancy()->initialize($tenant);

$website = Website::where('name', 'Digital Marketing Blog')->first();
$user = User::first();

if (!$website) {
    echo "Error: Digital Marketing Blog website not found!\n";
    exit(1);
}

if (!$user) {
    echo "Error: No user found!\n";
    exit(1);
}

$job = TIJob::create([
    'website_id' => $website->id,
    'user_id' => $user->id,
    'mode' => 'GREENFIELD',
    'seed_text' => 'digital marketing strategies for 2025',
    'locale' => 'en',
    'geo' => 'US',
    'max_queries' => 50,
    'min_cluster_size' => 5,
    'status' => 'QUEUED',
    'estimated_cost' => 2.50,
]);

echo "✅ TI Job Created!\n\n";
echo "Job ID: {$job->id}\n";
echo "Website: {$website->name}\n";
echo "Mode: {$job->mode}\n";
echo "Seed Text: {$job->seed_text}\n";
echo "Status: {$job->status}\n\n";

echo "Now triggering the TI Service...\n";

// Call TI Service
$tiService = app(\App\Services\TopicalIntelligence\TIClient::class);

try {
    $payload = [
        'jobId' => $job->id,
        'mode' => $job->mode,
        'seed' => [
            'text' => $job->seed_text,
            'locale' => $job->locale ?: 'en-US',
            'geo' => $job->geo ?: 'United States',
        ],
        'options' => [
            'sources' => ['paa', 'related', 'autocomplete'],
            'paaDepth' => 1,
            'cluster' => [
                'minClusterSize' => 5,
            ],
        ],
        'callbackUrl' => config('app.url') . '/api/webhooks/ti-job-update',
        'metadata' => [
            'website_id' => $website->id,
            'user_id' => $user->id,
        ],
    ];

    $response = $tiService->createJob($payload);
    echo "✅ TI Service Response:\n" . json_encode($response, JSON_PRETTY_PRINT) . "\n\n";
    echo "Job has been submitted to TI service.\n";
    echo "Monitor progress in Filament admin or check logs.\n";
} catch (\Exception $e) {
    echo "❌ Error calling TI Service: " . $e->getMessage() . "\n";
    echo "Make sure ti-service is running on port 8000\n";
}
