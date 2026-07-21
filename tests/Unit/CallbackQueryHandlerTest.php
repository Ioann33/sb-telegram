<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Core\Contracts\Identifiable;
use SecondBrain\Core\Contracts\UserActionHandlerInterface;
use SecondBrain\Core\Contracts\UserResolverInterface;
use SecondBrain\Core\DTOs\UserActionDTO;
use SecondBrain\Telegram\Clients\TelegramClient;
use SecondBrain\Telegram\Handlers\CallbackQueryHandler;
use Tests\TestCase;

class CallbackQueryHandlerTest extends TestCase
{
    public function test_signal_watch_callback_removes_inline_keyboard(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:watch',
            actionHandled: true,
            expectRemoveInlineKeyboard: true,
        );
    }

    public function test_signal_entered_callback_removes_inline_keyboard(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:entered',
            actionHandled: true,
            expectRemoveInlineKeyboard: true,
        );
    }

    public function test_signal_direction_long_callback_edits_message_when_updated_text_is_set(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:direction:long',
            actionHandled: true,
            expectRemoveInlineKeyboard: false,
            expectEditMessageText: true,
            updatedText: "Position entered for BTCUSDT 1h.\n\n✅ Marked as 📈 Long",
        );
    }

    public function test_signal_direction_long_callback_removes_inline_keyboard(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:direction:long',
            actionHandled: true,
            expectRemoveInlineKeyboard: true,
        );
    }

    public function test_signal_skip_callback_removes_inline_keyboard(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:skip',
            actionHandled: true,
            expectRemoveInlineKeyboard: true,
        );
    }

    public function test_signal_watch_callback_does_not_remove_inline_keyboard_when_action_is_not_handled(): void
    {
        $this->handleCallback(
            callbackData: 'trading:signal:9:watch',
            actionHandled: false,
            expectRemoveInlineKeyboard: false,
        );
    }

    public function test_p2p_delete_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:p2p:sub:5:delete',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_price_delete_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_p2p_snooze_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:p2p:sub:5:snooze:3',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_price_list_callback_does_not_delete_source_message(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:list',
            actionHandled: true,
            expectDeleteMessage: false,
        );
    }

    public function test_delete_callback_does_not_delete_source_message_when_action_is_not_handled(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: false,
            expectDeleteMessage: false,
        );
    }

    public function test_delete_callback_does_not_delete_source_message_without_message_id(): void
    {
        $this->handleCallback(
            callbackData: 'trading:price:sub:3:delete',
            actionHandled: true,
            expectDeleteMessage: false,
            messageId: 0,
        );
    }

    private function handleCallback(
        string $callbackData,
        bool $actionHandled,
        bool $expectDeleteMessage = false,
        bool $expectRemoveInlineKeyboard = false,
        bool $expectEditMessageText = false,
        ?string $updatedText = null,
        int $chatId = 424242,
        int $messageId = 9001,
    ): void {
        $user = $this->user(77);

        $userResolver = $this->createMock(UserResolverInterface::class);
        $userResolver->expects($this->once())
            ->method('findOrCreateForProvider')
            ->with(
                'telegram',
                '424242',
                $this->callback(function (array $metadata) use ($chatId): bool {
                    return ($metadata['chat_id'] ?? null) === $chatId
                        && ($metadata['username'] ?? null) === 'tester';
                }),
            )
            ->willReturn($user);

        $userActionHandler = $this->createMock(UserActionHandlerInterface::class);
        $userActionHandler->expects($this->once())
            ->method('handle')
            ->with($this->callback(function (UserActionDTO $action) use ($user, $callbackData): bool {
                return $action->user === $user
                    && $action->action === $callbackData
                    && ($action->callback?->queryId ?? null) === 'callback-query-id';
            }))
            ->willReturnCallback(function (UserActionDTO $action) use ($actionHandled, $updatedText): bool {
                if ($action->callback !== null) {
                    $action->callback->toast = 'Session expired';
                    $action->callback->updatedText = $updatedText;
                }

                return $actionHandled;
            });

        $telegramClient = $this->createMock(TelegramClient::class);
        $telegramClient->expects($this->once())
            ->method('answerCallbackQuery')
            ->with('callback-query-id', $this->anything());

        if ($expectDeleteMessage) {
            $telegramClient->expects($this->once())
                ->method('deleteMessage')
                ->with($chatId, $messageId);
        } else {
            $telegramClient->expects($this->never())->method('deleteMessage');
        }

        if ($expectEditMessageText) {
            $telegramClient->expects($this->once())
                ->method('editMessageText')
                ->with(
                    $chatId,
                    $messageId,
                    $updatedText,
                    ['inline_keyboard' => []],
                );
        } else {
            $telegramClient->expects($this->never())->method('editMessageText');
        }

        if ($expectRemoveInlineKeyboard) {
            $telegramClient->expects($this->once())
                ->method('removeInlineKeyboard')
                ->with($chatId, $messageId);
        } else {
            $telegramClient->expects($this->never())->method('removeInlineKeyboard');
        }

        $handler = new CallbackQueryHandler(
            userResolver: $userResolver,
            userActionHandler: $userActionHandler,
            telegramClient: $telegramClient,
        );

        $handler->handle([
            'id' => 'callback-query-id',
            'data' => $callbackData,
            'from' => [
                'id' => 424242,
                'first_name' => 'Test',
                'username' => 'tester',
            ],
            'message' => [
                'message_id' => $messageId,
                'chat' => [
                    'id' => $chatId,
                    'type' => 'private',
                ],
            ],
        ]);
    }

    private function user(int $id): Identifiable
    {
        return new class($id) implements Identifiable
        {
            public function __construct(
                private readonly int $id,
            ) {}

            public function getId(): int
            {
                return $this->id;
            }
        };
    }
}
