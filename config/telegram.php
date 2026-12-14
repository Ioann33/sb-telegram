<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Bot connection
    |--------------------------------------------------------------------------
    */
    'bot_token' => env('TELEGRAM_BOT_TOKEN', ''),
    'base_url' => env('TELEGRAM_BASE_URL', 'https://api.telegram.org'),

    // Telegram sends it in X-Telegram-Bot-Api-Secret-Token; empty disables the check.
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET', ''),

    // Used by `php artisan telegram:set-webhook`; empty: APP_URL/telegram/webhook.
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL', ''),

    // Chat that receives support requests (optional support handlers).
    'support_chat_id' => env('TELEGRAM_SUPPORT_CHAT_ID', ''),

    /*
    |--------------------------------------------------------------------------
    | Bot commands
    |--------------------------------------------------------------------------
    |
    | Defined by the application. Each command dispatches its action as a
    | UserActionDTO (text after the command goes to the payload). Commands
    | with a description are shown in the Telegram Menu button by
    | `php artisan telegram:set-commands`; leave the description empty for
    | aliases that should work but stay hidden.
    |
    | ['command' => 'start', 'action' => 'app:menu:start', 'description' => 'Open menu'],
    |
    */
    'commands' => [],

    /*
    |--------------------------------------------------------------------------
    | Interactive messages
    |--------------------------------------------------------------------------
    |
    | When the user presses an inline button whose callback data starts with
    | one of these prefixes, that message becomes the target of later
    | in-place edits (ClientMessageDTO::editInPlace). Empty: never.
    |
    | 'interactive_callback_prefixes' => ['app:', 'agent:task:'],
    |
    */
    'interactive_callback_prefixes' => [],
];
