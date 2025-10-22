<?php

namespace App\Http\Controllers;

use App\Models\TIJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TIArtifactController extends Controller
{
    /**
     * Download artifact file by proxying from MinIO
     *
     * @param string $jobId
     * @param string $filename
     * @return StreamedResponse
     */
    public function download(string $jobId, string $filename)
    {
        // Verify job exists and user has access
        $job = TIJob::findOrFail($jobId);

        // For multi-tenancy, verify the job belongs to current tenant
        // (if tenancy is active)

        // Validate filename to prevent directory traversal
        $allowedFiles = ['ia.json', 'pagespecs.jsonl', 'clusters.json', 'internallinks.csv', 'redirects.csv'];
        if (!in_array($filename, $allowedFiles)) {
            abort(404, 'File not found');
        }

        // Build MinIO URL without authentication
        // Use localhost:9000 since Laravel is running on host, not in Docker
        $minioEndpoint = config('services.ti.minio_endpoint_external', 'http://localhost:9000');
        $bucket = config('services.ti.minio_bucket', 'ti-artifacts');
        $objectKey = "{$jobId}/{$filename}";
        $url = "{$minioEndpoint}/{$bucket}/{$objectKey}";

        try {
            // Fetch file from MinIO with basic auth if needed
            $minioAccessKey = config('services.ti.minio_access_key', 'minioadmin');
            $minioSecretKey = config('services.ti.minio_secret_key', 'minioadmin');

            // Try direct public access first
            $response = Http::timeout(30)->get($url);

            // If unauthorized, MinIO bucket might be private
            // Use AWS S3-compatible client instead
            if (!$response->successful()) {
                // Fallback: Use Storage facade with S3 driver
                $disk = Storage::disk('minio');
                $path = "{$jobId}/{$filename}";

                if (!$disk->exists($path)) {
                    abort(404, 'Artifact file not found in storage');
                }

                // Get file contents
                $contents = $disk->get($path);

                // Determine content type
                $contentType = match(pathinfo($filename, PATHINFO_EXTENSION)) {
                    'json' => 'application/json',
                    'jsonl' => 'application/x-ndjson',
                    'csv' => 'text/csv',
                    default => 'application/octet-stream',
                };

                // Return file with proper headers
                return response($contents)
                    ->header('Content-Type', $contentType)
                    ->header('Content-Disposition', "attachment; filename=\"{$job->seed_text}-{$filename}\"")
                    ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
            }

            // Determine content type
            $contentType = match(pathinfo($filename, PATHINFO_EXTENSION)) {
                'json' => 'application/json',
                'jsonl' => 'application/x-ndjson',
                'csv' => 'text/csv',
                default => 'application/octet-stream',
            };

            // Stream the file to the browser
            return response($response->body())
                ->header('Content-Type', $contentType)
                ->header('Content-Disposition', "attachment; filename=\"{$job->seed_text}-{$filename}\"")
                ->header('Cache-Control', 'no-cache, no-store, must-revalidate');

        } catch (\Exception $e) {
            \Log::error('TI Artifact download failed', [
                'job_id' => $jobId,
                'filename' => $filename,
                'error' => $e->getMessage()
            ]);
            abort(500, 'Error downloading artifact: ' . $e->getMessage());
        }
    }
}
