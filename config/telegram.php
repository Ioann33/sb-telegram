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
];
