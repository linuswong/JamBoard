<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/database.php';

if ($argc !== 2 || !is_file($argv[1])) {
    fwrite(STDERR, "Usage: php scripts/import-sqlite.php /absolute/path/to/jamboard.sqlite\n");
    exit(1);
}

$tables = [
    'users' => 'id, google_subject, name, email, profile_saved, class_year, bio, instruments, genres',
    'wanted_posts' => 'id, author_id, title, description, instrument, min_level, genre, commitment, created_at',
];

try {
    $source = new PDO('sqlite:' . realpath($argv[1]), null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
    ]);
    $source->exec('PRAGMA busy_timeout = 5000');
    $source->beginTransaction();
    $sourceVersion = (int) $source->query('PRAGMA user_version')->fetchColumn();
    if (!in_array($sourceVersion, [1, 2], true)) {
        throw new RuntimeException('The source file is not a JamBoard SQLite database at schema version 1 or 2.');
    }

    $target = postgresDatabase();
    $target->beginTransaction();
    $target->exec("SET LOCAL lock_timeout = '5s'");
    $target->exec('LOCK TABLE ' . implode(', ', array_keys($tables)) . ' IN ACCESS EXCLUSIVE MODE');
    $counts = [];
    foreach ($tables as $table => $columns) {
        if ((int) $target->query("SELECT COUNT(*) FROM {$table}")->fetchColumn() !== 0) {
            throw new RuntimeException("Destination table {$table} contains records. Import into an empty JamBoard schema.");
        }
        $placeholders = implode(', ', array_fill(0, count(explode(',', $columns)), '?'));
        $insert = $target->prepare("INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})");
        $query = "SELECT {$columns} FROM {$table}";
        if ($table === 'users' && $sourceVersion === 1) {
            $query = 'SELECT u.id, u.google_subject, u.name, u.email, u.profile_saved, u.class_year, u.bio,
                (SELECT json_group_object(i.instrument, i.level) FROM profile_instruments AS i WHERE i.user_id = u.id),
                (SELECT json_group_array(g.genre) FROM profile_genres AS g WHERE g.user_id = u.id)
                FROM users AS u';
        }
        $rows = $source->query($query);
        $counts[$table] = 0;
        while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
            $insert->execute($row);
            $counts[$table]++;
        }
    }

    foreach (['users', 'wanted_posts'] as $table) {
        $target->query("SELECT setval(pg_get_serial_sequence('jamboard.{$table}', 'id'),
            COALESCE(MAX(id), 1), COUNT(*) > 0) FROM {$table}")->closeCursor();
    }
    $target->commit();
    $source->commit();
    foreach ($counts as $table => $count) {
        echo "{$table}: {$count}\n";
    }
} catch (Throwable $error) {
    if (isset($target) && $target->inTransaction()) {
        $target->rollBack();
    }
    if (isset($source) && $source->inTransaction()) {
        $source->rollBack();
    }
    $message = $error instanceof PDOException ? 'Database error (SQLSTATE ' . $error->getCode() . ').' : $error->getMessage();
    fwrite(STDERR, "Import failed: {$message}\n");
    exit(1);
}
