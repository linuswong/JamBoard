<?php
declare(strict_types=1);
require_once __DIR__ . '/app/people.php';

$user = requireUser();
$isFirstLogin = !$user['profile_saved'];
$preferences = decodePreferences($user);
$instruments = $preferences['instruments'];
$genres = $preferences['genres'];
$year = $user['class_year'];
$bio = $user['bio'];
$details = profileDetails($user);
$availableTimes = availabilityOptions();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	requireCsrf();
	$year = inputText($_POST, 'year');
	$bio = inputText($_POST, 'bio');
	if ($year !== '' && !preg_match('/\A(?:19\d{2}|20\d{2}|2100)\z/', $year)) {
		$errors[] = 'Enter a year from 1900 to 2100, or leave it blank.';
	}
	if (!validText($bio, 1000)) {
		$errors[] = 'Keep your bio to 1,000 characters or fewer.';
	}

	$instruments = [];
	$postedInstruments = $_POST['instrument'] ?? [];
	$postedLevels = $_POST['level'] ?? [];
	if (!is_array($postedInstruments) || !is_array($postedLevels)
		|| !array_is_list($postedInstruments) || !array_is_list($postedLevels)
		|| count($postedInstruments) !== count($postedLevels)) {
		$errors[] = 'Choose an instrument and a level for each row.';
	} else {
		foreach ($postedInstruments as $index => $instrument) {
			if ($instrument === '') {
				continue;
			}
			$level = $postedLevels[$index];
			if (!is_string($instrument) || !is_string($level)
				|| !isset(INSTRUMENTS[$instrument], LEVELS[$level])) {
				$errors[] = 'Choose a listed instrument and level.';
				continue;
			}
			if (isset($instruments[$instrument])) {
				$errors[] = 'Choose each instrument once.';
				continue;
			}
			$instruments[$instrument] = $level;
		}
	}
	if ($instruments === []) {
		$errors[] = 'Choose at least one instrument.';
	}

	$genres = [];
	$postedGenres = $_POST['genres'] ?? [];
	if (!is_array($postedGenres)) {
		$errors[] = 'Choose genres from the list.';
	} else {
		foreach ($postedGenres as $genre) {
			if (!is_string($genre) || !isset(GENRES[$genre])) {
				$errors[] = 'Choose genres from the list.';
				continue;
			}
			$genres[] = $genre;
		}
	}
	$genres = array_values(array_unique($genres));
	$details['looking_for'] = selectedOptions($_POST['looking_for'] ?? [], LOOKING_FOR);
	$details['free'] = selectedOptions($_POST['free'] ?? [], $availableTimes);
	$details['commitment'] = inputText($_POST, 'commitment');
	if ($details['commitment'] !== '' && !isset(COMMITMENTS[$details['commitment']])) {
		$errors[] = 'Choose a listed time commitment.';
	}
	$postedLinks = is_array($_POST['links'] ?? null) ? $_POST['links'] : [];
	$details['links'] = [];
	foreach (PROFILE_LINKS as $provider => $label) {
		$url = inputText($postedLinks, $provider);
		if ($url !== '') {
			$details['links'][$provider] = $url;
			if (!validProfileLink($provider, $url)) {
				$errors[] = 'Enter a valid HTTPS link for ' . $label . '.';
			}
		}
	}
	$photo = null;
	try {
		$photo = profilePhoto($_FILES['photo'] ?? []);
	} catch (InvalidArgumentException $failure) {
		$errors[] = $failure->getMessage();
	}
	if ($photo === null && isset($_POST['remove_photo'])) {
		$photo = ['data' => '', 'type' => ''];
	}
	if ($errors === []) {
		saveProfile((int) $user['id'], $year, $bio, $instruments, $genres, $details, $photo);
		setNotice('Profile saved.');
		redirectTo('index.php');
	}
	http_response_code(422);
}
$rows = $instruments ?: ['' => 'beginner'];
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Your profile | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php $currentPage = 'profile'; include 'nav.php'; ?>
		<main class="page narrow">
			<?php if ($isFirstLogin) { ?>
				<div class="banner" role="status">
					<p class="bannerTitle">Welcome, <?= escape($user['name']) ?>!</p>
					<p>Add what you play so we can match you with other SCU musicians.</p>
				</div>
			<?php } ?>
			<h1><?= $isFirstLogin ? 'Set up your profile' : 'Edit your profile' ?></h1>
			<?php if ($errors !== []) { ?>
				<ul class="banner" role="alert">
					<?php foreach (array_unique($errors) as $error) { ?>
						<li><?= escape($error) ?></li>
					<?php } ?>
				</ul>
			<?php } ?>
			<form class="stack" method="post" action="edit-profile.php" enctype="multipart/form-data">
				<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
				<fieldset class="card">
					<legend>You</legend>
					<dl class="glance">
						<dt>Name</dt><dd><?= escape($user['name']) ?></dd>
						<dt>SCU email</dt><dd><?= escape($user['email']) ?></dd>
					</dl>
					<div class="field">
						<label for="photo">Profile photo</label>
						<input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp"/>
						<p class="hint">JPG, PNG, or WebP, up to 512 KB.</p>
						<?php if ($user['photo_type'] !== '') { ?>
							<label class="check"><input type="checkbox" name="remove_photo" value="1"/> Remove current photo</label>
						<?php } ?>
					</div>
					<div class="field short">
						<label for="year">Class year (optional)</label>
						<input type="number" id="year" name="year" min="1900" max="2100" value="<?= escape($year) ?>"/>
					</div>
					<div class="field">
						<label for="bio">About you</label>
						<textarea id="bio" name="bio" rows="3" maxlength="1000" placeholder="How long you've played, what you're into"><?= escape($bio) ?></textarea>
					</div>
				</fieldset>

				<fieldset class="card">
					<legend>What you play</legend>
					<div id="instrumentRows">
						<?php $rowNumber = 0; foreach ($rows as $instrument => $level) { $rowNumber++; ?>
							<div class="row">
								<div class="field grow">
									<label for="instrument<?= $rowNumber ?>">Instrument<?php if ($rowNumber === 1) { ?> <span class="red">*</span><?php } ?></label>
									<select id="instrument<?= $rowNumber ?>" name="instrument[]"<?= $rowNumber === 1 ? ' required' : '' ?>>
										<?php optionList(['' => '-- Select --'] + INSTRUMENTS, $instrument); ?>
									</select>
								</div>
								<div class="field grow">
									<label for="level<?= $rowNumber ?>">Level</label>
									<select id="level<?= $rowNumber ?>" name="level[]">
										<?php optionList(LEVELS, $level); ?>
									</select>
								</div>
							</div>
						<?php } ?>
					</div>
					<button class="btn btnDashed" type="button" onclick="addInstrumentRow()">+ Add another</button>
					<fieldset class="inner">
						<legend>Genres</legend>
						<div class="chipList">
							<?php foreach (GENRES as $value => $label) { ?>
								<label class="chip check"><input type="checkbox" name="genres[]" value="<?= escape($value) ?>"<?= in_array($value, $genres, true) ? ' checked' : '' ?>/> <?= escape($label) ?></label>
							<?php } ?>
						</div>
					</fieldset>
				</fieldset>

				<fieldset class="card">
					<legend>What you're looking for</legend>
					<div class="chipList">
						<?php foreach (LOOKING_FOR as $value => $label) { ?>
							<label class="chip check"><input type="checkbox" name="looking_for[]" value="<?= escape($value) ?>"<?= in_array($value, $details['looking_for'], true) ? ' checked' : '' ?>/> <?= escape($label) ?></label>
						<?php } ?>
					</div>
					<div class="field short"><label for="commitment">How much time</label>
						<select id="commitment" name="commitment"><?php optionList(['' => 'Choose a commitment'] + COMMITMENTS, $details['commitment']); ?></select>
					</div>
				</fieldset>

				<fieldset class="card">
					<legend>Social media and music links</legend>
					<?php foreach (PROFILE_LINKS as $provider => $label) { ?>
						<div class="linkRow">
							<label for="link-<?= $provider ?>"><?= escape($label) ?></label>
							<input id="link-<?= $provider ?>" type="url" name="links[<?= $provider ?>]" value="<?= escape($details['links'][$provider] ?? '') ?>" placeholder="https://"/>
						</div>
					<?php } ?>
				</fieldset>

				<fieldset class="card">
					<legend>When you're free</legend>
					<div class="tableScroll"><table class="availability">
						<caption>Tick the times you can usually play</caption>
						<thead><tr><th scope="col">Time</th><?php foreach (WEEKDAYS as $label) { ?><th scope="col"><?= substr($label, 0, 3) ?></th><?php } ?></tr></thead>
						<tbody><?php foreach (DAY_PARTS as $part => $label) { ?>
							<tr><th scope="row"><?= escape($label) ?></th>
								<?php foreach (WEEKDAYS as $day => $unused) { $slot = $day . '_' . $part; ?>
									<td><input type="checkbox" name="free[]" value="<?= $slot ?>" aria-label="<?= escape($availableTimes[$slot]) ?>"<?= in_array($slot, $details['free'], true) ? ' checked' : '' ?>/></td>
								<?php } ?>
							</tr>
						<?php } ?></tbody>
					</table></div>
				</fieldset>

				<div class="formActions">
					<a class="btn" href="index.php"><?= $isFirstLogin ? 'Skip for now' : 'Cancel' ?></a>
					<button class="btn btnPrimary" type="submit">Save profile</button>
				</div>
			</form>
		</main>
		<?php include 'footer.php'; ?>
		<script src="scripts/main.js"></script>
	</body>
</html>
