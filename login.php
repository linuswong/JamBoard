<?php
require_once __DIR__ . '/app/google.php';

header('Cache-Control: no-store');
if (currentUser() !== null) {
	redirectTo('index.php');
}
$googleReady = googleConfiguration() !== null;
$loginError = match (inputText($_GET, 'error')) {
	'scu' => 'Choose your university-managed SCU Google account.',
	'signin' => 'Jam Board could not sign you in. Try again with your SCU account.',
	default => '',
};
?>
<!DOCTYPE html>
<!--
	login.php: the first page people see.

	SCU users sign in with Google. Their first sign-in creates a Jam Board account.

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
				<p>Jam Board is for SCU students, faculty, and staff. Use your university-managed Google account.</p>
				<?php if ($loginError !== '') { ?>
					<p class="banner" role="alert"><?= escape($loginError) ?></p>
				<?php } ?>
				<?php if ($googleReady) { ?>
					<a class="btn btnPrimary btnLarge" href="auth-start.php">Log in with your SCU account</a>
				<?php } else { ?>
					<p class="banner" role="status">Google sign-in needs to be configured on this server.</p>
				<?php } ?>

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
