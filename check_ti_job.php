<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Initialize tenancy
tenancy()->initialize(\Stancl\Tenancy\Database\Models\Tenant::first());

// Get latest job
$job = \App\Models\TIJob::latest()->first();

if (!$job) {
    echo 'No job found' . PHP_EOL;
    exit(1);
}

echo 'Status: ' . $job->status . PHP_EOL;

if ($job->completed_at && $job->queued_at) {
    echo 'Processing time: ' . $job->completed_at->diffInSeconds($job->queued_at) . 's' . PHP_EOL;
} else {
    echo 'Processing time: still running' . PHP_EOL;
}

if ($job->status === 'FAILED' && $job->error) {
    echo 'Error: ' . $job->error . PHP_EOL;
}
