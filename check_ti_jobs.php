<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=== TI Jobs Sample Data ===" . PHP_EOL;

$job = \App\Models\TIJob::first();
if ($job) {
    echo "ID: " . $job->id . PHP_EOL;
    echo "Seed Text: " . $job->seed_text . PHP_EOL;
    echo "Status: " . $job->status . PHP_EOL;
    echo "Created: " . $job->created_at . PHP_EOL;
} else {
    echo "No TI jobs found" . PHP_EOL;
}

echo PHP_EOL . "Total TI Jobs: " . \App\Models\TIJob::count() . PHP_EOL;
