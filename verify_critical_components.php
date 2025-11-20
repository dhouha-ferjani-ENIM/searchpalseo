<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== CRITICAL COMPONENT VERIFICATION ===\n\n";

// Get first tenant
$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "❌ No tenant found\n";
    exit(1);
}

echo "Verifying tenant: {$tenant->id}\n\n";

$tenant->run(function() {

    // 1. Check database tables
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "1. DATABASE TABLES VERIFICATION\n";
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

    $requiredTables = ['pages', 'page_content', 'audits', 'audit_issues'];

    foreach ($requiredTables as $table) {
        $exists = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name=?", [$table]);

        if (!empty($exists)) {
            $count = DB::table($table)->count();
            echo "✅ {$table}: EXISTS ({$count} records)\n";

            // Get schema
            $schema = DB::select("PRAGMA table_info({$table})");
            echo "   Columns: ";
            $cols = array_map(fn($c) => $c->name, $schema);
            echo implode(', ', $cols) . "\n\n";
        } else {
            echo "❌ {$table}: NOT FOUND\n\n";
        }
    }

    // Check for seo_issues as potential alternative
    $seoIssuesExists = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name='seo_issues'");
    if (!empty($seoIssuesExists)) {
        $count = DB::table('seo_issues')->count();
        echo "ℹ️  seo_issues: EXISTS ({$count} records) - potential alternative to audit_issues\n";
        $schema = DB::select("PRAGMA table_info(seo_issues)");
        echo "   Columns: ";
        $cols = array_map(fn($c) => $c->name, $schema);
        echo implode(', ', $cols) . "\n\n";
    }
});

// 2. Check for WebsiteCrawler service
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "2. WEBSITECRAWLER SERVICE VERIFICATION\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$crawlerPath = __DIR__ . '/app/Services/Crawler/WebsiteCrawler.php';
if (file_exists($crawlerPath)) {
    echo "✅ WebsiteCrawler service: EXISTS\n";
    echo "   Location: {$crawlerPath}\n";
} else {
    echo "❌ WebsiteCrawler service: NOT FOUND\n";
    echo "   Expected location: {$crawlerPath}\n";

    // Check for WebsiteAuditor as alternative
    $auditorPath = __DIR__ . '/app/Services/Audit/WebsiteAuditor.php';
    if (file_exists($auditorPath)) {
        echo "ℹ️  WebsiteAuditor service: EXISTS (may include crawler functionality)\n";
        echo "   Location: {$auditorPath}\n";
    }
}

// 3. Check for SitemapParser service
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "3. SITEMAPPARSER SERVICE VERIFICATION\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$parserPaths = [
    __DIR__ . '/app/Services/Crawler/SitemapParser.php',
    __DIR__ . '/app/Services/Sitemap/SitemapParser.php',
    __DIR__ . '/app/Services/SitemapParser.php',
];

$found = false;
foreach ($parserPaths as $path) {
    if (file_exists($path)) {
        echo "✅ SitemapParser service: EXISTS\n";
        echo "   Location: {$path}\n";
        $found = true;
        break;
    }
}

if (!$found) {
    echo "❌ SitemapParser service: NOT FOUND\n";
    echo "   Checked locations:\n";
    foreach ($parserPaths as $path) {
        echo "   - {$path}\n";
    }
}

// 4. Check OpenAI integration
echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "4. OPENAI INTEGRATION VERIFICATION\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

$apiKey = config('services.openai.api_key');
if (empty($apiKey)) {
    echo "❌ OpenAI API key: NOT CONFIGURED\n";
    echo "   Set OPENAI_API_KEY in .env file\n";
} else {
    echo "✅ OpenAI API key: CONFIGURED\n";
    echo "   Key: " . substr($apiKey, 0, 20) . "..." . substr($apiKey, -10) . "\n";
}

// Check if ContentRecommendationGenerator exists
$generatorPath = __DIR__ . '/app/Services/AI/ContentRecommendationGenerator.php';
if (file_exists($generatorPath)) {
    echo "✅ ContentRecommendationGenerator: EXISTS\n";
    echo "   Location: {$generatorPath}\n";

    // Test if it uses OpenAI
    $content = file_get_contents($generatorPath);
    if (strpos($content, 'OpenAI\\Client') !== false) {
        echo "✅ Uses OpenAI\\Client: YES\n";
    } else {
        echo "⚠️  Uses OpenAI\\Client: NO (may be using different implementation)\n";
    }
} else {
    echo "❌ ContentRecommendationGenerator: NOT FOUND\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "VERIFICATION SUMMARY\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

echo "Run the following commands for functional testing:\n\n";
echo "1. Test OpenAI Integration:\n";
echo "   php test_ai_recommendations.php\n\n";
echo "2. Verify Milestone 5 (AI Recommendations):\n";
echo "   php verify_milestone5.php\n\n";
