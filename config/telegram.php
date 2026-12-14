<?php

return [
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
