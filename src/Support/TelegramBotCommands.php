<?php

namespace SecondBrain\Telegram\Support;

/**
 * Bot commands from config('telegram.commands').
 *
 * Each entry: ['command' => 'digest', 'action' => 'agent:digest', 'description' => 'Get a digest'].
 * - action: dispatched as a UserActionDTO when the user sends the command;
 * - description: shown in the Telegram Menu button; leave it empty to handle
 *   the command without listing it (aliases).
 */
final class TelegramBotCommands
{
    /** @return list<array{command: string, description: string}> */
    public static function all(): array
    {
        $listed = [];

        foreach (self::entries() as $entry) {
            if ($entry['description'] !== '') {
                $listed[] = [
                    'command' => $entry['command'],
                    'description' => $entry['description'],
                ];
            }
        }

        return $listed;
    }

    /** Accepts "/digest", "digest" or "/digest@SomeBot". */
    public static function actionFor(string $command): ?string
    {
        $name = self::normalize(explode('@', $command, 2)[0]);

        foreach (self::entries() as $entry) {
            if ($entry['command'] === $name && $entry['action'] !== '') {
                return $entry['action'];
            }
        }

        return null;
    }

    /** @return list<array{command: string, action: string, description: string}> */
    private static function entries(): array
    {
        $commands = config('telegram.commands', []);

        if (! is_array($commands)) {
            return [];
        }

        $entries = [];

        foreach ($commands as $command) {
            if (! is_array($command)) {
                continue;
            }

            $name = self::normalize((string) ($command['command'] ?? ''));

            if ($name === '') {
                continue;
            }

            $entries[] = [
                'command' => $name,
                'action' => trim((string) ($command['action'] ?? '')),
                'description' => trim((string) ($command['description'] ?? '')),
            ];
        }

        return $entries;
    }

    private static function normalize(string $command): string
    {
        return mb_strtolower(ltrim(trim($command), '/'));
    }
}
