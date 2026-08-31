<?php

declare(strict_types=1);

function env(string $key, ?string $default = null): ?string
{
    $value = getenv($key);

    if ($value !== false) {
        return $value;
    }

    static $loaded = false;
    static $variables = [];

    if (!$loaded) {
        $loaded = true;

        $envFile = dirname(__DIR__) . '/.env';

        if (is_file($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

            foreach ($lines as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                if (!str_contains($line, '=')) {
                    continue;
                }

                [$name, $envValue] = explode('=', $line, 2);

                $name = trim($name);
                $envValue = trim($envValue);

                if (
                    strlen($envValue) >= 2 &&
                    (
                        ($envValue[0] === '"' && $envValue[-1] === '"') ||
                        ($envValue[0] === "'" && $envValue[-1] === "'")
                    )
                ) {
                    $envValue = substr($envValue, 1, -1);
                }

                $variables[$name] = $envValue;
            }
        }
    }

    return $variables[$key] ?? $default;
}