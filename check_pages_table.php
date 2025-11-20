<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tenant = Stancl\Tenancy\Database\Models\Tenant::first();

$tenant->run(function() {
    $result = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name='pages'");
    if (!empty($result)) {
        echo $result[0]->sql . "\n\n";
    } else {
        echo "pages table not found\n";
    }

    $result2 = DB::select("SELECT sql FROM sqlite_master WHERE type='table' AND name='page_content'");
    if (!empty($result2)) {
        echo $result2[0]->sql . "\n";
    } else {
        echo "page_content table not found\n";
    }
});
