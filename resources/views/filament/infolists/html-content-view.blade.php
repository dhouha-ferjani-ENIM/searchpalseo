<div class="prose prose-sm dark:prose-invert max-w-none bg-white dark:bg-gray-900 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
    @if($getState())
        {!! $getState() !!}
    @else
        <p class="text-gray-500 italic">No content available</p>
    @endif
</div>

<style>
    /* Additional styling for better HTML content display */
    .prose h1 {
        font-size: 2rem;
        font-weight: bold;
        margin-top: 1.5rem;
        margin-bottom: 1rem;
        color: #1a202c;
    }

    .prose h2 {
        font-size: 1.5rem;
        font-weight: bold;
        margin-top: 1.25rem;
        margin-bottom: 0.75rem;
        color: #2d3748;
    }

    .prose h3 {
        font-size: 1.25rem;
        font-weight: 600;
        margin-top: 1rem;
        margin-bottom: 0.5rem;
        color: #4a5568;
    }

    .prose p {
        margin-bottom: 1rem;
        line-height: 1.6;
    }

    .prose ul, .prose ol {
        margin-bottom: 1rem;
        padding-left: 2rem;
    }

    .prose li {
        margin-bottom: 0.5rem;
    }

    .prose strong {
        font-weight: 600;
    }

    .prose a {
        color: #3b82f6;
        text-decoration: underline;
    }

    .prose a:hover {
        color: #2563eb;
    }

    .prose blockquote {
        border-left: 4px solid #e5e7eb;
        padding-left: 1rem;
        font-style: italic;
        color: #6b7280;
    }

    .prose code {
        background-color: #f3f4f6;
        padding: 0.2rem 0.4rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        font-family: 'Monaco', 'Courier New', monospace;
    }

    .prose pre {
        background-color: #1f2937;
        color: #f9fafb;
        padding: 1rem;
        border-radius: 0.5rem;
        overflow-x: auto;
    }

    .prose pre code {
        background-color: transparent;
        color: inherit;
        padding: 0;
    }

    .dark .prose h1,
    .dark .prose h2,
    .dark .prose h3 {
        color: #f9fafb;
    }

    .dark .prose p,
    .dark .prose li {
        color: #e5e7eb;
    }

    .dark .prose code {
        background-color: #374151;
        color: #f9fafb;
    }
</style>
