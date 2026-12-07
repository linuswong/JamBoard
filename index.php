<?php
declare(strict_types=1);
require_once __DIR__ . '/app/board.php';

$user = requireUser();
$instrument = inputText($_GET, 'instrument');
$genre = inputText($_GET, 'genre');
$sort = inputText($_GET, 'sort') === 'match' ? 'match' : 'newest';
$instrumentOptions = ['' => 'Any instrument', 'any' => 'Open to any instrument'] + INSTRUMENTS;
$genreOptions = ['' => 'Any genre'] + GENRES;
$instrument = isset($instrumentOptions[$instrument]) ? $instrument : '';
$genre = isset($genreOptions[$genre]) ? $genre : '';
$posts = wantedPosts($instrument, $genre);

if ($sort === 'match') {
	$preferences = profilePreferences((int) $user['id']);
	// The query starts in newest order. PHP preserves that order when scores tie.
	usort($posts, static fn(array $left, array $right): int =>
		wantedMatchScore($right, $preferences) <=> wantedMatchScore($left, $preferences));
}

$pageSize = 10;
$pageCount = max(1, (int) ceil(count($posts) / $pageSize));
$page = filter_var(inputText($_GET, 'page'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$page = min($page, $pageCount);
$visiblePosts = array_slice($posts, ($page - 1) * $pageSize, $pageSize);
$feedQuery = ['instrument' => $instrument, 'genre' => $genre, 'sort' => $sort];
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Home | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php $currentPage = 'home'; include 'nav.php'; ?>
		<main class="page narrow">
			<div class="pageHead">
				<h1>Musicians wanted</h1>
				<a class="btn" href="new-post.php">+ New post</a>
			</div>
			<form class="filters" method="get" action="index.php">
				<div class="field">
					<label for="instrument">Instrument</label>
					<select id="instrument" name="instrument"><?php optionList($instrumentOptions, $instrument); ?></select>
				</div>
				<div class="field">
					<label for="genre">Genre</label>
					<select id="genre" name="genre"><?php optionList($genreOptions, $genre); ?></select>
				</div>
				<div class="field">
					<label for="sort">Sort by</label>
					<select id="sort" name="sort"><?php optionList(['newest' => 'Newest', 'match' => 'Best match for me'], $sort); ?></select>
				</div>
				<button class="btn" type="submit">Apply</button>
			</form>

			<section id="feed" aria-label="Wanted posts">
				<?php if ($visiblePosts === []) { ?>
					<p class="card">No wanted posts found.</p>
				<?php } ?>
				<?php foreach ($visiblePosts as $post) { ?>
					<?php $postUrl = 'post.php?id=' . (int) $post['id']; ?>
					<article class="card post">
						<div class="cardTop">
							<span class="avatarSmall" aria-hidden="true"><?= escape(initials($post['author'])) ?></span>
							<span><?= escape($post['author']) ?></span>
							<time class="muted" datetime="<?= escape(str_replace(' ', 'T', $post['created_at']) . 'Z') ?>"><?= escape(postDate($post['created_at'])) ?></time>
							<span class="tag">Wanted</span>
						</div>
						<h2><a href="<?= $postUrl ?>"><?= escape($post['title']) ?></a></h2>
						<ul class="facts">
							<li><strong>Looking for:</strong> <?= escape(INSTRUMENTS[$post['instrument']] ?? 'Any instrument') ?></li>
							<li><strong>Genre:</strong> <?= escape(GENRES[$post['genre']]) ?></li>
							<li><strong>Minimum level:</strong> <?= escape(LEVELS[$post['min_level']] ?? 'Any level') ?></li>
						</ul>
						<p class="muted"><?= escape($post['description']) ?></p>
					</article>
				<?php } ?>
			</section>

			<?php if ($pageCount > 1) { ?>
				<nav class="loadMore" aria-label="Feed pages">
					<?php if ($page > 1) { ?>
						<a class="btn" href="index.php?<?= escape(http_build_query($feedQuery + ['page' => $page - 1])) ?>">Previous</a>
					<?php } ?>
					<?php if ($page < $pageCount) { ?>
						<a class="btn" href="index.php?<?= escape(http_build_query($feedQuery + ['page' => $page + 1])) ?>">Next</a>
					<?php } ?>
				</nav>
			<?php } ?>
		</main>
		<?php include 'footer.php'; ?>
	</body>
</html>
