<?php

return [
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
