<div class="space-y-4">
    {{-- Content Metadata --}}
    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 space-y-2">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Slug</p>
                <p class="text-sm font-mono text-gray-900 dark:text-white">{{ $content->slug }}</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Word Count</p>
                <p class="text-sm text-gray-900 dark:text-white">{{ number_format($content->word_count) }} words</p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</p>
                <p class="text-sm text-gray-900 dark:text-white">
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium
                        @if($content->status === 'COMPLETE') bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20
                        @elseif($content->status === 'GENERATING') bg-yellow-50 text-yellow-700 ring-1 ring-inset ring-yellow-600/20
                        @elseif($content->status === 'FAILED') bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20
                        @else bg-gray-50 text-gray-700 ring-1 ring-inset ring-gray-600/20
                        @endif">
                        {{ $content->status }}
                    </span>
                </p>
            </div>
        </div>

        @if($content->meta_title || $content->meta_description)
            <div class="pt-2 border-t border-gray-200 dark:border-gray-700">
                @if($content->meta_title)
                    <div class="mb-2">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Meta Title</p>
                        <p class="text-sm text-gray-900 dark:text-white">{{ $content->meta_title }}</p>
                    </div>
                @endif

                @if($content->meta_description)
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Meta Description</p>
                        <p class="text-sm text-gray-900 dark:text-white">{{ $content->meta_description }}</p>
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Article Preview --}}
    <div class="prose prose-sm dark:prose-invert max-w-none bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        {!! $content->content !!}
    </div>

    {{-- Copy Button --}}
    <div class="flex justify-end space-x-2">
        <button
            type="button"
            onclick="navigator.clipboard.writeText(document.querySelector('.prose').innerHTML).then(() => {
                alert('HTML content copied to clipboard!');
            })"
            class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
            <svg class="-ml-0.5 mr-1.5 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75" />
            </svg>
            Copy HTML
        </button>
    </div>
</div>
