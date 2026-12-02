<!DOCTYPE html>
<!--
	index.php: the home page, one feed of posts and events, newest first.

	Everything below is sample content so the page looks real while we review it.
	Linus will swap each sample card for a PHP loop that prints one card per post
	from the database. The HTML of one card stays exactly the same.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Home | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			// Tells nav.php which link to highlight (see nav.php).
			$currentPage = "home";
			include "nav.php";
		?>

		<!-- class="page narrow" = centered column, narrower for a feed you read top to bottom -->
		<main class="page narrow">

			<!-- Title row: heading on the left, button on the right -->
			<div class="pageHead">
				<h1>Posts and events</h1>
				<a class="btn" href="new-post.php">+ New post or event</a>
			</div>

			<!--
				Tabs are plain links. Each one adds ?type=... to the address,
				and Linus reads it in PHP with $_GET["type"] to decide what to show.
			-->
			<nav class="tabs" aria-label="What to show">
				<a class="tab active" aria-current="page" href="index.php">All</a>
				<a class="tab" href="index.php?type=wanted">Musicians wanted</a>
				<a class="tab" href="index.php?type=available">Musicians available</a>
				<a class="tab" href="index.php?type=event">Events</a>
			</nav>

			<!--
				method="get" puts the choices in the address bar,
				for example index.php?instrument=bass&genre=blues&sort=match,
				so a filtered feed can be bookmarked or shared.
				"Best match for me" is the matches feature: PHP scores each post against your profile.
			-->
			<form class="filters" method="get" action="index.php">
				<div class="field">
					<label for="instrument">Instrument</label>
					<select id="instrument" name="instrument">
						<option value="">Any instrument</option>
						<option value="guitar">Guitar</option>
						<option value="bass">Bass</option>
						<option value="drums">Drums</option>
						<option value="vocals">Vocals</option>
						<option value="keys">Keys</option>
					</select>
				</div>
				<div class="field">
					<label for="genre">Genre</label>
					<select id="genre" name="genre">
						<option value="">Any genre</option>
						<option value="blues">Blues</option>
						<option value="rock">Rock</option>
						<option value="jazz">Jazz</option>
						<option value="indie">Indie</option>
						<option value="funk">Funk</option>
					</select>
				</div>
				<div class="field">
					<label for="sort">Sort by</label>
					<select id="sort" name="sort">
						<option value="newest">Newest</option>
						<option value="match">Best match for me</option>
					</select>
				</div>
				<input class="btn" type="submit" value="Filter"/>
			</form>

			<!-- The feed. Posts and events are mixed together, newest first. -->
			<section id="feed" aria-label="Posts and events">

				<!--
					POST CARD (repeats once per post).
					Linus: wrap one card in a foreach loop over the posts and replace the
					sample text with each post's values.
				-->
				<article class="card post">
					<div class="cardTop">
						<span class="avatarSmall" aria-hidden="true">SO</span>
						<a href="profile.php?id=1">Sam Okafor</a>
						<span class="muted">2 days ago</span>
						<!-- tag = small label for the post type -->
						<span class="tag">Wanted</span>
					</div>
					<h2><a href="post.php?id=1">Bassist wanted for a blues trio</a></h2>
					<!-- A list because these are separate facts. The CSS lays them out in one line. -->
					<ul class="facts">
						<li><strong>Looking for:</strong> Bass</li>
						<li><strong>Genre:</strong> Blues</li>
						<li><strong>Level:</strong> Intermediate+</li>
					</ul>
					<p class="muted">Guitar and drums duo looking for a bassist for weekly practice and one spring show.</p>
					<a class="btn" href="post.php?id=1">View and reply</a>
				</article>

				<article class="card post">
					<div class="cardTop">
						<span class="avatarSmall" aria-hidden="true">MC</span>
						<a href="profile.php?id=2">Maya Chen</a>
						<span class="muted">5 days ago</span>
						<span class="tag">Wanted</span>
					</div>
					<h2><a href="post.php?id=2">Funk band forming: need bass and keys</a></h2>
					<ul class="facts">
						<li><strong>Looking for:</strong> Bass, keys</li>
						<li><strong>Genre:</strong> Funk</li>
						<li><strong>Level:</strong> Advanced</li>
					</ul>
					<p class="muted">Tight grooves and horn-band covers, originals later.</p>
					<a class="btn" href="post.php?id=2">View and reply</a>
				</article>

				<!--
					EVENT CARD (repeats once per event).
					Events are saved as posts with type "event", so they come out of the same loop.
					<time datetime="..."> gives the date in a format computers can read,
					while the visible text stays short ("Nov 18").
				-->
				<article class="card event">
					<time class="dateBox" datetime="2026-11-18T19:00">
						<span class="month">Nov</span>
						<span class="day">18</span>
					</time>
					<div class="eventInfo">
						<h2>Open blues jam <span class="tag">Event</span></h2>
						<p class="muted">Wed 7 to 9 pm, [campus room], hosted by <a href="profile.php?id=1">Sam Okafor</a></p>
						<p class="muted">9 of 15 going</p>
					</div>
					<!--
						RSVP is a tiny form: it sends the event's id to rsvp.php.
						type="hidden" sends a value without showing a field on screen.
					-->
					<form method="post" action="rsvp.php">
						<input type="hidden" name="post_id" value="3"/>
						<input class="btn btnPrimary" type="submit" value="RSVP"/>
					</form>
				</article>

				<article class="card post">
					<div class="cardTop">
						<span class="avatarSmall" aria-hidden="true">JL</span>
						<a href="profile.php?id=4">Jordan Lee</a>
						<span class="muted">6 days ago</span>
						<span class="tag">Available</span>
					</div>
					<h2><a href="post.php?id=4">Beginner bassist looking for a band</a></h2>
					<ul class="facts">
						<li><strong>Plays:</strong> Bass</li>
						<li><strong>Genre:</strong> Rock</li>
						<li><strong>Level:</strong> Beginner</li>
					</ul>
					<p class="muted">Started bass this year, free most evenings.</p>
					<a class="btn" href="post.php?id=4">View and reply</a>
				</article>

				<article class="card event">
					<time class="dateBox" datetime="2026-11-21T18:00">
						<span class="month">Nov</span>
						<span class="day">21</span>
					</time>
					<div class="eventInfo">
						<h2>Acoustic open mic <span class="tag">Event</span></h2>
						<p class="muted">Sat 6 to 8 pm, [campus venue], hosted by <a href="profile.php?id=5">Diego Santos</a></p>
						<p class="muted">22 of 40 going</p>
					</div>
					<form method="post" action="rsvp.php">
						<input type="hidden" name="post_id" value="5"/>
						<input class="btn btnPrimary" type="submit" value="RSVP"/>
					</form>
				</article>
			</section>

			<!--
				Loads the next 10. A plain link works without JavaScript.
				Later we can make it load automatically when you scroll to the bottom.
			-->
			<div class="loadMore">
				<a class="btn btnDashed" href="index.php?page=2">Load more</a>
				<p class="hint">Shows the next 10 posts and events</p>
			</div>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
