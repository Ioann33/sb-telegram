<?php

namespace SecondBrain\Telegram\Support;

final class TelegramBotCommands
{
    /** @return list<array{command: string, description: string}> */
    public static function all(): array
    {
        $commands = config('telegram.commands', []);

        if (! is_array($commands)) {
            return [];
        }

        $normalized = [];

        foreach ($commands as $command) {
            if (! is_array($command)) {
                continue;
            }

            $name = trim((string) ($command['command'] ?? ''));
            $description = trim((string) ($command['description'] ?? ''));

            if ($name === '' || $description === '') {
                continue;
            }

            $normalized[] = [
                'command' => ltrim($name, '/'),
                'description' => $description,
            ];
        }

        return $normalized;
    }
}
