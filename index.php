<?php
declare(strict_types=1);
require_once __DIR__ . '/app/events.php';

$user = requireUser();
$feedTabs = ['' => 'All', 'wanted' => 'Musicians wanted', 'available' => 'Musicians available', 'event' => 'Events'];
$instrumentOptions = ['' => 'Any instrument', 'any' => 'Open to any instrument'] + INSTRUMENTS;
$genreOptions = ['' => 'Any genre'] + GENRES;
$levelOptions = ['' => 'Any level', 'any' => 'No level requirement'] + LEVELS;
$type = inputText($_GET, 'type');
$instrument = inputText($_GET, 'instrument');
$genre = inputText($_GET, 'genre');
$level = inputText($_GET, 'level');
$sort = inputText($_GET, 'sort') === 'match' ? 'match' : 'newest';
$type = isset($feedTabs[$type]) ? $type : '';
$instrument = isset($instrumentOptions[$instrument]) ? $instrument : '';
$genre = isset($genreOptions[$genre]) ? $genre : '';
$level = isset($levelOptions[$level]) ? $level : '';
$posts = boardPosts($instrument, $genre, $type, $level);

if ($sort === 'match' && $posts !== []) {
	$preferences = decodePreferences($user);
	// The query starts in newest order. PHP preserves that order when scores tie.
	usort($posts, static fn(array $left, array $right): int =>
		wantedMatchScore($right, $preferences) <=> wantedMatchScore($left, $preferences));
}

$pageSize = 10;
$pageCount = max(1, (int) ceil(count($posts) / $pageSize));
$page = min(requestId($_GET, 'page') ?? 1, $pageCount);
$visiblePosts = array_slice($posts, ($page - 1) * $pageSize, $pageSize);
$attendanceById = eventAttendance($visiblePosts, (int) $user['id']);
$feedFilters = array_filter(['instrument' => $instrument, 'genre' => $genre, 'level' => $level, 'sort' => $sort === 'match' ? $sort : '']);
$feedQuery = array_filter(['type' => $type] + $feedFilters);
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Home | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
		<?php if (isset(INSTRUMENTS[$instrument])) { ?><link rel="alternate" type="application/rss+xml" href="rss.php?instrument=<?= escape($instrument) ?>" title="<?= escape(INSTRUMENTS[$instrument]) ?> wanted"/><?php } ?>
	</head>
	<body>
		<?php $currentPage = 'home'; include 'nav.php'; ?>
		<main class="page narrow">
			<div class="pageHead">
				<h1>Posts and events</h1>
				<a class="btn" href="new-post.php<?= $type !== '' ? '?type=' . escape($type) : '' ?>">+ New post or event</a>
			</div>
			<nav class="tabs" aria-label="What to show">
				<?php foreach ($feedTabs as $tab => $label) {
					$query = http_build_query(array_filter(['type' => $tab] + $feedFilters));
					$tabUrl = 'index.php' . ($query !== '' ? '?' . $query : '');
				?>
					<a class="tab<?= $tab === $type ? ' active' : '' ?>"<?= $tab === $type ? ' aria-current="page"' : '' ?> href="<?= escape($tabUrl) ?>"><?= escape($label) ?></a>
				<?php } ?>
			</nav>
			<form class="filters" method="get" action="index.php">
				<?php if ($type !== '') { ?><input type="hidden" name="type" value="<?= escape($type) ?>"/><?php } ?>
				<div class="field"><label for="instrument">Instrument</label>
					<select id="instrument" name="instrument"><?php optionList($instrumentOptions, $instrument); ?></select></div>
				<div class="field"><label for="genre">Genre</label>
					<select id="genre" name="genre"><?php optionList($genreOptions, $genre); ?></select></div>
				<div class="field"><label for="level">Level</label>
					<select id="level" name="level"><?php optionList($levelOptions, $level); ?></select></div>
				<div class="field"><label for="sort">Sort by</label>
					<select id="sort" name="sort"><?php optionList(['newest' => 'Newest', 'match' => 'Best match for me'], $sort); ?></select></div>
				<button class="btn" type="submit">Apply</button>
			</form>
			<?php if (isset(INSTRUMENTS[$instrument])) { ?><p><a href="rss.php?instrument=<?= escape($instrument) ?>">RSS for <?= escape(INSTRUMENTS[$instrument]) ?> wanted posts</a></p><?php } ?>

			<section id="feed" aria-label="Posts and events">
				<?php if ($visiblePosts === []) { ?><p class="card">No <?= $type === 'event' ? 'events' : 'posts' ?> found.</p><?php } ?>
				<?php foreach ($visiblePosts as $post) {
					$postUrl = 'post.php?id=' . (int) $post['id'];
					$profileUrl = 'profile.php?id=' . (int) $post['author_id'];
					if ($post['type'] === 'event') {
						$date = eventDate($post['event_at']);
						$attendance = $attendanceById[$post['id']] ?? [];
						$rsvpReturn = 'feed';
				?>
						<article class="card event">
							<time class="dateBox" datetime="<?= $date->format(DATE_ATOM) ?>">
								<span class="month"><?= $date->format('M') ?></span><span class="day"><?= $date->format('j') ?></span>
							</time>
							<div class="eventInfo">
								<h2><a href="<?= $postUrl ?>"><?= escape($post['title']) ?></a> <span class="tag">Event</span></h2>
								<p class="muted"><?= $date->format('D g:i a T') ?>, <?= escape($post['event_place']) ?>, hosted by <a href="<?= $profileUrl ?>"><?= escape($post['author']) ?></a></p>
								<p class="muted"><?= $attendance['total'] ?? 0 ?> of <?= (int) $post['event_capacity'] ?> going</p>
							</div>
							<?php include __DIR__ . '/app/rsvp-form.php'; ?>
						</article>
					<?php } else { ?>
						<article class="card post">
							<div class="cardTop">
								<span class="avatarSmall" aria-hidden="true"><?= escape(initials($post['author'])) ?></span>
								<a href="<?= $profileUrl ?>"><?= escape($post['author']) ?></a>
								<time class="muted" datetime="<?= escape(str_replace(' ', 'T', $post['created_at']) . 'Z') ?>"><?= escape(postDate($post['created_at'])) ?></time>
								<span class="tag"><?= $post['type'] === 'available' ? 'Available' : 'Wanted' ?></span>
							</div>
							<h2><a href="<?= $postUrl ?>"><?= escape($post['title']) ?></a></h2>
							<ul class="facts">
								<li><strong><?= $post['type'] === 'available' ? 'Plays:' : 'Looking for:' ?></strong> <?= escape(INSTRUMENTS[$post['instrument']] ?? 'Any instrument') ?></li>
								<li><strong>Genre:</strong> <?= escape(GENRES[$post['genre']]) ?></li>
								<li><strong><?= $post['type'] === 'available' ? 'Level:' : 'Minimum level:' ?></strong> <?= escape(LEVELS[$post['min_level']] ?? 'Any level') ?></li>
							</ul>
							<p class="muted"><?= escape($post['description']) ?></p>
						</article>
					<?php } ?>
				<?php } ?>
			</section>

			<?php if ($pageCount > 1) { ?>
				<nav class="loadMore" aria-label="Feed pages">
					<?php if ($page > 1) { ?><a class="btn" href="index.php?<?= escape(http_build_query($feedQuery + ['page' => $page - 1])) ?>">Previous</a><?php } ?>
					<?php if ($page < $pageCount) { ?><a class="btn" href="index.php?<?= escape(http_build_query($feedQuery + ['page' => $page + 1])) ?>">Next</a><?php } ?>
				</nav>
			<?php } ?>
		</main>
		<?php include 'footer.php'; ?>
	</body>
</html>
