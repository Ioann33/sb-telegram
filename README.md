# second-brain/telegram

Telegram Bot API integration for Laravel: webhook endpoint, update routing to
your application's handlers, a message notifier with inline/reply keyboards,
and artisan commands to register the webhook and bot commands.

The package knows nothing about your domain. Every user input becomes a
`UserActionDTO` (from `second-brain/core`) that your application handles.

## Install

```bash
composer require second-brain/telegram
```

```dotenv
TELEGRAM_BOT_TOKEN=123456:ABC...
TELEGRAM_WEBHOOK_SECRET=some-long-random-string
TELEGRAM_WEBHOOK_URL=https://agent.example.com/telegram/webhook
```

```bash
php artisan telegram:set-webhook     # registers TELEGRAM_WEBHOOK_URL with the secret
php artisan telegram:set-commands    # shows telegram.commands in the Menu button
```

The webhook route is `POST /telegram/webhook`.

## What the application provides

Bind in a service provider:

| Contract (`SecondBrain\Core\Contracts`) | Required | Purpose |
|---|---|---|
| `UserResolverInterface` | yes | Find or create a user for the Telegram account |
| `UserLocaleResolverInterface` | yes | Locale for replies |
| `UserBlockGateInterface` | no | Reject blocked users |
| `SupportChatMessageHandlerInterface`, `SupportUserReplyHandlerInterface` | no | Support chat relay |

Users you return should implement `SecondBrain\Telegram\Contracts\TelegramRecipientInterface`
so the notifier knows their chat id.

Register your action handlers with the package tag:

```php
$this->app->tag(DigestActionHandler::class, [TelegramServiceProvider::USER_ACTION_HANDLERS_TAG]);
```

Handlers are asked in order; the first one returning `true` wins.

## Actions

| User does | Action | Payload |
|---|---|---|
| Sends a configured command `/digest week` | the command's `action` | `week` (text after the command) |
| Sends any other text | `telegram:text` (`TextMessageHandler::TEXT_ACTION`) | the text |
| Presses an inline button | the button's `callback_data` | `null`; `callback` holds the query context |

Text that no handler accepts gets the `telegram::messages.invalid_input` reply
(en/ru/uk; override in `lang/vendor/telegram`).

## Configuration (`config/telegram.php`)

```php
'commands' => [
    ['command' => 'start', 'action' => 'app:menu:start', 'description' => 'Open menu'],
    ['command' => 'digest', 'action' => 'agent:digest', 'description' => 'Get a digest'],
    ['command' => 'd', 'action' => 'agent:digest'], // alias: works, hidden from the Menu button
],

// Pressing a button with one of these prefixes makes its message the one
// later replies edit in place (ClientMessageDTO::editInPlace).
'interactive_callback_prefixes' => ['agent:task:'],
```

## Sending messages

Resolve `SecondBrain\Core\Contracts\ClientNotifierInterface` and call
`notify($user, new ClientMessageDTO(text: ..., inlineButtons: ..., parseMode: 'HTML'))`.

## Tests

```bash
composer install
vendor/bin/phpunit
```

Runs on orchestra/testbench with SQLite in memory. For local development
`second-brain/core` is taken from the sibling folder `../sb-core`.
