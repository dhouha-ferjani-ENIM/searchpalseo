<x-filament-widgets::widget>
    <x-filament::section>
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold">Current Workspace</h3>
                    @if($this->getCurrentWorkspace())
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ $this->getCurrentWorkspace()->id }}
                        </p>
                    @else
                        <p class="text-sm text-amber-600 dark:text-amber-400">
                            No workspace selected
                        </p>
                    @endif
                </div>

                <div class="w-64">
                    <select
                        wire:model.live="selectedWorkspaceId"
                        class="block w-full rounded-lg border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-700"
                    >
                        <option value="">Select a workspace...</option>
                        @foreach($this->getAvailableWorkspaces() as $id => $name)
                            <option value="{{ $id }}">
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if(!$this->getCurrentWorkspace())
                <div class="p-4 bg-amber-50 dark:bg-amber-900/20 rounded-lg border border-amber-200 dark:border-amber-800">
                    <p class="text-sm text-amber-800 dark:text-amber-200">
                        ⚠️ Please select a workspace to manage your websites and SEO data.
                    </p>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
