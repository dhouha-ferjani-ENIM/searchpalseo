<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\GeneratedContent;

echo "=== EXPORT FUNCTIONALITY TEST ===\n\n";

// Initialize tenant context
$tenants = \Stancl\Tenancy\Database\Models\Tenant::all();
if ($tenants->count() > 0) {
    $tenant = $tenants->first();
    echo "Using tenant: {$tenant->id}\n\n";
    tenancy()->initialize($tenant);
}

// Get a test record
$content = GeneratedContent::latest()->first();

if (!$content) {
    echo "❌ No generated content found. Create some content first.\n";
    exit(1);
}

echo "Testing with content:\n";
echo "  ID: {$content->id}\n";
echo "  Slug: {$content->slug}\n";
echo "  Title: {$content->title}\n\n";

// Test HTML export
echo "=== TEST 1: HTML Export ===\n";
try {
    $filename = $content->slug . '.html';
    $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$content->meta_title}</title>
    <meta name="description" content="{$content->meta_description}">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            color: #333;
        }
        h1 { color: #1a202c; font-size: 2.5rem; margin-bottom: 1rem; }
        h2 { color: #2d3748; font-size: 2rem; margin-top: 2rem; }
        h3 { color: #4a5568; font-size: 1.5rem; margin-top: 1.5rem; }
        p { margin-bottom: 1rem; }
        ul, ol { margin-bottom: 1rem; padding-left: 2rem; }
        code { background: #f7fafc; padding: 0.2rem 0.4rem; border-radius: 3px; }
        pre { background: #f7fafc; padding: 1rem; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    {$content->content}
</body>
</html>
HTML;

    $path = 'exports/' . $filename;

    // Create file
    Storage::disk('local')->put($path, $html);
    echo "✓ File created with Storage::put()\n";

    // Get full path using Storage::path()
    $fullPath = Storage::disk('local')->path($path);
    echo "✓ Full path: {$fullPath}\n";

    // Check if file exists
    if (file_exists($fullPath)) {
        echo "✓ File exists at: {$fullPath}\n";
        $size = filesize($fullPath);
        echo "✓ File size: " . number_format($size) . " bytes\n";
        echo "✅ HTML Export: SUCCESS\n\n";
    } else {
        echo "❌ File does NOT exist at: {$fullPath}\n";
        echo "❌ HTML Export: FAILED\n\n";
    }

} catch (\Exception $e) {
    echo "❌ HTML Export Error: " . $e->getMessage() . "\n\n";
}

// Test Markdown export
echo "=== TEST 2: Markdown Export ===\n";
try {
    $filename = $content->slug . '.md';
    $markdown = <<<MD
---
title: {$content->title}
slug: {$content->slug}
meta_title: {$content->meta_title}
meta_description: {$content->meta_description}
primary_keyword: {$content->primary_keyword}
word_count: {$content->word_count}
---

{$content->content}
MD;

    $path = 'exports/' . $filename;

    // Create file
    Storage::disk('local')->put($path, $markdown);
    echo "✓ File created with Storage::put()\n";

    // Get full path using Storage::path()
    $fullPath = Storage::disk('local')->path($path);
    echo "✓ Full path: {$fullPath}\n";

    // Check if file exists
    if (file_exists($fullPath)) {
        echo "✓ File exists at: {$fullPath}\n";
        $size = filesize($fullPath);
        echo "✓ File size: " . number_format($size) . " bytes\n";
        echo "✅ Markdown Export: SUCCESS\n\n";
    } else {
        echo "❌ File does NOT exist at: {$fullPath}\n";
        echo "❌ Markdown Export: FAILED\n\n";
    }

} catch (\Exception $e) {
    echo "❌ Markdown Export Error: " . $e->getMessage() . "\n\n";
}

// Test that response()->download() would work
echo "=== TEST 3: Download Path Verification ===\n";
$htmlPath = 'exports/' . $content->slug . '.html';
$mdPath = 'exports/' . $content->slug . '.md';

$htmlFullPath = Storage::disk('local')->path($htmlPath);
$mdFullPath = Storage::disk('local')->path($mdPath);

echo "HTML download path: {$htmlFullPath}\n";
echo "  - Exists: " . (file_exists($htmlFullPath) ? "✅ YES" : "❌ NO") . "\n";

echo "Markdown download path: {$mdFullPath}\n";
echo "  - Exists: " . (file_exists($mdFullPath) ? "✅ YES" : "❌ NO") . "\n\n";

echo "=== TEST COMPLETE ===\n";
echo "\nNext step: Test in browser by clicking Export buttons\n";
