<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';

$user = requireUser();
$search = inputText($_GET, 'q');
$sort = inputText($_GET, 'sort') === 'name' ? 'name' : 'newest';
$instruments = selectedOptions($_GET['instrument'] ?? [], INSTRUMENTS);
$genres = selectedOptions($_GET['genre'] ?? [], GENRES);
$level = inputText($_GET, 'level');
$times = availabilityOptions();
$time = inputText($_GET, 'free');
$savedOnly = inputText($_GET, 'saved') === '1';
$level = isset(LEVELS[$level]) ? $level : '';
$time = isset($times[$time]) ? $time : '';

$musicians = [];
foreach (musicianDirectory((int) $user['id'], $sort) as $person) {
	$prefs = decodePreferences($person);
	$skills = $instruments === [] ? $prefs['instruments'] : array_intersect_key($prefs['instruments'], array_flip($instruments));
	if (($search !== '' && stripos($person['name'] . ' ' . $person['bio'], $search) === false)
		|| ($instruments !== [] && $skills === [])
		|| ($genres !== [] && !array_intersect($genres, $prefs['genres']))
		|| ($level !== '' && !in_array($level, $skills, true))
		|| ($time !== '' && !in_array($time, profileDetails($person)['free'], true))
		|| ($savedOnly && !$person['saved'])) {
		continue;
	}
	$person['summary'] = musicianSummary($prefs);
	$musicians[] = $person;
}
$pageCount = max(1, (int) ceil(count($musicians) / 12));
$page = min(requestId($_GET, 'page') ?? 1, $pageCount);
$filters = array_filter(['q' => $search, 'sort' => $sort, 'instrument' => $instruments, 'genre' => $genres,
	'level' => $level, 'free' => $time, 'saved' => $savedOnly ? '1' : '']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title>Musicians | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php $currentPage = 'musicians'; include 'nav.php'; ?>
	<main class="page">
		<div class="pageHead">
			<h1>Musicians at SCU</h1>
			<div class="inlineFields">
				<div class="field"><label for="search">Search</label>
					<input type="search" id="search" name="q" placeholder="Name or influence" value="<?= escape($search) ?>" form="musicianFilters"/></div>
				<div class="field"><label for="sort">Sort by</label>
					<select id="sort" name="sort" form="musicianFilters"><?php optionList(['newest' => 'Newest', 'name' => 'Name (A to Z)'], $sort); ?></select></div>
			</div>
		</div>
		<div class="withSidebar">
			<form id="musicianFilters" class="card sidebar" method="get" action="musicians.php">
				<h2>Filters</h2>
				<fieldset><legend>Instrument</legend>
					<?php foreach (INSTRUMENTS as $value => $label) { ?>
						<label class="check"><input type="checkbox" name="instrument[]" value="<?= $value ?>"<?= in_array($value, $instruments, true) ? ' checked' : '' ?>/> <?= escape($label) ?></label>
					<?php } ?>
				</fieldset>
				<fieldset><legend>Genre</legend>
					<?php foreach (GENRES as $value => $label) { ?>
						<label class="check"><input type="checkbox" name="genre[]" value="<?= $value ?>"<?= in_array($value, $genres, true) ? ' checked' : '' ?>/> <?= escape($label) ?></label>
					<?php } ?>
				</fieldset>
				<div class="field"><label for="level">Level</label>
					<select id="level" name="level"><?php optionList(['' => 'Any level'] + LEVELS, $level); ?></select></div>
				<div class="field"><label for="free">Availability</label>
					<select id="free" name="free"><?php optionList(['' => 'Any time'] + $times, $time); ?></select></div>
				<label class="check"><input type="checkbox" name="saved" value="1"<?= $savedOnly ? ' checked' : '' ?>/> Saved musicians</label>
				<button class="btn btnPrimary" type="submit">Apply filters</button>
			</form>
			<section class="results" aria-label="Musicians">
				<?php if ($musicians === []) { ?><p class="card">No musicians match these filters.</p><?php } ?>
				<div class="cardGrid">
					<?php foreach (array_slice($musicians, ($page - 1) * 12, 12) as $person) { ?>
						<article class="card musicianCard">
							<?php musicianAvatar($person, 'avatarLarge round'); ?>
							<h3><?= escape($person['name']) ?></h3>
							<p><?= escape($person['summary']) ?></p>
							<a class="btn" href="profile.php?id=<?= (int) $person['id'] ?>">View profile</a>
						</article>
					<?php } ?>
				</div>
				<?php if ($pageCount > 1) { ?>
					<nav class="pagination" aria-label="Pages">
						<?php if ($page > 1) { ?><a class="btn" href="musicians.php?<?= escape(http_build_query($filters + ['page' => $page - 1])) ?>">Previous</a><?php } ?>
						<span>Page <?= $page ?> of <?= $pageCount ?></span>
						<?php if ($page < $pageCount) { ?><a class="btn" href="musicians.php?<?= escape(http_build_query($filters + ['page' => $page + 1])) ?>">Next</a><?php } ?>
					</nav>
				<?php } ?>
			</section>
		</div>
	</main>
	<?php include 'footer.php'; ?>
</body>
</html>
