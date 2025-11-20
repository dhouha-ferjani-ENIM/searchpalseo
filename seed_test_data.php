<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Tenant;

echo "=== SearchPal Test Data Seeder ===" . PHP_EOL . PHP_EOL;

// Get first tenant
$tenant = Tenant::first();

if (!$tenant) {
    echo "❌ No tenant found. Creating test tenant..." . PHP_EOL;
    $tenant = Tenant::create([
        'id' => 'test',
        'data' => [
            'company_name' => 'Test Company',
        ],
    ]);
    echo "✅ Created tenant: {$tenant->id}" . PHP_EOL . PHP_EOL;
}

echo "✅ Using tenant: {$tenant->id}" . PHP_EOL . PHP_EOL;

// Run within tenant context
$tenant->run(function () {
    // Run the seeder
    Artisan::call('db:seed', [
        '--class' => 'GeneratedContentTestSeeder',
        '--force' => true,
    ]);

    echo Artisan::output();
});

echo PHP_EOL . "=== Verifying Data ===" . PHP_EOL . PHP_EOL;

// Verify data was created
$tenant->run(function () {
    $pbCount = \App\Models\TIPageBrief::count();
    $gcCount = \App\Models\GeneratedContent::count();

    echo "📊 Page Briefs Created: {$pbCount}" . PHP_EOL;
    echo "📊 Generated Contents Created: {$gcCount}" . PHP_EOL . PHP_EOL;

    if ($gcCount > 0) {
        echo "📝 Sample Content:" . PHP_EOL;
        $content = \App\Models\GeneratedContent::first();
        echo "   - Title: {$content->title}" . PHP_EOL;
        echo "   - Slug: {$content->slug}" . PHP_EOL;
        echo "   - Word Count: {$content->word_count}" . PHP_EOL;
        echo "   - Status: {$content->status}" . PHP_EOL;
    }
});

echo PHP_EOL . "✅ Seeding completed!" . PHP_EOL;
