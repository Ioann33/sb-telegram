<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramInteractiveMessageStoreTest extends TestCase
{
    public function test_it_remembers_message_id_for_user(): void
    {
        TelegramInteractiveMessageStore::remember(55, 9001);

        $this->assertSame(9001, TelegramInteractiveMessageStore::get(55));
    }

    public function test_callback_sync_follows_configured_prefixes(): void
    {
        config()->set('telegram.interactive_callback_prefixes', ['app:', 'agent:task:']);

        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('app:menu:start'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('agent:task:12:view'));
        $this->assertFalse(TelegramInteractiveMessageStore::shouldSyncFromCallback('agent:feedback:12:up'));
    }

    public function test_callback_sync_is_off_by_default(): void
    {
        $this->assertFalse(TelegramInteractiveMessageStore::shouldSyncFromCallback('app:menu:start'));
    }
}
