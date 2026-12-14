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
            ['command' => 'p2p_sub', 'action' => 'p2p:start'],
        ]);

        $this->assertSame([
            ['command' => 'start', 'description' => 'Open feature menu'],
            ['command' => 'help', 'description' => 'Show help'],
        ], TelegramBotCommands::all());
    }

    public function test_action_is_found_by_command_and_hidden_aliases_still_work(): void
    {
        config()->set('telegram.commands', [
            ['command' => 'digest', 'action' => 'agent:digest', 'description' => 'Get a digest'],
            ['command' => 'd', 'action' => 'agent:digest'],
            ['command' => 'about', 'description' => 'Listed only'],
        ]);

        $this->assertSame('agent:digest', TelegramBotCommands::actionFor('/digest'));
        $this->assertSame('agent:digest', TelegramBotCommands::actionFor('/D@SomeBot'));
        $this->assertNull(TelegramBotCommands::actionFor('/about'));
        $this->assertNull(TelegramBotCommands::actionFor('/missing'));
        $this->assertSame([
            ['command' => 'digest', 'description' => 'Get a digest'],
            ['command' => 'about', 'description' => 'Listed only'],
        ], TelegramBotCommands::all());
    }
}
