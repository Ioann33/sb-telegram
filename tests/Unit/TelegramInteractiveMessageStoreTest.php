<?php

namespace SecondBrain\Telegram\Tests\Unit;

use SecondBrain\Telegram\Support\TelegramInteractiveMessageStore;
use SecondBrain\Telegram\Tests\TestCase;

class TelegramInteractiveMessageStoreTest extends TestCase
{
    public function test_remembers_and_returns_message_id(): void
    {
        TelegramInteractiveMessageStore::remember(55, 9001);

        $this->assertSame(9001, TelegramInteractiveMessageStore::get(55));
    }

    public function test_should_sync_for_trading_navigation_callbacks(): void
    {
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('app:menu:start'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('app:feature:trading'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:alerts:menu'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:alerts:toggle:BTCUSDT:1h'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:alerts:instrument:0'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:snapshot:menu'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:snapshot:instrument:0'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:snapshot:run:BTCUSDT:1h'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:price:menu'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:price:list'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:stats:period:30d'));
        $this->assertFalse(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:stats:menu'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:price:wizard:direction:cross_up'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:price:close:wizard:direction:cross_up'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:p2p:list'));
        $this->assertTrue(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:p2p:sub:12:view'));
        $this->assertFalse(TelegramInteractiveMessageStore::shouldSyncFromCallback('trading:signal:1:watch'));
    }
}
