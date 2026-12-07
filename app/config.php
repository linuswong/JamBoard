<?php
declare(strict_types=1);

function jamboardSetting(string $name): string|false
{
    $value = getenv($name);
    if ($value !== false) {
        return $value;
    }

    static $settings;
    $root = dirname(__DIR__);
    if ($settings === null) {
        $settings = [];
        if (is_file($root . '/.env') && is_file($root . '/vendor/autoload.php')) {
            require_once $root . '/vendor/autoload.php';
            try {
                $settings = Dotenv\Dotenv::createArrayBacked($root)->safeLoad();
            } catch (Dotenv\Exception\InvalidFileException) {
                throw new RuntimeException('Jam Board could not read .env. Check its format against .env.example.');
            }
        }
    }

    return $settings[$name] ?? false;
}
