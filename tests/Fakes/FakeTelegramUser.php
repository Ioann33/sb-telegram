<?php

namespace SecondBrain\Telegram\Tests\Fakes;

use SecondBrain\Telegram\Contracts\TelegramRecipientInterface;

final class FakeTelegramUser implements TelegramRecipientInterface
{
    public function __construct(
        private readonly int $id,
        private readonly int|string $chatId,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function getTelegramChatId(): int|string
    {
        return $this->chatId;
    }
}
