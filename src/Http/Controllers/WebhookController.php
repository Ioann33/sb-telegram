<?php

namespace SecondBrain\Telegram\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use SecondBrain\Telegram\Services\TelegramWebhookService;

class WebhookController
{
    public function __construct(
        private readonly TelegramWebhookService $telegramWebhookService,
    ) {}

    public function __invoke(Request $request): Response
    {
        $this->telegramWebhookService->handle($request->all());

        return response('', Response::HTTP_OK);
    }
}
