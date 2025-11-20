<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Page;
use App\Models\PageContent;
use App\Models\Website;

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "NO TENANT FOUND\n";
    exit(1);
}

$tenant->run(function() {
    echo "=== TESTING PAGE MODEL ===\n\n";

    // Test Page model
    $page = Page::first();
    if ($page) {
        echo "✅ Page model works\n";
        echo "   ID: {$page->id}\n";
        echo "   URL: {$page->url}\n";
        echo "   Title: {$page->title}\n";
        echo "   Word count: {$page->word_count}\n\n";

        // Test relationship to content
        $content = $page->content;
        if ($content) {
            echo "✅ Page->content relationship works\n";
            echo "   Content ID: {$content->id}\n";
            echo "   Has raw_html: " . (!empty($content->raw_html) ? 'YES' : 'NO') . "\n\n";
        } else {
            echo "❌ Page->content relationship failed\n\n";
        }

        // Test relationship to website
        $website = $page->website;
        if ($website) {
            echo "✅ Page->website relationship works\n";
            echo "   Website ID: {$website->id}\n";
            echo "   Website name: {$website->name}\n\n";
        } else {
            echo "❌ Page->website relationship failed\n\n";
        }
    } else {
        echo "❌ No pages found\n\n";
    }

    // Test Website->pages relationship
    $website = Website::find(17);
    if ($website) {
        echo "✅ Website model found (ID: 17)\n";
        $pages = $website->pages;
        echo "   Total pages: {$pages->count()}\n\n";

        if ($pages->count() > 0) {
            echo "✅ Website->pages relationship works\n";
        } else {
            echo "⚠️  Website has no pages\n";
        }
    } else {
        echo "❌ Website 17 not found\n";
    }

    echo "\n=== MODEL VERIFICATION COMPLETE ===\n";
});
