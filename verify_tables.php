<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

$tenant->run(function() {
    echo "Schema::hasTable('pages'): " . (Schema::hasTable('pages') ? 'true' : 'false') . "\n";
    echo "Schema::hasTable('page_content'): " . (Schema::hasTable('page_content') ? 'true' : 'false') . "\n";
    echo "DB::table('pages')->count(): " . DB::table('pages')->count() . "\n";
    echo "DB::table('page_content')->count(): " . DB::table('page_content')->count() . "\n";
});
