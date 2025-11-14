<div class="space-y-6 p-4">
    {{-- Header --}}
    <div class="border-b pb-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $brief->page_type ? ucfirst($brief->page_type) : 'Page' }} Brief
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Cluster: {{ $brief->cluster->name ?? 'N/A' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Target Queries --}}
    @if($brief->target_queries)
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">🔍 Target Queries</h3>
        <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $brief->target_queries }}</p>
        </div>
    </div>
    @endif

    {{-- H1 Suggestions --}}
    @if($brief->h1_suggestions && count($brief->h1_suggestions) > 0)
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">💬 H1 Suggestions</h3>
        <ul class="space-y-2">
            @foreach($brief->h1_suggestions as $index => $h1)
                <li class="flex items-start">
                    <span class="font-medium text-sm mr-2">{{ $index + 1 }}.</span>
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $h1 }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- H2 Structure --}}
    @if($brief->h2_structure && count($brief->h2_structure) > 0)
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">📄 H2 Structure</h3>
        <ul class="space-y-2">
            @foreach($brief->h2_structure as $index => $h2)
                <li class="flex items-start">
                    <span class="font-medium text-sm mr-2">{{ $index + 1 }}.</span>
                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $h2 }}</span>
                </li>
            @endforeach
        </ul>
    </div>
    @endif

    {{-- Meta Information --}}
    @if($brief->meta_title)
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">🏷️ Meta Title</h3>
        <div class="bg-indigo-50 dark:bg-indigo-900/20 rounded-lg p-4">
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $brief->meta_title }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ strlen($brief->meta_title) }} characters</p>
        </div>
    </div>
    @endif

    @if($brief->meta_description)
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">📝 Meta Description</h3>
        <div class="bg-pink-50 dark:bg-pink-900/20 rounded-lg p-4">
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $brief->meta_description }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ strlen($brief->meta_description) }} characters</p>
        </div>
    </div>
    @endif
</div>
