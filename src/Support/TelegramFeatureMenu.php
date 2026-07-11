<?php

namespace SecondBrain\Telegram\Support;

final class TelegramFeatureMenu
{
    public static function greetingText(?string $displayName): string
    {
        $name = trim((string) ($displayName ?? ''));

        if ($name === '') {
            return "👋 Hello!\n\nChoose feature 👇";
        }

        return "👋 Hello, {$name}!\n\nChoose feature 👇";
    }

    /** @return list<list<string>> */
    public static function replyKeyboardRows(): array
    {
        $features = self::features();

        if ($features === []) {
            return [];
        }

        $configuredRows = config('telegram.menu.keyboard', null);

        if (! is_array($configuredRows) || $configuredRows === []) {
            return [array_column($features, 'label')];
        }

        $labelsByAction = [];
        foreach ($features as $feature) {
            $labelsByAction[$feature['action']] = $feature['label'];
        }

        $normalizedRows = [];

        foreach ($configuredRows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $labels = [];

            foreach ($row as $cell) {
                $value = trim((string) $cell);

                if ($value === '') {
                    continue;
                }

                if (isset($labelsByAction[$value])) {
                    $labels[] = $labelsByAction[$value];

                    continue;
                }

                foreach ($features as $feature) {
                    if ($feature['label'] === $value) {
                        $labels[] = $feature['label'];

                        continue 2;
                    }
                }
            }

            if ($labels !== []) {
                $normalizedRows[] = $labels;
            }
        }

        return $normalizedRows !== [] ? $normalizedRows : [array_column($features, 'label')];
    }

    public static function actionForLabel(string $label): ?string
    {
        $normalizedLabel = trim($label);

        foreach (self::features() as $feature) {
            if ($feature['label'] === $normalizedLabel) {
                return $feature['action'];
            }
        }

        return null;
    }

    /** @return list<array{command: string, description: string}> */
    public static function botCommands(): array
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

    /** @return list<array{label: string, action: string}> */
    private static function features(): array
    {
        $features = config('telegram.menu.features', []);

        if (! is_array($features)) {
            return [];
        }

        $normalized = [];

        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $label = trim((string) ($feature['label'] ?? ''));
            $action = trim((string) ($feature['action'] ?? ''));

            if ($label === '' || $action === '') {
                continue;
            }

            $normalized[] = [
                'label' => $label,
                'action' => $action,
            ];
        }

        return $normalized;
    }
}
