<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Website;
use App\Models\SeoIssue;
use App\Services\SeoScoreCalculator;
use Stancl\Tenancy\Database\Models\Tenant;

$tenant = Tenant::first();
tenancy()->initialize($tenant);

$calculator = new SeoScoreCalculator();

$websites = Website::orderBy('id', 'desc')->take(3)->get();

echo "=== AUDIT RESULTS ===\n\n";

foreach ($websites as $website) {
    echo "Website: {$website->name}\n";
    echo "URL: {$website->url}\n";

    $issuesCount = SeoIssue::where('website_id', $website->id)->where('status', 'open')->count();
    echo "Open Issues: $issuesCount\n";

    if ($issuesCount > 0) {
        $scoreData = $calculator->calculateScore($website);
        echo "SEO Score: {$scoreData['total']}/100 (Grade: {$scoreData['grade']})\n";
        echo "  - Technical: {$scoreData['breakdown']['technical']}/40\n";
        echo "  - Content: {$scoreData['breakdown']['content']}/30\n";
        echo "  - Optimization: {$scoreData['breakdown']['optimization']}/30\n";

        echo "\nIssue Breakdown:\n";
        $severityCount = SeoIssue::where('website_id', $website->id)
            ->where('status', 'open')
            ->selectRaw('severity, COUNT(*) as count')
            ->groupBy('severity')
            ->pluck('count', 'severity');

        foreach (['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $key => $label) {
            $count = $severityCount[$key] ?? 0;
            if ($count > 0) {
                echo "  - $label: $count\n";
            }
        }
    } else {
        echo "No issues found!\n";
    }

    echo "\n" . str_repeat("-", 60) . "\n\n";
}
