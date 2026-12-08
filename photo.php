<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';

requireUser();
$query = database()->prepare("SELECT photo, photo_type FROM users WHERE id = ? AND photo_type <> ''");
$query->execute([requestId($_GET, 'id')]);
$row = $query->fetch();
if (!$row || !in_array($row['photo_type'], PHOTO_TYPES, true) || ($photo = base64_decode($row['photo'], true)) === false) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $row['photo_type']);
header('X-Content-Type-Options: nosniff');
echo $photo;
