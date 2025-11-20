<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

$tenant->run(function() {
    $analysis = App\Models\KeywordAnalysis::find(6);

    if (!$analysis) {
        echo "No analysis found\n";
        return;
    }

    $recs = $analysis->contentRecommendations;

    echo "=== MILESTONE 5 VERIFICATION ===\n\n";
    echo "Analysis ID: {$analysis->id}\n";
    echo "Keyword: {$analysis->keyword}\n";
    echo "AI Cost: \${$analysis->ai_cost}\n";
    echo "Total Cost: \${$analysis->total_cost}\n";
    echo "Recommendations: {$recs->count()}\n\n";

    echo "=== RECOMMENDATIONS BREAKDOWN ===\n";
    foreach ($recs as $rec) {
        echo "- {$rec->type}: {$rec->title}\n";
        echo "  Priority: {$rec->priority} | Impact: {$rec->impact_score}/100\n";
        echo "  Action: " . substr($rec->suggested_action, 0, 60) . "...\n\n";
    }
});
