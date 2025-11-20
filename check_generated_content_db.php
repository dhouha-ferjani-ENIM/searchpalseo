<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== DATABASE AUDIT FOR GENERATED CONTENT ===\n\n";

// Check current database connection
echo "Database: " . DB::connection()->getDatabaseName() . "\n\n";

// Check if we need to use tenant context
$tenants = \Stancl\Tenancy\Database\Models\Tenant::all();
echo "Found " . $tenants->count() . " tenant(s)\n";

if ($tenants->count() > 0) {
    $tenant = $tenants->first();
    echo "Using tenant: {$tenant->id}\n\n";
    tenancy()->initialize($tenant);
}

// Check table structure
try {
    echo "=== GENERATED_CONTENTS TABLE STRUCTURE ===\n";
    $columns = Schema::getColumnListing('generated_contents');
    echo "Columns: " . implode(", ", $columns) . "\n\n";

    // Check column details for SQLite
    $sql = "PRAGMA table_info(generated_contents)";
    $info = DB::select($sql);

    echo "Column Details:\n";
    echo str_pad("Column", 25) . str_pad("Type", 20) . str_pad("Nullable", 12) . str_pad("Default", 15) . "\n";
    echo str_repeat("-", 72) . "\n";

    foreach ($info as $col) {
        $nullable = $col->notnull ? 'NO' : 'YES';
        $default = $col->dflt_value ?? 'NULL';
        echo str_pad($col->name, 25) . str_pad($col->type, 20) . str_pad($nullable, 12) . str_pad($default, 15) . "\n";
    }

    echo "\n=== KEY COLUMN CHECKS ===\n";
    foreach ($info as $col) {
        if (in_array($col->name, ['ti_job_id', 'page_brief_id', 'status'])) {
            $nullable = $col->notnull ? 'NO' : 'YES';
            $default = $col->dflt_value ?? 'NULL';
            echo "✓ {$col->name}: nullable={$nullable}, default={$default}\n";
        }
    }

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n\n";
}

// Check existing records
echo "\n=== EXISTING CONTENT RECORDS ===\n";
try {
    $count = \App\Models\GeneratedContent::count();
    echo "Total records: {$count}\n\n";

    if ($count > 0) {
        echo "Sample records:\n";
        $records = \App\Models\GeneratedContent::latest()->take(3)->get();

        foreach ($records as $record) {
            echo "\nRecord #{$record->id}:\n";
            echo "  - Title: {$record->title}\n";
            echo "  - Slug: {$record->slug}\n";
            echo "  - Status: {$record->status}\n";
            echo "  - ti_job_id: " . ($record->ti_job_id ?? 'NULL') . "\n";
            echo "  - page_brief_id: " . ($record->page_brief_id ?? 'NULL') . "\n";
            echo "  - Content length: " . strlen($record->content) . " chars\n";
            echo "  - Word count: {$record->word_count}\n";

            // Check if content is HTML
            if (strip_tags($record->content) !== $record->content) {
                echo "  - Content type: HTML (contains tags)\n";
            } else {
                echo "  - Content type: Plain text\n";
            }

            // Show content preview
            $preview = substr(strip_tags($record->content), 0, 100);
            echo "  - Preview: {$preview}...\n";
        }
    } else {
        echo "No records found in database.\n";
    }

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== MODEL DEFAULTS CHECK ===\n";
$model = new \App\Models\GeneratedContent();
echo "Status default: " . ($model->getAttribute('status') ?? 'NONE') . "\n";
echo "Word count default: " . ($model->getAttribute('word_count') ?? 'NONE') . "\n";
echo "Tokens used default: " . ($model->getAttribute('tokens_used') ?? 'NONE') . "\n";
echo "Generation time default: " . ($model->getAttribute('generation_time') ?? 'NONE') . "\n";

echo "\n=== FILLABLE FIELDS ===\n";
echo implode(", ", $model->getFillable()) . "\n";

echo "\n=== AUDIT COMPLETE ===\n";
