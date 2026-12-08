<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';
require_once __DIR__ . '/app/events.php';
require_once __DIR__ . '/app/contact.php';

$user = requireUser();
$id = requestId($_GET, 'id');
$post = $id === null ? null : boardPost($id);
if ($post === null) {
	http_response_code(404);
} else {
	$viewer = (int) $user['id'];
	$author = (int) $post['author_id'];
	$owner = $viewer === $author;
	$isEvent = $post['type'] === 'event';
	$contact = $owner ? null : contactBetween($viewer, $author);
	$attendance = $isEvent ? eventAttendance([$post], $viewer)[$id] ?? [] : [];
	$provider = $post['clip'];
	$embed = $provider === '' ? null : musicEmbed($provider, profileDetails(musicianProfile($author) ?? [])['links'][$provider] ?? '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title><?= escape($post['title'] ?? 'Post not found') ?> | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php $currentPage = 'home'; include 'nav.php'; ?>
	<main class="page narrow">
		<a class="backLink" href="index.php">Back to the feed</a>
		<?php if ($post === null) { ?>
			<h1>Post not found</h1>
		<?php } else { ?>
			<article class="card stack">
				<div class="cardTop">
					<span class="avatarSmall" aria-hidden="true"><?= escape(initials($post['author'])) ?></span>
					<a href="profile.php?id=<?= $author ?>"><?= escape($post['author']) ?></a>
					<time class="muted" datetime="<?= escape(str_replace(' ', 'T', $post['created_at']) . 'Z') ?>"><?= escape(postDate($post['created_at'])) ?></time>
					<span class="tag"><?= escape(POST_TYPES[$post['type']]) ?></span>
				</div>
				<h1><?= escape($post['title']) ?></h1>
				<dl class="detailBoxes">
					<?php if ($isEvent) { ?>
						<div><dt>When</dt><dd><?= eventDate($post['event_at'])->format('D, M j, Y g:i a T') ?></dd></div>
						<div><dt>Where</dt><dd><?= escape($post['event_place']) ?></dd></div>
						<div><dt>Attendance</dt><dd><?= $attendance['total'] ?? 0 ?> of <?= (int) $post['event_capacity'] ?> going</dd></div>
					<?php } else { ?>
						<div><dt><?= $post['type'] === 'available' ? 'Plays' : 'Looking for' ?></dt><dd><?= escape(INSTRUMENTS[$post['instrument']] ?? 'Any instrument') ?></dd></div>
						<div><dt>Skill level</dt><dd><?= escape(LEVELS[$post['min_level']] ?? 'Any level') ?></dd></div>
						<div><dt>Commitment</dt><dd><?= escape(COMMITMENTS[$post['commitment']]) ?></dd></div>
					<?php } ?>
					<div><dt>Genre</dt><dd><?= escape(GENRES[$post['genre']]) ?></dd></div>
				</dl>
				<p><?= nl2br(escape($post['description'])) ?></p>
				<?php if ($embed !== null) { ?><iframe src="<?= escape($embed) ?>" width="100%" height="240" title="Attached music clip" loading="lazy" allowfullscreen></iframe><?php } ?>
				<?php if ($isEvent) { $rsvpReturn = 'event'; include __DIR__ . '/app/rsvp-form.php'; } ?>
			</article>
			<?php if (!$owner && !$isEvent) { ?>
				<?php if ($contact === null) { ?>
					<form id="reply" class="card stack highlight" method="post" action="send-request.php">
						<h2>Reply to <?= escape($post['author']) ?></h2>
						<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
						<input type="hidden" name="post_id" value="<?= $id ?>"/>
						<input type="hidden" name="to_id" value="<?= $author ?>"/>
						<div class="field"><label for="message">Introduce yourself</label>
							<textarea id="message" name="message" rows="4" maxlength="1000" required></textarea></div>
						<p class="hint">Your reply sends a contact request. Campus emails are shared after acceptance.</p>
						<button class="btn btnPrimary" type="submit">Send reply</button>
					</form>
				<?php } else { ?>
					<div class="card"><a class="btn" href="inbox.php<?= $contact['status'] === 'accepted' ? '?c=' . (int) $contact['id'] : '' ?>"><?= $contact['status'] === 'accepted' ? 'Open conversation' : 'View contact request' ?></a></div>
				<?php } ?>
			<?php } ?>
		<?php } ?>
	</main>
	<?php include 'footer.php'; ?>
</body>
</html>
