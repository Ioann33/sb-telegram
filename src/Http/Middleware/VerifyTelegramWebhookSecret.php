<?php

namespace SecondBrain\Telegram\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTelegramWebhookSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('telegram.webhook_secret', '');

        if (! empty($secret)) {
            $header = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

            if (! hash_equals($secret, $header)) {
                return response('', Response::HTTP_FORBIDDEN);
            }
        }

        return $next($request);
    }
}
