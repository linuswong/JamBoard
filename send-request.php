<?php
declare(strict_types=1);
require_once __DIR__ . '/app/contact.php';
require_once __DIR__ . '/app/people.php';

$user = requireUser();
requireFormPost();
$sender = (int) $user['id'];
$recipient = requestId($_POST, 'to_id');
$postId = requestId($_POST, 'post_id');
$note = inputText($_POST, 'message');
if (array_key_exists('post_id', $_POST) && $postId === null) {
    http_response_code(422);
    exit('Choose a valid post.');
}
$post = $postId === null ? null : boardPost($postId);
if ($recipient === null || $recipient === $sender || musicianProfile($recipient) === null
    || ($postId !== null && (!$post || (int) $post['author_id'] !== $recipient))) {
    http_response_code(404);
    exit('That musician or post could not be found.');
}
if (!validText($note, 1000, min: $postId === null ? 0 : 1)) {
    setNotice('Enter a message of up to 1,000 characters.');
    redirectTo($postId === null ? 'profile.php?id=' . $recipient : 'post.php?id=' . $postId);
}
$sent = sendContactRequest($sender, $recipient, $postId, $note);
setNotice($sent ? 'Contact request sent.' : 'There is already a contact request for this musician. You can check it in your inbox.');
redirectTo('inbox.php');
