@php
    $job = $getRecord();
    $clusters = null;

    // Fetch clusters data from MinIO
    try {
        $disk = \Storage::disk('minio');
        $path = "{$job->id}/clusters.json";

        if ($disk->exists($path)) {
            $clustersJson = $disk->get($path);
            $clustersData = json_decode($clustersJson, true);
            $clusters = $clustersData['clusters'] ?? [];
        }
    } catch (\Exception $e) {
        \Log::error('Failed to load clusters', ['error' => $e->getMessage()]);
    }
@endphp

@if($clusters && count($clusters) > 0)
    <div class="space-y-4">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Cluster
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Name
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Intent
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Content Type
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Size
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Queries
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-900 dark:divide-gray-700">
                    @foreach($clusters as $cluster)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $cluster['cluster_id'] }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                                <div class="font-medium">{{ $cluster['cluster_name'] ?? 'Unnamed' }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ $cluster['representative_query'] ?? '' }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $intentColors = [
                                        'informational' => 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300',
                                        'commercial' => 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300',
                                        'transactional' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300',
                                        'navigational' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300',
                                        'mixed' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                    ];
                                    $intent = $cluster['intent_type'] ?? 'unknown';
                                    $colorClass = $intentColors[$intent] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                    {{ ucfirst($intent) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @php
                                    $contentTypeColors = [
                                        'pillar' => 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-300',
                                        'cluster' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900 dark:text-indigo-300',
                                        'supporting' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                    ];
                                    $contentType = $cluster['content_type'] ?? 'supporting';
                                    $colorClass = $contentTypeColors[$contentType] ?? 'bg-gray-100 text-gray-800';
                                @endphp
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full {{ $colorClass }}">
                                    {{ ucfirst($contentType) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                {{ $cluster['size'] ?? 0 }} queries
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                <details class="cursor-pointer">
                                    <summary class="text-primary-600 dark:text-primary-400 hover:underline">
                                        View queries ({{ count($cluster['queries'] ?? []) }})
                                    </summary>
                                    <ul class="mt-2 space-y-1 ml-4 list-disc">
                                        @foreach($cluster['queries'] ?? [] as $query)
                                            <li class="text-xs">{{ $query }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="text-sm text-gray-500 dark:text-gray-400">
            Total clusters: {{ count($clusters) }}
        </div>
    </div>
@else
    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
        <p>No cluster data available. The job may not have generated clusters yet.</p>
    </div>
@endif
