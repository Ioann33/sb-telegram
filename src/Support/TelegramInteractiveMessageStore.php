<?php

namespace SecondBrain\Telegram\Support;

use Illuminate\Support\Facades\Cache;

final class TelegramInteractiveMessageStore
{
    private const KEY_PREFIX = 'telegram:interactive:message:';

    public static function remember(int $userId, int $messageId): void
    {
        if ($messageId <= 0) {
            return;
        }

        Cache::put(
            self::key($userId),
            $messageId,
            now()->addMinutes(30),
        );
    }

    public static function get(int $userId): ?int
    {
        $messageId = (int) Cache::get(self::key($userId), 0);

        return $messageId > 0 ? $messageId : null;
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

    public static function shouldSyncFromCallback(string $callbackData): bool
    {
        return str_starts_with($callbackData, 'app:')
            || str_starts_with($callbackData, 'billing:')
            || str_starts_with($callbackData, 'trading:alerts:')
            || str_starts_with($callbackData, 'trading:snapshot:')
            || str_starts_with($callbackData, 'trading:price:')
            || str_starts_with($callbackData, 'trading:stats:period:')
            || str_starts_with($callbackData, 'trading:p2p:');
    }

    private static function key(int $userId): string
    {
        return self::KEY_PREFIX.$userId;
    }
}
