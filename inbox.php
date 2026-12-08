<?php
declare(strict_types=1);
require_once __DIR__ . '/app/contact.php';

$user = requireUser();
$userId = (int) $user['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	requireCsrf();
	$action = inputText($_POST, 'action');
	if (in_array($action, ['accept', 'decline'], true)) {
		$id = requestId($_POST, 'request_id');
		if ($id === null || !respondToContact($id, $userId, $action === 'accept' ? 'accepted' : 'declined')) {
			http_response_code(404);
			exit('That pending request could not be found.');
		}
		setNotice($action === 'accept' ? 'Request accepted.' : 'Request declined.');
		redirectTo($action === 'accept' ? 'inbox.php?c=' . $id : 'inbox.php');
	}

	$id = requestId($_POST, 'conversation');
	$text = inputText($_POST, 'text');
	if ($id === null) {
		http_response_code(404);
		exit('That conversation could not be found.');
	}
	if (!validText($text, 2000, min: 1)) {
		setNotice('Enter a message between 1 and 2,000 characters.');
	} elseif (!sendMessage($id, $userId, $text)) {
		http_response_code(404);
		exit('That conversation could not be found.');
	}
	redirectTo('inbox.php?c=' . $id . '#thread');
}

$requests = inboxRequests($userId);
$incoming = array_filter($requests, static fn(array $request): bool => $request['status'] === 'pending' && (int) $request['recipient_id'] === $userId);
$conversations = array_values(array_filter($requests, static fn(array $request): bool => $request['status'] === 'accepted'));
$history = array_filter($requests, static fn(array $request): bool => $request['status'] === 'declined'
	|| ($request['status'] === 'pending' && (int) $request['sender_id'] === $userId));
$conversationId = requestId($_GET, 'c');
if (isset($_GET['c']) && $conversationId === null) {
	http_response_code(404);
} elseif ($conversationId === null && $conversations !== []) {
	$conversationId = (int) $conversations[0]['id'];
}
$conversation = $conversationId === null ? null : inboxConversation($conversationId, $userId);
if ($conversationId !== null && $conversation === null) {
	http_response_code(404);
}
$messages = $conversation === null ? [] : conversationMessages($conversationId, $userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title>Inbox | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php $currentPage = 'inbox'; include 'nav.php'; ?>
	<main class="page">
		<h1>Inbox</h1>
		<div class="card inbox">
			<aside class="inboxList" aria-label="Requests and conversations">
				<h2 class="listHeading">Requests (<?= count($incoming) ?>)</h2>
				<?php if ($incoming === []) { ?><p class="muted">No incoming requests.</p><?php } ?>
				<?php foreach ($incoming as $request) { ?>
					<div class="request">
						<p><strong><a href="profile.php?id=<?= (int) $request['sender_id'] ?>"><?= escape($request['sender_name']) ?></a></strong>
							<span class="muted"><?= $request['post_title'] ? 'replied to ' . escape($request['post_title']) : 'wants to connect' ?></span></p>
						<?php if ($request['note'] !== '') { ?><p><?= nl2br(escape($request['note'])) ?></p><?php } ?>
						<form class="requestButtons" method="post" action="inbox.php">
							<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
							<input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"/>
							<button class="btn btnPrimary" type="submit" name="action" value="accept">Accept</button>
							<button class="btn" type="submit" name="action" value="decline">Decline</button>
						</form>
					</div>
				<?php } ?>
				<?php if ($history !== []) { ?>
					<h2 class="listHeading">Request history</h2>
					<?php foreach ($history as $request) {
						$name = (int) $request['sender_id'] === $userId ? $request['recipient_name'] : $request['sender_name'];
					?>
						<p class="request"><strong><?= escape($name) ?></strong> <span class="muted"><?= $request['status'] === 'pending' ? 'Pending' : 'Declined' ?></span></p>
					<?php } ?>
				<?php } ?>
				<h2 class="listHeading">Messages</h2>
				<?php if ($conversations === []) { ?><p class="muted">No conversations yet.</p><?php } ?>
				<?php foreach ($conversations as $entry) {
					$name = (int) $entry['sender_id'] === $userId ? $entry['recipient_name'] : $entry['sender_name'];
				?>
					<a class="conversation<?= (int) $entry['id'] === $conversationId ? ' selected' : '' ?>" href="inbox.php?c=<?= (int) $entry['id'] ?>"><strong><?= escape($name) ?></strong></a>
				<?php } ?>
			</aside>
			<section class="thread" aria-label="Conversation">
				<?php if ($conversation === null) { ?>
					<p class="muted"><?= isset($_GET['c']) ? 'Conversation not found.' : 'Accept a contact request to start messaging.' ?></p>
				<?php } else { ?>
					<div class="threadHead">
						<p><strong><?= escape($conversation['person_name']) ?></strong> <span class="muted"><?= escape($conversation['person_email']) ?></span></p>
						<a href="profile.php?id=<?= (int) $conversation['person_id'] ?>">View profile</a>
					</div>
					<div id="thread" class="messages">
						<?php if ($conversation['note'] !== '') { ?>
							<p class="msg<?= (int) $conversation['sender_id'] === $userId ? ' mine' : '' ?>"><?= nl2br(escape($conversation['note'])) ?></p>
						<?php } ?>
						<?php foreach ($messages as $message) { ?>
							<p class="msg<?= (int) $message['sender_id'] === $userId ? ' mine' : '' ?>"><?= nl2br(escape($message['body'])) ?></p>
						<?php } ?>
					</div>
					<form class="messageForm" method="post" action="inbox.php">
						<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
						<input type="hidden" name="conversation" value="<?= $conversationId ?>"/>
						<div class="field grow"><label for="messageText">Message</label>
							<textarea id="messageText" name="text" rows="2" maxlength="2000" required></textarea></div>
						<button class="btn btnPrimary" type="submit">Send</button>
					</form>
				<?php } ?>
			</section>
		</div>
	</main>
	<?php include 'footer.php'; ?>
</body>
</html>
