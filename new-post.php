<?php
declare(strict_types=1);
require_once __DIR__ . '/app/board.php';

$user = requireUser();
$post = [
	'title' => '',
	'description' => '',
	'instrument' => 'any',
	'min_level' => 'any',
	'genre' => 'blues',
	'commitment' => 'one_time',
];
$postInstruments = ['any' => 'Any instrument'] + INSTRUMENTS;
$postLevels = ['any' => 'Any level'] + LEVELS;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	requireCsrf();
	foreach (array_keys($post) as $field) {
		$post[$field] = inputText($_POST, $field);
	}
	if (!preg_match('/\A.{1,80}\z/us', $post['title'])) {
		$errors[] = 'Enter a title between 1 and 80 characters.';
	}
	if (!preg_match('/\A.{1,3000}\z/us', $post['description'])) {
		$errors[] = 'Enter a description between 1 and 3,000 characters.';
	}
	if (!isset($postInstruments[$post['instrument']], $postLevels[$post['min_level']],
		GENRES[$post['genre']], COMMITMENTS[$post['commitment']])) {
		$errors[] = 'Choose a listed instrument, level, genre, and commitment.';
	}
	if ($errors === []) {
		$id = saveWantedPost((int) $user['id'], $post);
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
				<h1>Look for a musician</h1>
				<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
				<?php if ($errors !== []) { ?>
					<ul class="banner" role="alert">
						<?php foreach ($errors as $error) { ?>
							<li><?= escape($error) ?></li>
						<?php } ?>
					</ul>
				<?php } ?>
				<div class="field">
					<label for="title">Title <span class="red">*</span></label>
					<input type="text" id="title" name="title" maxlength="80" value="<?= escape($post['title']) ?>" placeholder="Bassist wanted for a blues trio" required/>
				</div>
				<div class="row">
					<div class="field grow">
						<label for="instrument">Looking for</label>
						<select id="instrument" name="instrument"><?php optionList($postInstruments, $post['instrument']); ?></select>
					</div>
					<div class="field grow">
						<label for="minLevel">Minimum level</label>
						<select id="minLevel" name="min_level"><?php optionList($postLevels, $post['min_level']); ?></select>
					</div>
				</div>
				<div class="row">
					<div class="field grow">
						<label for="genre">Genre</label>
						<select id="genre" name="genre"><?php optionList(GENRES, $post['genre']); ?></select>
					</div>
					<div class="field grow">
						<label for="commitment">Commitment</label>
						<select id="commitment" name="commitment"><?php optionList(COMMITMENTS, $post['commitment']); ?></select>
					</div>
				</div>
				<div class="field">
					<label for="description">Description <span class="red">*</span></label>
					<textarea id="description" name="description" rows="5" maxlength="3000" placeholder="What you play and when you practice" required><?= escape($post['description']) ?></textarea>
				</div>
				<div class="formActions">
					<a class="btn" href="index.php">Cancel</a>
					<button class="btn btnPrimary" type="submit">Publish</button>
				</div>
			</form>
		</main>
		<?php include 'footer.php'; ?>
	</body>
</html>
