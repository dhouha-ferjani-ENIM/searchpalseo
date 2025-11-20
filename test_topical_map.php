<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Creating Topical Map Test Job ===\n\n";

try {
    $orchestrator = app(\App\Services\TopicalIntelligence\JobOrchestrator::class);

    echo "Test Parameters:\n";
    echo "- Seed keyword: marketing digital Tunisie\n";
    echo "- Locale: fr-FR\n";
    echo "- Geo: Tunisia\n";
    echo "- PAA Depth: 2\n";
    echo "- Sources: paa, related, autocomplete\n\n";

    $startTime = microtime(true);

    $job = $orchestrator->createGreenfieldJob(
        seedKeyword: 'marketing digital Tunisie',
        locale: 'fr-FR',
        geo: 'Tunisia',
        options: [
            'sources' => ['paa', 'related', 'autocomplete'],
            'paaDepth' => 2
        ]
    );

    $elapsed = round(microtime(true) - $startTime, 2);

    echo "✅ Job created successfully in {$elapsed}s!\n\n";
    echo "Job ID: " . $job->id . "\n";
    echo "Job UUID: " . $job->id . "\n";
    echo "Status: " . $job->status . "\n";
    echo "Estimated Cost: $" . number_format($job->estimated_cost, 4) . "\n\n";

    echo "📊 Monitor at: http://localhost:8001/app/ti-jobs/{$job->id}\n\n";

    // Save job UUID to file for monitoring script
    file_put_contents('last_job_uuid.txt', $job->id);
    echo "Job UUID saved to: last_job_uuid.txt\n";

} catch (\Exception $e) {
    echo "❌ Error creating job:\n";
    echo "Message: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . ":" . $e->getLine() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}
