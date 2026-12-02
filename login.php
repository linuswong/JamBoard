<!DOCTYPE html>
<!--
	login.php: the first page people see.

	There is no "create account" page. Students log in with their SCU account,
	and their first login creates their Jam Board profile.
	The layout copies the SCU login page (logo bar, gray card, red button),
	but it says Jam Board and never asks for a password itself.

	No nav bar here, because you're not logged in yet.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<!-- Makes the page fit phone screens instead of showing a zoomed-out desktop page -->
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Log in | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<!-- class="loginPage" lets the stylesheet give this page the beige SCU-style background -->
	<body class="loginPage">

		<header class="loginHeader">
			<a class="loginLogo" href="login.php">
				<span class="loginShield" aria-hidden="true">JB</span>
				<span class="loginWordmark">
					<span class="loginName">Jam Board</span>
					<span class="loginTagline">SCU musicians</span>
				</span>
			</a>
		</header>

		<main class="loginMain">
			<section class="loginCard" aria-labelledby="loginTitle">
				<h1 id="loginTitle">Log in to Jam Board</h1>
				<p>Jam Board is for SCU students. Log in with the same SCU account you use for Camino and Gmail.</p>

				<!--
					This is a link, not a form, because we don't collect a username or password.
					Linus: point it to auth-start.php, which sends the student to the SCU login page.
					For this draft it goes straight to the first-login profile setup so we can click through.
				-->
				<a class="btn btnPrimary btnLarge" href="edit-profile.php?welcome=1">Log in with your SCU account</a>

				<p class="hint">You'll enter your SCU username and password on the SCU login page, then come right back here. Jam Board never sees your password.</p>
			</section>

			<section class="loginHelp">
				<h2>Need help?</h2>
				<p>First time here? Just log in. Your Jam Board profile is created the first time you do, and we'll ask you to fill it in.</p>
				<p>Can't log in? Your SCU account is managed by the <a href="https://www.scu.edu/technology/">Technology Help Desk</a>.</p>
			</section>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
