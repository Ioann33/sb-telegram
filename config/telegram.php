<?php

return [
    'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    'webhook_url' => env('TELEGRAM_WEBHOOK_URL'),
    'base_url' => env('TELEGRAM_BASE_URL', 'https://api.telegram.org'),
    'support_chat_id' => env('TELEGRAM_SUPPORT_CHAT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Feature menu (reply keyboard on /start)
    |--------------------------------------------------------------------------
    |
    | Reply keyboard labels are taken from features.label.
    | Optional keyboard rows may reference feature actions for custom layout.
    |
    */
    'menu' => [
        'features' => [
            ['label' => '📈 Trading', 'action' => 'app:feature:trading'],
            ['label' => '💸 B2B', 'action' => 'app:feature:b2b'],
            ['label' => '⚙️ Settings', 'action' => 'app:settings:menu'],
            ['label' => '🙋‍♀️ Support', 'action' => 'app:contact:menu'],
        ],
        'keyboard' => [
            ['app:feature:trading', 'app:feature:b2b'],
            ['app:settings:menu', 'app:contact:menu'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Bot commands (Telegram Menu button)
    |--------------------------------------------------------------------------
    */
    'commands' => [
        ['command' => 'start', 'description' => 'Open feature menu'],
        ['command' => 'menu', 'description' => 'Open feature menu'],
        ['command' => 'trading', 'description' => 'Trading market alerts'],
        ['command' => 'b2b', 'description' => 'B2B Binance P2P notifications'],
        ['command' => 'p2p', 'description' => 'Create P2P notification'],
        ['command' => 'p2p_list', 'description' => 'List P2P notifications'],
        ['command' => 'help', 'description' => 'Show available commands'],
    ],
];
