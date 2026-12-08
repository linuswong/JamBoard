<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';
require_once __DIR__ . '/app/events.php';

$user = requireUser();
$type = inputText($_GET, 'type');
$post = [
	'type' => isset(POST_TYPES[$type]) ? $type : 'wanted',
	'title' => '', 'description' => '', 'instrument' => 'any',
	'min_level' => 'any', 'genre' => 'blues', 'commitment' => 'one_time', 'clip' => '',
];
$event = ['event_date' => '', 'event_time' => '', 'event_place' => '', 'event_spots' => ''];
$postInstruments = ['any' => 'Any instrument'] + INSTRUMENTS;
$postLevels = ['any' => 'Any level'] + LEVELS;
$links = profileDetails($user)['links'];
$clipOptions = ['' => 'No clip'];
foreach (['spotify', 'soundcloud', 'youtube'] as $provider) {
	if (musicEmbed($provider, $links[$provider] ?? '') !== null) {
		$clipOptions[$provider] = PROFILE_LINKS[$provider];
	}
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	requireCsrf();
	foreach (array_keys($post) as $field) {
		if ($field !== 'type' || isset($_POST['type'])) {
			$post[$field] = inputText($_POST, $field);
		}
	}
	foreach (array_keys($event) as $field) {
		$event[$field] = inputText($_POST, $field);
	}
	if (!validText($post['title'], 80, min: 1)) {
		$errors[] = 'Enter a title between 1 and 80 characters.';
	}
	if (!validText($post['description'], 3000, min: 1)) {
		$errors[] = 'Enter a description between 1 and 3,000 characters.';
	}
	if (!isset(POST_TYPES[$post['type']], $postInstruments[$post['instrument']], $postLevels[$post['min_level']],
		GENRES[$post['genre']], COMMITMENTS[$post['commitment']], $clipOptions[$post['clip']])) {
		$errors[] = 'Choose a listed post type, instrument, level, genre, commitment, and clip.';
	}
	if ($post['type'] === 'event') {
		$eventAt = $event['event_date'] . ' ' . $event['event_time'];
		$date = preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}\z/', $eventAt)
			? DateTimeImmutable::createFromFormat('!Y-m-d H:i', $eventAt, new DateTimeZone('America/Los_Angeles')) : false;
		$capacity = filter_var($event['event_spots'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
		if (!$date || $date->format('Y-m-d H:i') !== $eventAt || $date <= new DateTimeImmutable('now')) {
			$errors[] = 'Enter a future event date and time.';
		}
		if (!validText($event['event_place'], 150, min: 1) || strpbrk($event['event_place'], "\r\n") !== false || $capacity === false) {
			$errors[] = 'Enter a location and a capacity from 1 to 10,000.';
		}
		$post += ['event_at' => $eventAt, 'event_place' => $event['event_place'], 'event_capacity' => $capacity];
	}
	if ($errors === []) {
		$id = createBoardPost((int) $user['id'], $post);
		redirectTo('post.php?id=' . $id);
	}
	http_response_code(422);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title>New post | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php $currentPage = 'home'; include 'nav.php'; ?>
	<main class="page narrow">
		<a class="backLink" href="index.php">Back to the feed</a>
		<form class="card stack" method="post" action="new-post.php">
			<h1>Create a post or event</h1>
			<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
			<?php if ($errors !== []) { ?><ul class="banner" role="alert">
				<?php foreach ($errors as $error) { ?><li><?= escape($error) ?></li><?php } ?>
			</ul><?php } ?>
			<fieldset>
				<legend>What kind of post?</legend>
				<div class="choiceRow">
					<?php foreach (POST_TYPES as $value => $label) { ?>
						<label class="choice"><input type="radio" name="type" value="<?= $value ?>"<?= $value === 'event' ? ' id="typeEvent"' : '' ?> onchange="showEventFields()"<?= $post['type'] === $value ? ' checked' : '' ?>/> <?= escape($label) ?></label>
					<?php } ?>
				</div>
			</fieldset>
			<div class="field">
				<label for="title">Title <span class="red">*</span></label>
				<input type="text" id="title" name="title" maxlength="80" value="<?= escape($post['title']) ?>" placeholder="Bassist wanted for a blues trio" required/>
				<p class="hint">Wanted post titles appear in public instrument feeds.</p>
			</div>
			<fieldset id="eventFields" class="stack"<?= $post['type'] !== 'event' ? ' hidden' : '' ?>>
				<legend>Event details</legend>
				<div class="row">
					<div class="field grow"><label for="eventDate">Date</label><input id="eventDate" name="event_date" type="date" value="<?= escape($event['event_date']) ?>"/></div>
					<div class="field grow"><label for="eventTime">Time (Pacific)</label><input id="eventTime" name="event_time" type="time" value="<?= escape($event['event_time']) ?>"/></div>
				</div>
				<div class="row">
					<div class="field grow"><label for="eventPlace">Location</label><input id="eventPlace" name="event_place" maxlength="150" value="<?= escape($event['event_place']) ?>"/></div>
					<div class="field grow"><label for="eventSpots">Capacity</label><input id="eventSpots" name="event_spots" type="number" min="1" max="10000" value="<?= escape($event['event_spots']) ?>"/></div>
				</div>
			</fieldset>
			<div class="row">
				<div class="field grow"><label for="instrument">Instrument</label>
					<select id="instrument" name="instrument"><?php optionList($postInstruments, $post['instrument']); ?></select></div>
				<div class="field grow"><label for="minLevel">Skill level</label>
					<select id="minLevel" name="min_level"><?php optionList($postLevels, $post['min_level']); ?></select></div>
			</div>
			<div class="row">
				<div class="field grow"><label for="genre">Genre</label>
					<select id="genre" name="genre"><?php optionList(GENRES, $post['genre']); ?></select></div>
				<div class="field grow"><label for="commitment">Commitment</label>
					<select id="commitment" name="commitment"><?php optionList(COMMITMENTS, $post['commitment']); ?></select></div>
			</div>
			<div class="field"><label for="description">Description <span class="red">*</span></label>
				<textarea id="description" name="description" rows="5" maxlength="3000" placeholder="What you play and when you practice" required><?= escape($post['description']) ?></textarea></div>
			<?php if (count($clipOptions) > 1) { ?><div class="field"><label for="clip">Attach a clip</label>
				<select id="clip" name="clip"><?php optionList($clipOptions, $post['clip']); ?></select></div><?php } ?>
			<div class="formActions"><a class="btn" href="index.php">Cancel</a><button class="btn btnPrimary" type="submit">Publish</button></div>
		</form>
	</main>
	<?php include 'footer.php'; ?>
	<script src="scripts/main.js"></script>
	<script>showEventFields();</script>
</body>
</html>
