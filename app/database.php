<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function database(): PDO
{
    static $db = null;
    if ($db !== null) {
        return $db;
    }

    $dsn = jamboardSetting('JAMBOARD_PG_DSN') ?: '';
    if (!str_starts_with($dsn, 'pgsql:')) {
        throw new RuntimeException('Set JAMBOARD_PG_DSN to your Supabase PostgreSQL DSN in .env.');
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
    return $db = $connection;
}
