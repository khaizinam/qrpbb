<?php

use App\Http\Controllers\SepayWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/sepay/{webhookToken}', [SepayWebhookController::class, 'handle'])
    ->name('webhooks.sepay');
