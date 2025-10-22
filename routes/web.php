<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TIWebhookController;
use App\Http\Controllers\TIArtifactController;

Route::get('/', function () {
    return view('welcome');
});

// Webhook route (CSRF excluded in bootstrap/app.php)
Route::post('/webhooks/ti', [TIWebhookController::class, 'handle'])->name('webhooks.ti');

// TI Artifact download route (authenticated)
Route::get('/ti-artifacts/{jobId}/{filename}', [TIArtifactController::class, 'download'])
    ->middleware(['auth'])
    ->name('ti.artifacts.download');
