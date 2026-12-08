<?php
declare(strict_types=1);
require_once __DIR__ . '/app/session.php';

/*
 * about.php: what Jam Board is, who it's for, and who made it.
 *
 * Anyone can read this page, signed in or not, because the footer links here
 * from the login page too. Signed-in people get the normal nav bar.
 * Everyone else gets the same simple header as the login page.
 */
$user = currentUser();

// Team members. Each person can edit their own "bio" text below.
$team = [
	[
		'name' => 'Pedro Emilio Westermann',
		'year' => 'Senior',
		'role' => 'Skeleton / HTML',
		'bio' => "Hey, I'm Pedro! I'm studying computer science and math with an emphasis on cybersecurity. "
			. "I'm a firm believer that music is the true universal language. It lets you express yourself in ways few other things can. "
			. "I played drums growing up but stopped a little before 11th grade. This August I picked up the guitar, and now I can't put it down. "
			. 'My favorite genres are blues, MPB, bossa nova, rock, jazz and many more.',
	],
	[
		'name' => 'Linus Wong',
		'year' => 'Junior',
		'role' => 'Back end / PHP',
		'bio' => 'Linus: replace this with a short description of who you are.',
	],
	[
		'name' => 'Arnon Guo',
		'year' => 'Junior',
		'role' => 'Styling / CSS',
		'bio' => 'Arnon: replace this with a short description of who you are.',
	],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8"/>
	<meta name="viewport" content="width=device-width, initial-scale=1"/>
	<title>About | Jam Board</title>
	<link rel="stylesheet" href="stylesheets/style.css"/>
</head>
<body>
	<?php if ($user !== null) { ?>
		<?php $currentPage = 'about'; include 'nav.php'; ?>
	<?php } else { ?>
		<header class="loginHeader">
			<a class="loginLogo" href="login.php">
				<span class="loginShield" aria-hidden="true">JB</span>
				<span class="loginWordmark">
					<span class="loginName">Jam Board</span>
					<span class="loginTagline">SCU musicians</span>
				</span>
			</a>
		</header>
	<?php } ?>

	<main class="page narrow stack">
		<h1>About Jam Board</h1>

		<section class="card">
			<h2>Project overview</h2>
			<p>Jam Board is a place for Santa Clara University musicians to find people to play with. You can build a profile with your instruments, genres, skill level and weekly availability. You can post that you need a drummer for a blues trio, say that you're available to join a band, or put up a jam night or open mic with a limited number of RSVPs.</p>
			<p>Jam Board ranks wanted posts by how well they fit your profile, so the best matches show up first. A simple inbox handles contact requests and keeps your campus email private until both people accept.</p>
			<p class="muted">Jam Board is a CSEN 161 class project, built in partnership with KSCU, SCU's student radio station.</p>
		</section>

		<section class="card">
			<h2>How it started</h2>
			<p>Earlier this quarter, Pedro was talking with a member of KSCU who mentioned that students have no good way to find new bandmates. To help, KSCU started a band meetup every Wednesday. It's a great initiative, but not everyone can make it, and the people who can't miss out on finding bandmates and others to play with.</p>
			<p>We talked it over and agreed that a place to connect online, any day of the week, would bring real value to the SCU community. That became Jam Board.</p>
		</section>

		<section class="card">
			<h2>Who it's for</h2>
			<p>Jam Board is for SCU students, faculty and staff who make music. That includes people looking for bandmates, bands missing a member, and clubs or Greek life groups that need musicians for an event. Campus musicians usually find each other by word of mouth. Jam Board makes it easy to search by instrument, genre, level and time.</p>
		</section>

		<section class="stack" aria-labelledby="teamTitle">
			<h2 id="teamTitle">Who made it</h2>
			<div class="cardGrid">
				<?php foreach ($team as $member) { ?>
					<article class="card musicianCard">
						<span class="imgPlaceholder round avatarLarge" aria-hidden="true"><?= escape(initials($member['name'])) ?></span>
						<h3><?= escape($member['name']) ?></h3>
						<p class="muted"><?= escape($member['year']) ?> · <?= escape($member['role']) ?></p>
						<p><?= escape($member['bio']) ?></p>
					</article>
				<?php } ?>
			</div>
		</section>
	</main>

	<?php include 'footer.php'; ?>
</body>
</html>
