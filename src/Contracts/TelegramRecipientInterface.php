<?php

namespace SecondBrain\Telegram\Contracts;

use SecondBrain\Core\Contracts\Identifiable;

interface TelegramRecipientInterface extends Identifiable
{
    public function getTelegramChatId(): int|string;
}
