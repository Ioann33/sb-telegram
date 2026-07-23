<?php

namespace SecondBrain\Telegram\Support;

final class TelegramFeatureMenu
{
    public static function greetingText(?string $displayName, string $locale = 'en'): string
    {
        $name = trim((string) ($displayName ?? ''));

        if ($name === '') {
            return (string) __('trading.menu.greeting', [], $locale);
        }

        return (string) __('trading.menu.greeting_named', ['name' => $name], $locale);
    }

    public static function replyKeyboardRows(string $locale = 'en'): array
    {
        $features = self::features();

        if ($features === []) {
            return [];
        }

        $configuredRows = config('telegram.menu.keyboard', null);

        if (! is_array($configuredRows) || $configuredRows === []) {
            return [array_map(
                static fn (array $feature): string => self::featureLabel($feature['action'], $locale, $feature['label'] ?? null),
                $features,
            )];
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

                $feature = self::featureByAction($value);

                if ($feature !== null) {
                    $labels[] = self::featureLabel($feature['action'], $locale, $feature['label'] ?? null);

                    continue;
                }

                foreach ($features as $configuredFeature) {
                    $configuredLabel = self::featureLabel(
                        $configuredFeature['action'],
                        $locale,
                        $configuredFeature['label'] ?? null,
                    );

                    if ($configuredLabel === $value || ($configuredFeature['label'] ?? null) === $value) {
                        $labels[] = $configuredLabel;

                        continue 2;
                    }
                }
            }

            if ($labels !== []) {
                $normalizedRows[] = $labels;
            }
        }

        if ($normalizedRows === []) {
            return [array_map(
                static fn (array $feature): string => self::featureLabel($feature['action'], $locale, $feature['label'] ?? null),
                $features,
            )];
        }

        return $normalizedRows;
    }

    /** @param list<string> $supportedLocales */
    public static function actionForLabel(string $label, array $supportedLocales = ['en']): ?string
    {
        $normalizedLabel = trim($label);

        foreach ($supportedLocales as $locale) {
            foreach (self::features() as $feature) {
                $featureLabel = self::featureLabel(
                    $feature['action'],
                    (string) $locale,
                    $feature['label'] ?? null,
                );

                if ($featureLabel === $normalizedLabel) {
                    return $feature['action'];
                }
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

    /** @return list<array{label?: string, action: string}> */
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

            $action = trim((string) ($feature['action'] ?? ''));

            if ($action === '') {
                continue;
            }

            $label = trim((string) ($feature['label'] ?? ''));

            $normalized[] = array_filter([
                'label' => $label !== '' ? $label : null,
                'action' => $action,
            ], static fn (mixed $value): bool => $value !== null);
        }

        return $normalized;
    }

    private static function featureByAction(string $action): ?array
    {
        foreach (self::features() as $feature) {
            if ($feature['action'] === $action) {
                return $feature;
            }
        }

        return null;
    }

    private static function featureLabel(string $action, string $locale, ?string $fallbackLabel = null): string
    {
        $actions = __('trading.menu.actions', [], $locale);

        if (is_array($actions) && isset($actions[$action]) && is_string($actions[$action])) {
            return $actions[$action];
        }

        $billingActions = __('billing.menu.actions', [], $locale);

        if (is_array($billingActions) && isset($billingActions[$action]) && is_string($billingActions[$action])) {
            return $billingActions[$action];
        }

        return $fallbackLabel ?? $action;
    }
}
