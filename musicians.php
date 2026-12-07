<?php
require_once __DIR__ . '/app/session.php';
$user = requireUser();
?>
<!DOCTYPE html>
<!--
	musicians.php: browse every SCU musician who finished their profile.

	Left: a filter form. Right: one card per musician.
	Sample cards for now; Linus loops over the users from the database later.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Musicians | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			$currentPage = "musicians";
			include "nav.php";
		?>

		<main class="page">
			<div class="pageHead">
				<h1>Musicians at SCU</h1>
				<!--
					These two fields sit up here for the layout, but they still belong to the filter form below.
					The form="musicianFilters" attribute links a field to a form by the form's id,
					even when the field isn't inside the <form> tag.
				-->
				<div class="inlineFields">
					<div class="field">
						<label for="search">Search</label>
						<input type="search" id="search" name="q" placeholder="Name or influence" form="musicianFilters"/>
					</div>
					<div class="field">
						<label for="sort">Sort by</label>
						<select id="sort" name="sort" form="musicianFilters">
							<option value="newest">Newest</option>
							<option value="name">Name (A to Z)</option>
						</select>
					</div>
				</div>
			</div>

			<!-- withSidebar = two columns: filters on the left, results on the right (stacks on phones) -->
			<div class="withSidebar">

				<!--
					method="get" so the filters show up in the address bar, like the home feed.
					name="instrument[]" with [] means "more than one value allowed":
					PHP receives every ticked box as an array in $_GET["instrument"].
				-->
				<form id="musicianFilters" class="card sidebar" method="get" action="musicians.php">
					<h2>Filters</h2>

					<fieldset>
						<legend>Instrument</legend>
						<label class="check"><input type="checkbox" name="instrument[]" value="guitar"/> Guitar</label>
						<label class="check"><input type="checkbox" name="instrument[]" value="bass"/> Bass</label>
						<label class="check"><input type="checkbox" name="instrument[]" value="drums"/> Drums</label>
						<label class="check"><input type="checkbox" name="instrument[]" value="vocals"/> Vocals</label>
						<label class="check"><input type="checkbox" name="instrument[]" value="keys"/> Keys</label>
					</fieldset>

					<fieldset>
						<legend>Genre</legend>
						<label class="check"><input type="checkbox" name="genre[]" value="blues"/> Blues</label>
						<label class="check"><input type="checkbox" name="genre[]" value="rock"/> Rock</label>
						<label class="check"><input type="checkbox" name="genre[]" value="jazz"/> Jazz</label>
						<label class="check"><input type="checkbox" name="genre[]" value="indie"/> Indie</label>
						<label class="check"><input type="checkbox" name="genre[]" value="funk"/> Funk</label>
					</fieldset>

					<!-- Radio buttons share one name, so only one can be picked (same as the class contact form) -->
					<fieldset>
						<legend>Level</legend>
						<label class="check"><input type="radio" name="level" value="" checked/> Any</label>
						<label class="check"><input type="radio" name="level" value="beginner"/> Beginner</label>
						<label class="check"><input type="radio" name="level" value="intermediate"/> Intermediate</label>
						<label class="check"><input type="radio" name="level" value="advanced"/> Advanced</label>
					</fieldset>

					<input class="btn btnPrimary" type="submit" value="Apply filters"/>
				</form>

				<section class="results" aria-label="Musicians">
					<!-- cardGrid = cards that wrap onto new rows as the screen gets narrower -->
					<div class="cardGrid">

						<!-- MUSICIAN CARD (repeats once per musician) -->
						<article class="card musicianCard">
							<!-- Placeholder box with an X, like the wireframe. Becomes <img src="..." alt="Maya Chen"/> later. -->
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Maya Chen</h3>
							<p>Drums, percussion</p>
							<p class="muted">Advanced</p>
							<a class="btn" href="profile.php?id=2">View profile</a>
						</article>

						<article class="card musicianCard">
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Diego Santos</h3>
							<p>Vocals, acoustic guitar</p>
							<p class="muted">Intermediate</p>
							<a class="btn" href="profile.php?id=5">View profile</a>
						</article>

						<article class="card musicianCard">
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Priya Nair</h3>
							<p>Keys, synth</p>
							<p class="muted">Advanced</p>
							<a class="btn" href="profile.php?id=6">View profile</a>
						</article>

						<article class="card musicianCard">
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Jordan Lee</h3>
							<p>Bass</p>
							<p class="muted">Beginner</p>
							<a class="btn" href="profile.php?id=4">View profile</a>
						</article>

						<article class="card musicianCard">
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Sam Okafor</h3>
							<p>Lead guitar</p>
							<p class="muted">Advanced</p>
							<a class="btn" href="profile.php?id=1">View profile</a>
						</article>

						<article class="card musicianCard">
							<div class="imgPlaceholder" role="img" aria-label="Profile photo">Photo</div>
							<h3>Lena Park</h3>
							<p>Violin, vocals</p>
							<p class="muted">Intermediate</p>
							<a class="btn" href="profile.php?id=7">View profile</a>
						</article>
					</div>

					<!-- Page numbers. Each link reloads the page with ?page=2 and so on. -->
					<nav class="pagination" aria-label="Pages">
						<a class="btn active" aria-current="page" href="musicians.php?page=1">1</a>
						<a class="btn" href="musicians.php?page=2">2</a>
						<a class="btn" href="musicians.php?page=3">3</a>
						<a class="btn" href="musicians.php?page=2">Next</a>
					</nav>
				</section>
			</div>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
