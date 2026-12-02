<!DOCTYPE html>
<!--
	new-post.php: one form for both posts and events.

	Picking "Event" shows four extra fields (date, time, place, spots).
	That show/hide is done by showEventFields() in scripts/main.js,
	the same way show() works on the class contact page.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>New post | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			$currentPage = "home";
			include "nav.php";
		?>

		<main class="page narrow">
			<a class="backLink" href="index.php">Back to the feed</a>

			<form class="card stack" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
				<h1>Create a post or event</h1>
				<p class="hint"><span class="red">*</span> represents required fields</p>

				<!--
					Three radio buttons share name="type", so only one can be picked.
					onclick runs showEventFields() every time one is clicked.
				-->
				<fieldset>
					<legend>What kind of post? <span class="red">*</span></legend>
					<div class="choiceRow">
						<label class="choice"><input type="radio" id="typeWanted" name="type" value="wanted" onclick="showEventFields()" checked/> Musicians wanted</label>
						<label class="choice"><input type="radio" id="typeAvailable" name="type" value="available" onclick="showEventFields()"/> I'm available</label>
						<label class="choice"><input type="radio" id="typeEvent" name="type" value="event" onclick="showEventFields()"/> Event (jam, open mic, show)</label>
					</div>
				</fieldset>

				<div class="field">
					<label for="title">Title <span class="red">*</span></label>
					<input type="text" id="title" name="title" maxlength="80" placeholder="e.g. Bassist wanted for a blues trio" required/>
				</div>

				<!--
					Event-only fields. Hidden at first with style="display:none;"
					(the same trick as the "Other" pet field in the class contact form).
					showEventFields() shows them and makes them required when "Event" is picked.
				-->
				<fieldset id="eventFields" class="inner" style="display:none;">
					<legend>Event details</legend>
					<div class="row">
						<div class="field">
							<label for="eventDate">Date</label>
							<input type="date" id="eventDate" name="event_date"/>
						</div>
						<div class="field">
							<label for="eventTime">Start time</label>
							<input type="time" id="eventTime" name="event_time"/>
						</div>
						<div class="field grow">
							<label for="eventPlace">Where</label>
							<input type="text" id="eventPlace" name="event_place" placeholder="Room or venue on campus"/>
						</div>
						<div class="field">
							<label for="eventSpots">Spots</label>
							<input type="number" id="eventSpots" name="event_spots" min="2" max="200" placeholder="15"/>
						</div>
					</div>
				</fieldset>

				<div class="row">
					<div class="field grow">
						<label for="instrument">Looking for</label>
						<select id="instrument" name="instrument">
							<option value="any">Any instrument</option>
							<option value="guitar">Guitar</option>
							<option value="bass">Bass</option>
							<option value="drums">Drums</option>
							<option value="vocals">Vocals</option>
							<option value="keys">Keys</option>
						</select>
					</div>
					<div class="field grow">
						<label for="minLevel">Minimum level</label>
						<select id="minLevel" name="min_level">
							<option value="any">Any</option>
							<option value="beginner">Beginner</option>
							<option value="intermediate">Intermediate</option>
							<option value="advanced">Advanced</option>
						</select>
					</div>
				</div>

				<div class="row">
					<div class="field grow">
						<label for="genre">Genre</label>
						<select id="genre" name="genre">
							<option value="blues">Blues</option>
							<option value="rock">Rock</option>
							<option value="jazz">Jazz</option>
							<option value="indie">Indie</option>
							<option value="funk">Funk</option>
							<option value="other">Other</option>
						</select>
					</div>
					<div class="field grow">
						<label for="commitment">Commitment</label>
						<select id="commitment" name="commitment">
							<option value="one_time">One-time jam</option>
							<option value="casual">Casual</option>
							<option value="weekly">Weekly practice</option>
							<option value="gigging">Gigging band</option>
						</select>
					</div>
				</div>

				<div class="field">
					<label for="description">Description <span class="red">*</span></label>
					<textarea id="description" name="description" rows="5" placeholder="What you play, songs you're into, when you practice" required></textarea>
				</div>

				<div class="field">
					<label for="clip">Show your sound (optional)</label>
					<!-- Linus: fill these options from the links saved on the user's profile -->
					<select id="clip" name="clip">
						<option value="">Pick one of your linked accounts</option>
						<option value="spotify">Spotify</option>
						<option value="youtube">YouTube</option>
						<option value="soundcloud">SoundCloud</option>
					</select>
				</div>

				<div class="formActions">
					<a class="btn" href="index.php">Cancel</a>
					<input class="btn btnPrimary" type="submit" name="submit" value="Publish"/>
				</div>
			</form>
		</main>

		<?php include "footer.php"; ?>
		<script src="scripts/main.js"></script>
	</body>
</html>
