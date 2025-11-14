<x-filament-widgets::widget>
    <x-filament::section>
        <div class="space-y-6">
            <!-- Overall Score -->
            <div class="text-center">
                <div class="inline-flex items-center justify-center w-32 h-32 rounded-full border-8
                            @if($score['total'] >= 80) border-green-500
                            @elseif($score['total'] >= 60) border-yellow-500
                            @else border-red-500
                            @endif">
                    <div>
                        <div class="text-4xl font-bold">{{ $score['total'] }}</div>
                        <div class="text-sm text-gray-600 dark:text-gray-400">out of 100</div>
                    </div>
                </div>
                <div class="mt-4">
                    <span class="inline-flex items-center px-4 py-2 rounded-full text-lg font-semibold
                                 @if($score['total'] >= 80) bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200
                                 @elseif($score['total'] >= 60) bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200
                                 @else bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200
                                 @endif">
                        Grade: {{ $score['grade'] }}
                    </span>
                </div>
            </div>

            <!-- Score Breakdown -->
            <div class="grid grid-cols-3 gap-4">
                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold">{{ $score['breakdown']['technical'] }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Technical SEO</div>
                    <div class="text-xs text-gray-500 dark:text-gray-500">/ 40 points</div>
                </div>

                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold">{{ $score['breakdown']['content'] }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Content Quality</div>
                    <div class="text-xs text-gray-500 dark:text-gray-500">/ 30 points</div>
                </div>

                <div class="text-center p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
                    <div class="text-2xl font-bold">{{ $score['breakdown']['optimization'] }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Optimization</div>
                    <div class="text-xs text-gray-500 dark:text-gray-500">/ 30 points</div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="flex justify-around border-t pt-4 dark:border-gray-700">
                <div class="text-center">
                    <div class="text-xl font-semibold text-red-600 dark:text-red-400">{{ $score['issues_count'] }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Open Issues</div>
                </div>
                <div class="text-center">
                    <div class="text-xl font-semibold text-blue-600 dark:text-blue-400">{{ $score['recommendations_count'] }}</div>
                    <div class="text-sm text-gray-600 dark:text-gray-400">Recommendations</div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
