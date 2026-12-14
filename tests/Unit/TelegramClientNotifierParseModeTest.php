<?php

namespace SecondBrain\Telegram\Tests\Unit;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use SecondBrain\Core\DTOs\ClientMessageDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Contracts\TelegramRecipientInterface;
use SecondBrain\Telegram\Notifications\TelegramClientNotifier;
use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramClientNotifierParseModeTest extends TestCase
{
    public function test_send_includes_parse_mode_only_when_set(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 10]])]);

        $notifier = $this->notifier();
        $notifier->notify($this->recipient(), new ClientMessageDTO(text: '<b>x</b>', parseMode: 'HTML'));
        $notifier->notify($this->recipient(), new ClientMessageDTO(text: 'plain'));

        $requests = Http::recorded()->map(fn (array $pair): Request => $pair[0])->values();

        $this->assertSame('HTML', $requests[0]->data()['parse_mode'] ?? null);
        $this->assertArrayNotHasKey('parse_mode', $requests[1]->data());
    }

    public function test_edit_in_place_includes_parse_mode(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 10]])]);
        TelegramInteractiveMessageStore::remember(901, 55);

        $this->notifier()->notify($this->recipient(), new ClientMessageDTO(
            text: '<pre>t</pre>',
            editInPlace: true,
            parseMode: 'HTML',
        ));

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/editMessageText')
            && $request->data()['message_id'] === 55
            && $request->data()['parse_mode'] === 'HTML');
    }

    public function test_forced_new_interactive_message_becomes_edit_target(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 77]])]);
        TelegramInteractiveMessageStore::remember(901, 55);

        $this->notifier()->notify($this->recipient(), new ClientMessageDTO(
            text: 'stats',
            editInPlace: true,
            forceNewMessage: true,
        ));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/sendMessage'));
        $this->assertSame(77, TelegramInteractiveMessageStore::get(901));
    }

    private function notifier(): TelegramClientNotifier
    {
        return new TelegramClientNotifier(new TelegramClient('test-token', 'https://telegram.test'));
    }

    private function recipient(): TelegramRecipientInterface
    {
        return new class implements TelegramRecipientInterface
        {
            public function getId(): int
            {
                return 901;
            }

            public function getTelegramChatId(): int|string
            {
                return 901;
            }
        };
    }
}
