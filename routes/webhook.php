<?php

use Illuminate\Support\Facades\Route;
use SecondBrain\Telegram\Http\Controllers\WebhookController;
use SecondBrain\Telegram\Http\Middleware\VerifyTelegramWebhookSecret;

Route::middleware(['api', VerifyTelegramWebhookSecret::class])
    ->post('/telegram/webhook', WebhookController::class);
