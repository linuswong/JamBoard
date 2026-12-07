<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function database(): PDO
{
    static $database;
    return $database ??= (jamboardSetting('JAMBOARD_PG_DSN') ? postgresDatabase() : sqliteDatabase());
}

function postgresDatabase(): PDO
{
    $dsn = jamboardSetting('JAMBOARD_PG_DSN') ?: '';
    if (!str_starts_with($dsn, 'pgsql:')) {
        throw new RuntimeException('JAMBOARD_PG_DSN must be a PDO PostgreSQL DSN.');
    }
    if (preg_match('/(?:^pgsql:|[;\s])host=([\w.-]+\.(?:pooler\.supabase\.com|supabase\.co))(?=;|\s|$)/i', $dsn)
        && !preg_match('/(?:^pgsql:|[;\s])sslrootcert=/i', $dsn)) {
        $certificate = str_replace('\\', '/', __DIR__ . '/certs/supabase-prod-ca-2021.crt');
        $dsn .= ";sslrootcert='" . addcslashes($certificate, "'\\") . "'";
    }
    $connection = new PDO($dsn, jamboardSetting('JAMBOARD_PG_USER') ?: null, jamboardSetting('JAMBOARD_PG_PASSWORD') ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $connection->exec('SET search_path TO pg_catalog, jamboard');
    return $connection;
}

function sqliteDatabase(): PDO
{
    $path = jamboardSetting('JAMBOARD_DB_PATH');
    if ($path === false || $path === '') {
        $dataDirectory = getenv('LOCALAPPDATA') ?: (getenv('XDG_DATA_HOME') ?: (getenv('HOME') ? getenv('HOME') . '/.local/share' : ''));
        if ($dataDirectory === '') {
            throw new RuntimeException('Set JAMBOARD_DB_PATH to an absolute path outside the web root.');
        }
        $path = $dataDirectory . '/JamBoard/jamboard.sqlite';
    }

    $directory = dirname($path);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the Jam Board database directory.');
    }

    $connection = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $connection->exec('PRAGMA foreign_keys = ON');
    $connection->exec('PRAGMA busy_timeout = 5000');
    if ((int) $connection->query('PRAGMA user_version')->fetchColumn() < 2) {
        $connection->exec('BEGIN IMMEDIATE');
        try {
            $version = (int) $connection->query('PRAGMA user_version')->fetchColumn();
            if ($version < 2) {
                $schemaFile = $version === 0 ? '/schema.sql' : '/migrations/002-profile-preferences.sqlite.sql';
                $schema = file_get_contents(__DIR__ . $schemaFile);
                if ($schema === false) {
                    throw new RuntimeException('Could not read the Jam Board database schema.');
                }
                $connection->exec($schema);
                $connection->exec('PRAGMA user_version = 2');
            }
            $connection->exec('COMMIT');
        } catch (Throwable $error) {
            $connection->exec('ROLLBACK');
            throw $error;
        }
    }

    return $connection;
}
