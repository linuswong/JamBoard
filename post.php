<?php
declare(strict_types=1);
require_once __DIR__ . '/app/board.php';

$user = requireUser();
$id = filter_var(inputText($_GET, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$post = $id === false ? null : wantedPost($id);
if ($post === null) {
	http_response_code(404);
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
						<span><?= escape($post['author']) ?></span>
						<time class="muted" datetime="<?= escape(str_replace(' ', 'T', $post['created_at']) . 'Z') ?>"><?= escape(postDate($post['created_at'])) ?></time>
						<span class="tag">Wanted</span>
					</div>
					<h1><?= escape($post['title']) ?></h1>
					<dl class="detailBoxes">
						<div><dt>Looking for</dt><dd><?= escape(INSTRUMENTS[$post['instrument']] ?? 'Any instrument') ?></dd></div>
						<div><dt>Minimum level</dt><dd><?= escape(LEVELS[$post['min_level']] ?? 'Any level') ?></dd></div>
						<div><dt>Genre</dt><dd><?= escape(GENRES[$post['genre']]) ?></dd></div>
						<div><dt>Commitment</dt><dd><?= escape(COMMITMENTS[$post['commitment']]) ?></dd></div>
					</dl>
					<p><?= nl2br(escape($post['description'])) ?></p>
				</article>
			<?php } ?>
		</main>
		<?php include 'footer.php'; ?>
	</body>
</html>
