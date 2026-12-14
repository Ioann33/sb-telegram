<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Telegram\Support\TelegramBotCommands;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramBotCommandsTest extends TestCase
{
    public function test_bot_commands_are_normalized_from_config(): void
    {
        config()->set('telegram.commands', [
            ['command' => '/start', 'description' => 'Open feature menu'],
            ['command' => 'help', 'description' => 'Show help'],
            ['command' => '', 'description' => 'Skip me'],
        ]);

        $this->assertSame([
            ['command' => 'start', 'description' => 'Open feature menu'],
            ['command' => 'help', 'description' => 'Show help'],
        ], TelegramBotCommands::all());
    }
}
