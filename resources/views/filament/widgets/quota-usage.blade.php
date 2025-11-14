<x-filament-widgets::widget>
    <x-filament::section>
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold">Monthly Quota Usage</h3>
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ $daysRemaining }} days remaining</span>
            </div>

            <!-- Spend Usage -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium">API Spend</span>
                    <span class="text-sm font-semibold">
                        ${{ number_format($quota->total_spent, 2) }} / ${{ number_format($quota->limit, 2) }}
                    </span>
                </div>
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                    <div class="bg-{{ $spendColor }}-600 h-2.5 rounded-full" style="width: {{ min($spendPercentage, 100) }}%"></div>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ $spendPercentage }}% used</p>
            </div>

            <!-- Jobs Usage -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-sm font-medium">TI Jobs</span>
                    <span class="text-sm font-semibold">
                        {{ $quota->jobs_count }} / {{ $quota->jobs_limit }}
                    </span>
                </div>
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                    <div class="bg-{{ $jobsColor }}-600 h-2.5 rounded-full" style="width: {{ min($jobsPercentage, 100) }}%"></div>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">{{ $jobsPercentage }}% used</p>
            </div>

            @if($spendPercentage >= 80 || $jobsPercentage >= 80)
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                    <p class="text-sm text-yellow-800 dark:text-yellow-200">
                        ⚠️ You're approaching your monthly limit. Consider upgrading your plan.
                    </p>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
