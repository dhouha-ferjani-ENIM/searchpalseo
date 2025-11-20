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
    echo "=== RECORD COUNTS ===\n";

    try {
        $count = DB::table('websites')->count();
        echo "DB::table('websites')->count(): " . $count . "\n";
    } catch (Exception $e) {
        echo "DB::table('websites')->count(): ERROR - " . $e->getMessage() . "\n";
    }

    try {
        $count = DB::table('seo_issues')->count();
        echo "DB::table('seo_issues')->count(): " . $count . "\n";
    } catch (Exception $e) {
        echo "DB::table('seo_issues')->count(): ERROR - " . $e->getMessage() . "\n";
    }
});
