<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$jobUuid = trim(file_get_contents('last_job_uuid.txt'));

echo "=== Downloading Artifacts for Job: $jobUuid ===\n\n";

try {
    $job = \App\Models\TIJob::where('id', $jobUuid)->first();

    if (!$job || !$job->artifacts) {
        echo "❌ No artifacts found\n";
        exit(1);
    }

    $artifactsDir = "downloaded_artifacts/$jobUuid";
    if (!is_dir($artifactsDir)) {
        mkdir($artifactsDir, 0755, true);
    }

    foreach (['clustersJsonUrl', 'iaJsonUrl', 'pagespecsJsonlUrl'] as $key) {
        if (isset($job->artifacts[$key])) {
            $url = $job->artifacts[$key];
            $filename = basename(parse_url($url, PHP_URL_PATH));

            echo "Downloading $filename...\n";

            $content = file_get_contents($url);
            if ($content === false) {
                echo "  ❌ Failed to download\n";
                continue;
            }

            $filepath = "$artifactsDir/$filename";
            file_put_contents($filepath, $content);
            echo "  ✅ Saved to $filepath (" . strlen($content) . " bytes)\n";
        }
    }

    echo "\n✅ All artifacts downloaded to: $artifactsDir/\n";

} catch (\Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
