<?php
declare(strict_types=1);
require_once __DIR__ . '/app/events.php';

$user = requireUser();
requireFormPost();
$id = requestId($_POST, 'post_id');
$action = inputText($_POST, 'action');
if ($id === null || !in_array($action, ['join', 'cancel'], true)) {
    http_response_code(422);
    exit('Choose a valid event and RSVP action.');
}
setNotice(changeRsvp($id, (int) $user['id'], $action === 'join'));
redirectTo(inputText($_POST, 'return') === 'event' ? 'post.php?id=' . $id : 'index.php?type=event');
