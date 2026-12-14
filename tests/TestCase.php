<?php

namespace SecondBrain\Telegram\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use SecondBrain\Telegram\TelegramServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }
}
