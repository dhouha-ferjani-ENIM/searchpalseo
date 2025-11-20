<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$jobUuid = trim(file_get_contents('last_job_uuid.txt'));

echo "=== Monitoring Job: $jobUuid ===\n";
echo "Press Ctrl+C to stop monitoring\n\n";

$maxWait = 600; // 10 minutes
$startTime = time();
$lastStatus = null;

while (true) {
    try {
        $job = \App\Models\TIJob::where('id', $jobUuid)->first();

        if (!$job) {
            echo "❌ Job not found\n";
            exit(1);
        }

        $elapsed = time() - $startTime;
        $status = $job->status;

        // Only print when status changes or every 5 seconds
        if ($status !== $lastStatus || $elapsed % 5 === 0) {
            echo sprintf(
                "[%s] Status: %-12s | Elapsed: %3ds\n",
                date('H:i:s'),
                $status,
                $elapsed
            );
            $lastStatus = $status;
        }

        if ($status === 'COMPLETE') {
            echo "\n✅ JOB COMPLETED SUCCESSFULLY!\n\n";
            echo "Results:\n";
            echo "- Total queries collected: " . ($job->summary['total_queries'] ?? 'unknown') . "\n";
            echo "- Number of clusters: " . ($job->summary['clusters'] ?? 'unknown') . "\n";
            echo "- Pages new: " . ($job->summary['pagesNew'] ?? 'unknown') . "\n";
            echo "- Pages rewrite: " . ($job->summary['pagesRewrite'] ?? 'unknown') . "\n";
            echo "- Actual cost: $" . number_format($job->actual_cost, 4) . "\n";
            echo "- Tokens used: " . number_format($job->tokens_used ?? 0) . "\n";
            echo "- DataForSEO credits: " . number_format($job->dataforseo_credits_used ?? 0) . "\n";
            echo "\nArtifacts:\n";
            if ($job->artifacts) {
                foreach ($job->artifacts as $key => $value) {
                    echo "- $key: $value\n";
                }
            }
            break;
        }

        if ($status === 'FAILED') {
            echo "\n❌ JOB FAILED!\n";
            echo "Error: " . ($job->error ?? 'Unknown error') . "\n";
            exit(1);
        }

        if ($elapsed > $maxWait) {
            echo "\n⏱️ TIMEOUT (10 minutes)\n";
            echo "Final status: {$status}\n";
            echo "Job may still be processing.\n";
            exit(1);
        }

        sleep(2);

    } catch (\Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
