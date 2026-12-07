<?php
require_once __DIR__ . '/app/session.php';
$user = requireUser();
?>
<!DOCTYPE html>
<!--
	profile.php: one musician's public profile.
	The address will look like profile.php?id=2, and Linus uses $_GET["id"] to load that person.

	The person's campus email is NOT on this page. It only shows in the inbox
	after they accept your request.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Maya Chen | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			// Someone else's profile still sits under "Musicians" in the nav.
			$currentPage = "musicians";
			include "nav.php";
		?>

		<main class="page">

			<!-- Top of the profile: photo, name, main info and the two actions -->
			<section class="profileHead">
				<div class="imgPlaceholder round avatarLarge" role="img" aria-label="Profile photo">Photo</div>
				<div class="profileName">
					<h1>Maya Chen</h1>
					<p class="lead">Drums, percussion</p>
					<p class="muted">Class of 2027</p>
				</div>
				<div class="actions">
					<!-- Sends a contact request. The hidden field says who it's for. -->
					<form method="post" action="send-request.php">
						<input type="hidden" name="to_id" value="2"/>
						<input class="btn btnPrimary" type="submit" value="Send a request"/>
					</form>
					<a class="btn" href="#">Save</a>
				</div>
			</section>

			<!--
				Linked accounts. Each one is a normal link that opens in a new tab.
				rel="noopener" stops the other site from controlling our tab (a small safety habit).
			-->
			<section class="card linksRow" aria-labelledby="linksTitle">
				<h2 id="linksTitle">Find Maya on</h2>
				<ul class="chipList">
					<li><a class="chip" href="#" target="_blank" rel="noopener">Spotify</a></li>
					<li><a class="chip" href="#" target="_blank" rel="noopener">Instagram</a></li>
					<li><a class="chip" href="#" target="_blank" rel="noopener">SoundCloud</a></li>
					<li><a class="chip" href="#" target="_blank" rel="noopener">YouTube</a></li>
					<li><a class="chip" href="#" target="_blank" rel="noopener">TikTok</a></li>
				</ul>
			</section>

			<!-- Two columns: main info on the left, quick facts on the right -->
			<div class="withSidebar">
				<div class="mainColumn">
					<section class="card">
						<h2>About</h2>
						<p>Drummer for 8 years, mostly funk and blues. Looking for people who want to practice weekly and play a couple of campus shows this spring.</p>
					</section>

					<section class="card">
						<h2>Listen</h2>
						<!--
							Placeholder for a music player. The real one is an <iframe>, which shows
							another website (Spotify, SoundCloud or YouTube) inside our page, for example:
							<iframe src="https://open.spotify.com/embed/artist/ARTIST_ID" width="100%" height="152" title="Maya on Spotify"></iframe>
							Linus fills in the address from the person's saved Spotify link.
						-->
						<div class="embedPlaceholder">Embedded player (Spotify, SoundCloud or YouTube)</div>
					</section>

					<section class="card">
						<h2>Maya's posts</h2>
						<ul class="plainList">
							<li>
								<a class="listRow" href="post.php?id=2">
									<span>Funk band forming: need bass and keys</span>
									<span class="muted">5 days ago</span>
								</a>
							</li>
						</ul>
					</section>
				</div>

				<aside class="card sidebar" aria-labelledby="glanceTitle">
					<h2 id="glanceTitle">At a glance</h2>
					<!--
						<dl> is a "description list": pairs of a term (<dt>) and its value (<dd>).
						Good for label/value facts like these.
					-->
					<dl class="glance">
						<dt>Instruments</dt>
						<dd>Drums (advanced), cajón (intermediate)</dd>
						<dt>Genres</dt>
						<dd>Funk, blues, R&amp;B</dd>
						<dt>Looking for</dt>
						<dd>Join or start a band, jam sessions</dd>
						<dt>Time</dt>
						<dd>Weekly practice</dd>
						<dt>Free</dt>
						<dd>Tue and Thu evenings, Sat afternoons</dd>
					</dl>
					<p class="hint">Maya's campus email shows once she accepts your request.</p>
				</aside>
			</div>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
