<?php
declare(strict_types=1);

function jamboardSetting(string $name): string|false
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    static $settings = null;
    if ($settings === null) {
        $file = dirname(__DIR__) . '/.env';
        $loaded = is_file($file) ? @parse_ini_file($file, false, INI_SCANNER_RAW) : [];
        if ($loaded === false) {
            throw new RuntimeException('Jam Board could not read .env.');
        }
        $settings = $loaded;
    }

    return is_string($settings[$name] ?? null) ? $settings[$name] : false;
}
