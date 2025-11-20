<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

if (!$tenant) {
    echo "NO TENANT FOUND\n";
    exit(1);
}

$tenant->run(function() {
    echo "=== PAGES TABLE DATA ===\n";
    $page = DB::table('pages')->first();
    if ($page) {
        print_r($page);
    } else {
        echo "NO DATA IN PAGES TABLE\n";
    }

    echo "\n=== PAGE_CONTENT TABLE DATA ===\n";
    $content = DB::table('page_content')->first();
    if ($content) {
        print_r($content);
    } else {
        echo "NO DATA IN PAGE_CONTENT TABLE\n";
    }
});
