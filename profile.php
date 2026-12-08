<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';
require_once __DIR__ . '/app/contact.php';

$user = requireUser();
$viewer = (int) $user['id'];
$id = requestId($_GET, 'id');
$person = $id === null ? null : musicianProfile($id);
if ($person === null) {
	http_response_code(404);
} else {
	$preferences = decodePreferences($person);
	$details = profileDetails($person);
	$contact = $id === $viewer ? null : contactBetween($viewer, $id);
	$saved = $id !== $viewer && isSavedMusician($viewer, $id);
	$posts = boardPosts(authorId: $id, limit: 10);
	$players = [];
	foreach (['spotify', 'soundcloud', 'youtube'] as $provider) {
		$embed = musicEmbed($provider, $details['links'][$provider] ?? '');
		if ($embed !== null) {
			$players[PROFILE_LINKS[$provider]] = $embed;
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title><?= escape($person['name'] ?? 'Musician not found') ?> | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php $currentPage = 'musicians'; include 'nav.php'; ?>
	<main class="page">
		<?php if ($person === null) { ?>
			<h1>Musician not found</h1>
			<a class="btn" href="musicians.php">Browse musicians</a>
		<?php } else { ?>
			<section class="profileHead">
				<?php musicianAvatar($person, 'round avatarLarge'); ?>
				<div class="profileName">
					<h1><?= escape($person['name']) ?></h1>
					<p class="lead"><?= escape(musicianSummary($preferences)) ?></p>
					<?php if ($person['class_year'] !== '') { ?><p class="muted">Class of <?= escape($person['class_year']) ?></p><?php } ?>
				</div>
				<div class="actions">
					<?php if ($id === $viewer) { ?>
						<a class="btn btnPrimary" href="edit-profile.php">Edit profile</a>
					<?php } else { ?>
						<?php if ($contact === null) { ?>
							<form method="post" action="send-request.php">
								<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
								<input type="hidden" name="to_id" value="<?= $id ?>"/>
								<button class="btn btnPrimary" type="submit">Send a request</button>
							</form>
						<?php } else { ?>
							<a class="btn" href="inbox.php<?= $contact['status'] === 'accepted' ? '?c=' . (int) $contact['id'] : '' ?>"><?= $contact['status'] === 'accepted' ? 'Message' : 'View request' ?></a>
						<?php } ?>
						<form method="post" action="save-musician.php">
							<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
							<input type="hidden" name="profile_id" value="<?= $id ?>"/>
							<button class="btn" type="submit" name="action" value="<?= $saved ? 'remove' : 'save' ?>"><?= $saved ? 'Remove from saved' : 'Save' ?></button>
						</form>
					<?php } ?>
				</div>
			</section>
			<?php if ($details['links'] !== []) { ?>
				<section class="card linksRow"><h2>Find <?= escape($person['name']) ?> on</h2>
					<ul class="chipList">
						<?php foreach ($details['links'] as $provider => $url) { if (validProfileLink($provider, $url)) { ?>
							<li><a class="chip" href="<?= escape($url) ?>" target="_blank" rel="noopener noreferrer"><?= escape(PROFILE_LINKS[$provider]) ?></a></li>
						<?php } } ?>
					</ul>
				</section>
			<?php } ?>
			<div class="withSidebar">
				<div class="mainColumn">
					<?php if ($person['bio'] !== '') { ?><section class="card"><h2>About</h2><p><?= nl2br(escape($person['bio'])) ?></p></section><?php } ?>
					<?php if ($players !== []) { ?>
						<section class="card"><h2>Listen</h2>
							<?php foreach ($players as $label => $embed) { ?><iframe src="<?= escape($embed) ?>" width="100%" height="240" title="<?= escape($label . ' player') ?>" loading="lazy" allowfullscreen></iframe><?php } ?>
						</section>
					<?php } ?>
					<section class="card"><h2>Posts and events</h2>
						<?php if ($posts === []) { ?><p class="muted">No posts yet.</p><?php } ?>
						<ul class="plainList">
							<?php foreach ($posts as $post) { ?>
								<li><a class="listRow" href="post.php?id=<?= (int) $post['id'] ?>"><span><?= escape($post['title']) ?></span><span class="muted"><?= escape(postDate($post['created_at'])) ?></span></a></li>
							<?php } ?>
						</ul>
					</section>
				</div>
				<aside class="card sidebar"><h2>At a glance</h2>
					<dl class="glance">
						<dt>Instruments</dt><dd><?= escape(musicianSummary($preferences) ?: 'None listed') ?></dd>
						<dt>Genres</dt><dd><?= escape(implode(', ', array_intersect_key(GENRES, array_flip($preferences['genres']))) ?: 'None listed') ?></dd>
						<?php if ($details['looking_for'] !== []) { ?><dt>Looking for</dt><dd><?= escape(implode(', ', array_intersect_key(LOOKING_FOR, array_flip($details['looking_for'])))) ?></dd><?php } ?>
						<?php if (isset(COMMITMENTS[$details['commitment']])) { ?><dt>Time</dt><dd><?= escape(COMMITMENTS[$details['commitment']]) ?></dd><?php } ?>
						<?php if ($details['free'] !== []) { ?><dt>Free</dt><dd><?= escape(implode(', ', array_intersect_key(availabilityOptions(), array_flip($details['free'])))) ?></dd><?php } ?>
					</dl>
					<?php if ($id !== $viewer) { ?><p class="hint">Campus email is shared in the inbox after a request is accepted.</p><?php } ?>
				</aside>
			</div>
		<?php } ?>
	</main>
	<?php include 'footer.php'; ?>
</body>
</html>
