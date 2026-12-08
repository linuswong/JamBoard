<?php
declare(strict_types=1);

// Routes served by PHP's local development server. Keep source, config and data private.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/') {
    require __DIR__ . '/index.php';
    return true;
}

$pages = [
    '/login.php', '/auth-start.php', '/auth-callback.php', '/logout.php',
    '/index.php', '/edit-profile.php', '/new-post.php', '/post.php',
    '/musicians.php', '/profile.php', '/inbox.php', '/photo.php',
    '/send-request.php', '/save-musician.php', '/rsvp.php', '/rss.php', '/about.php',
];
if (in_array($path, $pages, true)
    || (is_string($path) && preg_match('~^/(?:stylesheets|scripts)/[a-zA-Z0-9_-]+\.(?:css|js)$~D', $path))) {
    return false;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Not found';
