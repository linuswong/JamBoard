<!DOCTYPE html>
<!--
	post.php: one post and the form to reply to it.
	The address looks like post.php?id=1, and Linus loads that post with $_GET["id"].

	Replying sends a request to the person who posted. It shows up in their inbox,
	and your email stays hidden until they accept.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Bassist wanted for a blues trio | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			$currentPage = "home";
			include "nav.php";
		?>

		<main class="page narrow">
			<a class="backLink" href="index.php">Back to the feed</a>

			<article class="card stack">
				<div class="cardTop">
					<span class="avatarSmall" aria-hidden="true">SO</span>
					<a href="profile.php?id=1">Sam Okafor</a>
					<span class="muted">2 days ago</span>
					<span class="tag">Wanted</span>
				</div>

				<h1>Bassist wanted for a blues trio</h1>

				<!-- Label/value pairs again, so a <dl>. The CSS shows them as little boxes. -->
				<dl class="detailBoxes">
					<div><dt>Looking for</dt><dd>Bass</dd></div>
					<div><dt>Level</dt><dd>Intermediate+</dd></div>
					<div><dt>Genre</dt><dd>Blues</dd></div>
					<div><dt>Commitment</dt><dd>Weekly practice</dd></div>
				</dl>

				<p>We're a guitar and drums duo jamming since September. Covering Freddie King and some originals. Looking for a bassist who can lock in with the drums and is up for one campus show in the spring.</p>

				<!-- Placeholder for the poster's music player (an <iframe> later, see profile.php) -->
				<div class="embedPlaceholder">Their sound: embedded player</div>
			</article>

			<!--
				Reply form. The hidden field tells the server which post you're replying to.
				id="reply" lets other pages link straight here with post.php?id=1#reply
			-->
			<form id="reply" class="card stack highlight" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
				<h2>Reply to Sam</h2>
				<input type="hidden" name="post_id" value="1"/>

				<div class="field">
					<label for="message">Introduce yourself <span class="red">*</span></label>
					<textarea id="message" name="message" rows="4" placeholder="What you play, how long, when you're free" required></textarea>
				</div>

				<div class="field">
					<label for="clip">Attach a clip (optional)</label>
					<select id="clip" name="clip">
						<option value="">Pick one of your linked accounts</option>
						<option value="youtube">YouTube</option>
						<option value="soundcloud">SoundCloud</option>
						<option value="instagram">Instagram</option>
					</select>
				</div>

				<p class="hint">Your email stays hidden until Sam accepts.</p>
				<div class="formActions start">
					<input class="btn btnPrimary" type="submit" name="submit" value="Send reply"/>
				</div>
			</form>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
