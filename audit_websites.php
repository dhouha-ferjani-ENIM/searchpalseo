<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Website;
use App\Jobs\AuditWebsiteJob;
use Stancl\Tenancy\Database\Models\Tenant;

$tenant = Tenant::first();
tenancy()->initialize($tenant);

$websites = Website::all();

echo "Found " . $websites->count() . " websites to audit:\n\n";

// Only audit the latest 3 websites
$websites = $websites->sortByDesc('id')->take(3);

foreach ($websites as $website) {
    echo "Dispatching audit for: {$website->name} (ID: {$website->id})\n";
    AuditWebsiteJob::dispatch($website);
}

echo "\nAudits dispatched! Run queue worker to process:\n";
echo "php artisan queue:work\n";
