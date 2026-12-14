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

    /**
     * A button press on a message makes it the one later replies edit in place,
     * when its callback data starts with a prefix from
     * config('telegram.interactive_callback_prefixes').
     */
    public static function shouldSyncFromCallback(string $callbackData): bool
    {
        foreach ((array) config('telegram.interactive_callback_prefixes', []) as $prefix) {
            if ($prefix !== '' && str_starts_with($callbackData, (string) $prefix)) {
                return true;
            }
        }

        return false;
    }

    private static function key(int $userId): string
    {
        return self::KEY_PREFIX.$userId;
    }
}
