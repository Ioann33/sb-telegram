<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserLocaleResolverInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Handlers\TextMessageHandler;
use SecondBrain\Telegram\Tests\TestCase;

class TextMessageHandlerTest extends TestCase
{
    public function test_unhandled_text_sends_invalid_input_message(): void
    {
        $user = $this->user(9);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->method('handle')->willReturn(false);

        $localeResolver = $this->createMock(UserLocaleResolverInterface::class);
        $localeResolver->method('forRecipient')->willReturn('ru');

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('sendMessage')
            ->with(
                424242,
                '❌ Не понял сообщение.',
            );

        $handler = new TextMessageHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            localeResolver: $localeResolver,
            telegramClient: $telegramClient,
        );

        $handler->handle([
            'text' => 'hello bot',
            'chat' => ['id' => 424242],
            'from' => ['id' => 424242, 'first_name' => 'Test'],
        ]);
    }

    public function test_configured_command_dispatches_its_action_with_arguments(): void
    {
        config()->set('telegram.commands', [
            ['command' => 'digest', 'action' => 'agent:digest', 'description' => 'Get a digest'],
        ]);

        $actions = $this->handleText('/Digest@SomeBot georgia week');

        $this->assertSame([['agent:digest', 'georgia week']], $actions);
    }

    public function test_plain_text_is_dispatched_as_text_action(): void
    {
        $actions = $this->handleText('jobs in Tbilisi');

        $this->assertSame([[TextMessageHandler::TEXT_ACTION, 'jobs in Tbilisi']], $actions);
    }

    public function test_unknown_command_falls_back_to_text_action(): void
    {
        config()->set('telegram.commands', []);

        $actions = $this->handleText('/unknown');

        $this->assertSame([[TextMessageHandler::TEXT_ACTION, '/unknown']], $actions);
    }

    /** @return list<array{0: string, 1: ?string}> */
    private function handleText(string $text): array
    {
        $actions = [];

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->method('findOrCreateForProvider')->willReturn($this->user(9));

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->method('handle')->willReturnCallback(
            function (UserActionDTO $action) use (&$actions): bool {
                $actions[] = [$action->action, $action->payload];

                return true;
            },
        );

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->never())->method('sendMessage');

        $handler = new TextMessageHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            localeResolver: $this->createMock(UserLocaleResolverInterface::class),
            telegramClient: $telegramClient,
        );

        $handler->handle([
            'text' => $text,
            'chat' => ['id' => 424242],
            'from' => ['id' => 424242, 'first_name' => 'Test'],
        ]);

        return $actions;
    }

    private function user(int $id): Identifiable
    {
        return new class($id) implements Identifiable
        {
            public function __construct(private readonly int $id) {}

            public function getId(): int
            {
                return $this->id;
            }
        };
    }
}
