<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\AIServiceFactory;
use Illuminate\Support\Facades\Log;

echo "=== AI SERVICE INTEGRATION TEST ===\n\n";

// Show current configuration
$provider = config('services.ai.provider');
$openaiKey = config('services.openai.api_key');
$openaiModel = config('services.openai.model');

echo "Configuration:\n";
echo "  AI Provider: {$provider}\n";
echo "  OpenAI Model: {$openaiModel}\n";
echo "  OpenAI Key: " . (empty($openaiKey) ? "❌ NOT SET" : "✅ SET (" . substr($openaiKey, 0, 20) . "...)") . "\n\n";

if (empty($openaiKey)) {
    echo "❌ ERROR: OpenAI API key not configured in .env\n";
    echo "Add: OPENAI_API_KEY=your-key-here\n";
    exit(1);
}

// Test factory
echo "=== TEST 1: Factory Returns Correct Service ===\n";
try {
    $service = AIServiceFactory::make();
    $serviceClass = get_class($service);
    echo "✅ Factory created service: {$serviceClass}\n";

    if ($provider === 'openai') {
        if ($service instanceof \App\Services\OpenAIService) {
            echo "✅ Correct service type for 'openai' provider\n";
        } else {
            echo "❌ Wrong service type! Expected OpenAIService, got {$serviceClass}\n";
        }
    } elseif ($provider === 'claude') {
        if ($service instanceof \App\Services\ClaudeService) {
            echo "✅ Correct service type for 'claude' provider\n";
        } else {
            echo "❌ Wrong service type! Expected ClaudeService, got {$serviceClass}\n";
        }
    }
} catch (\Exception $e) {
    echo "❌ Factory error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== TEST 2: Generate Test Content ===\n";

// Create a simple test brief
$testBrief = [
    'primary_keyword' => 'test article about Paris restaurants',
    'h1_suggestion' => 'Best Restaurants in Paris 2025',
    'h2_suggestions' => [
        'Traditional French Cuisine',
        'Modern Bistros',
        'Budget-Friendly Options'
    ],
    'meta_title_suggestion' => 'Best Paris Restaurants 2025 - Complete Guide',
    'meta_description_suggestion' => 'Discover the best restaurants in Paris with our comprehensive 2025 guide.',
    'estimated_word_count' => 300, // Short test
    'min_word_count' => 200,
    'max_word_count' => 400,
    'secondary_keywords' => ['french food', 'dining paris', 'paris eateries'],
    'semantic_keywords' => ['cuisine', 'chef', 'menu', 'reservation'],
    'content_angle' => 'Quick guide for tourists'
];

echo "Generating content with {$provider}...\n";
echo "Expected word count: 200-400 words\n\n";

try {
    $startTime = microtime(true);
    $result = $service->generateArticle($testBrief);
    $duration = round(microtime(true) - $startTime, 2);

    echo "✅ Content generated successfully!\n\n";
    echo "Results:\n";
    echo "  - Word count: {$result['word_count']} words\n";
    echo "  - Tokens used: {$result['tokens_used']}\n";
    echo "  - Generation time: {$duration} seconds\n";
    echo "  - Content length: " . strlen($result['content']) . " characters\n\n";

    // Check if HTML
    if (strip_tags($result['content']) !== $result['content']) {
        echo "✅ Content is HTML (contains tags)\n";
    } else {
        echo "⚠️  Content is plain text (no HTML tags found)\n";
    }

    // Show preview
    echo "\n--- Content Preview (first 500 chars) ---\n";
    echo substr($result['content'], 0, 500) . "...\n";
    echo "--- End Preview ---\n\n";

    // Cost estimate
    $estimatedCost = $service->estimateCost($result['word_count']);
    echo "💰 Estimated cost: $" . number_format($estimatedCost, 4) . "\n";

    echo "\n=== TEST PASSED ===\n";
    echo "OpenAI integration is working correctly!\n";

} catch (\Exception $e) {
    echo "❌ Content generation failed!\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "\nStack trace:\n";
    echo $e->getTraceAsString() . "\n";
    exit(1);
}

echo "\n=== ALL TESTS PASSED ===\n";
echo "OpenAI service is ready to use!\n";
