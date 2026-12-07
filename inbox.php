<?php
require_once __DIR__ . '/app/session.php';
$user = requireUser();
?>
<!DOCTYPE html>
<!--
	inbox.php: contact requests and conversations.

	Left column: requests waiting for you (accept or decline) and your conversations.
	Right column: the open conversation.
	Two people can only message after one of them accepts a request,
	and that's also when both campus emails become visible.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Inbox | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			$currentPage = "inbox";
			include "nav.php";
		?>

		<main class="page">
			<h1>Inbox</h1>

			<div class="card inbox">

				<aside class="inboxList" aria-label="Requests and conversations">
					<h2 class="listHeading">Requests (2)</h2>

					<!--
						REQUEST (repeats once per pending request).
						Accept and Decline are two submit buttons in the same form with the same name ("action").
						Only the one you click is sent, so PHP reads $_POST["action"] to know which it was.
					-->
					<div class="request">
						<p><strong>Jordan Lee</strong> <span class="muted">replied to your post</span></p>
						<form class="requestButtons" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
							<input type="hidden" name="request_id" value="11"/>
							<button class="btn btnPrimary" type="submit" name="action" value="accept">Accept</button>
							<button class="btn" type="submit" name="action" value="decline">Decline</button>
						</form>
					</div>

					<div class="request">
						<p><strong>Lena Park</strong> <span class="muted">wants to connect</span></p>
						<form class="requestButtons" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
							<input type="hidden" name="request_id" value="12"/>
							<button class="btn btnPrimary" type="submit" name="action" value="accept">Accept</button>
							<button class="btn" type="submit" name="action" value="decline">Decline</button>
						</form>
					</div>

					<h2 class="listHeading">Messages</h2>
					<!-- CONVERSATION LINK (repeats once per conversation). "selected" marks the open one. -->
					<a class="conversation selected" href="inbox.php?c=2_9">
						<strong>Maya Chen</strong>
						<span class="muted">Tuesday works. Room's booked from 7.</span>
					</a>
				</aside>

				<section class="thread" aria-label="Conversation with Maya Chen">
					<div class="threadHead">
						<p><strong>Maya Chen</strong> <span class="muted">connected, mchen@scu.edu</span></p>
						<a href="profile.php?id=2">View profile</a>
					</div>

					<!--
						The messages. The data-... attributes hold values for JavaScript, not for display:
						which conversation this is, who "me" is, and the time of the newest message.
						Linus's script uses them to ask the server for new messages every few seconds.
						aria-live="polite" makes screen readers announce new messages when they arrive.
					-->
					<div id="thread" class="messages" data-conv="2_9" data-me="9" data-last-sent-at="0" aria-live="polite">
						<!-- "mine" = sent by you, so the CSS puts it on the right -->
						<p class="msg">Hey! When do you usually practice?</p>
						<p class="msg mine">Tue and Thu evenings. Want to try this Tuesday?</p>
						<p class="msg">Tuesday works. Room's booked from 7.</p>
					</div>

					<form class="messageForm" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
						<input type="hidden" name="conversation" value="2_9"/>
						<div class="field grow">
							<label for="messageText">Message</label>
							<textarea id="messageText" name="text" rows="2" required></textarea>
						</div>
						<input class="btn btnPrimary" type="submit" name="submit" value="Send"/>
					</form>
				</section>
			</div>
		</main>

		<?php include "footer.php"; ?>
	</body>
</html>
