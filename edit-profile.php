<!DOCTYPE html>
<!--
	edit-profile.php: set up or change your profile.

	On your first login you land here with ?welcome=1 in the address,
	and the page shows a welcome message on top. Later visits skip the message.
	Your name and SCU email come from your SCU account, so they're shown but can't be edited.
-->
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1"/>
		<title>Your profile | Jam Board</title>
		<link rel="stylesheet" href="stylesheets/style.css"/>
	</head>
	<body>
		<?php
			$currentPage = "profile";
			include "nav.php";

			// true when the address has ?welcome=1 (the first login)
			$isFirstLogin = isset($_GET["welcome"]);
		?>

		<main class="page narrow">

			<?php if($isFirstLogin){ ?>
				<!-- Only printed on the first login (see the if above) -->
				<div class="banner" role="status">
					<p class="bannerTitle">Welcome, <?php echo $userName; ?>! This is your first time on Jam Board.</p>
					<p>Add what you play, what you're looking for and where people can hear you. Other SCU musicians will see this page.</p>
				</div>
			<?php } ?>

			<h1>
				<?php
					// A shorthand if/else: (condition) ? value if true : value if false
					echo $isFirstLogin ? "Set up your profile" : "Edit your profile";
				?>
			</h1>

			<!--
				The whole profile is one form.
				enctype="multipart/form-data" is required whenever a form uploads a file (the photo).
				action posts back to this same page, like the forms in our class PHP code.
				htmlspecialchars() is there because PHP_SELF comes from the address bar,
				and printing it raw would let someone inject code into the page.
			-->
			<form class="stack" method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" enctype="multipart/form-data">
				<!-- Same convention as the class contact form -->
				<p class="hint"><span class="red">*</span> represents required fields</p>

				<fieldset class="card">
					<legend>You</legend>
					<div class="row">
						<div class="imgPlaceholder round avatarMedium" role="img" aria-label="Your photo"></div>
						<!-- Read-only facts from the SCU account, so a <dl> instead of inputs -->
						<dl class="glance grow">
							<dt>Name (from your SCU account)</dt>
							<dd><?php echo $userName; ?></dd>
							<dt>SCU email (only shown to people you accept)</dt>
							<dd>arivera@scu.edu</dd>
						</dl>
					</div>
					<div class="row">
						<div class="field grow">
							<label for="photo">Profile photo</label>
							<!-- accept limits the file picker to images -->
							<input type="file" id="photo" name="photo" accept="image/*"/>
						</div>
						<div class="field">
							<label for="year">Class year <span class="red">*</span></label>
							<select id="year" name="year" required>
								<option value="" disabled selected>-- Select --</option>
								<option value="2026">2026</option>
								<option value="2027">2027</option>
								<option value="2028">2028</option>
								<option value="2029">2029</option>
							</select>
						</div>
					</div>
					<div class="field">
						<label for="bio">About you</label>
						<textarea id="bio" name="bio" rows="3" placeholder="How long you've played, what you're into"></textarea>
					</div>
				</fieldset>

				<fieldset class="card">
					<legend>What you play</legend>
					<!--
						Each row is one instrument + level. "+ Add another" (scripts/main.js) copies the row.
						name="instrument[]" and name="level[]": the [] makes PHP receive arrays,
						so instrument[0] goes with level[0], instrument[1] with level[1], and so on.
					-->
					<div id="instrumentRows">
						<div class="row">
							<div class="field grow">
								<label for="instrument1">Instrument <span class="red">*</span></label>
								<select id="instrument1" name="instrument[]" required>
									<option value="" disabled selected>-- Select --</option>
									<option value="guitar">Guitar</option>
									<option value="bass">Bass</option>
									<option value="drums">Drums</option>
									<option value="vocals">Vocals</option>
									<option value="keys">Keys</option>
									<option value="other">Other</option>
								</select>
							</div>
							<div class="field grow">
								<label for="level1">Level</label>
								<select id="level1" name="level[]">
									<option value="beginner">Beginner</option>
									<option value="intermediate">Intermediate</option>
									<option value="advanced">Advanced</option>
								</select>
							</div>
						</div>
					</div>
					<!-- type="button" so clicking it doesn't submit the form -->
					<button class="btn btnDashed" type="button" onclick="addInstrumentRow()">+ Add another</button>

					<fieldset class="inner">
						<legend>Genres</legend>
						<div class="chipList">
							<label class="chip check"><input type="checkbox" name="genres[]" value="blues"/> Blues</label>
							<label class="chip check"><input type="checkbox" name="genres[]" value="rock"/> Rock</label>
							<label class="chip check"><input type="checkbox" name="genres[]" value="jazz"/> Jazz</label>
							<label class="chip check"><input type="checkbox" name="genres[]" value="indie"/> Indie</label>
							<label class="chip check"><input type="checkbox" name="genres[]" value="funk"/> Funk</label>
							<label class="chip check"><input type="checkbox" name="genres[]" value="hiphop"/> Hip-hop / R&amp;B</label>
						</div>
					</fieldset>
				</fieldset>

				<fieldset class="card">
					<legend>What you're looking for</legend>
					<div class="chipList">
						<label class="chip check"><input type="checkbox" name="looking_for[]" value="join_band"/> Join a band</label>
						<label class="chip check"><input type="checkbox" name="looking_for[]" value="start_band"/> Start a band</label>
						<label class="chip check"><input type="checkbox" name="looking_for[]" value="jam"/> Jam sessions</label>
						<label class="chip check"><input type="checkbox" name="looking_for[]" value="session"/> Session work</label>
						<label class="chip check"><input type="checkbox" name="looking_for[]" value="lessons"/> Teaching or lessons</label>
					</div>
					<div class="field short">
						<label for="commitment">How much time</label>
						<select id="commitment" name="commitment">
							<option value="casual">Casual jams</option>
							<option value="weekly">Weekly practice</option>
							<option value="gigging">Gigging band</option>
						</select>
					</div>
				</fieldset>

				<fieldset class="card">
					<legend>Social media and music links</legend>
					<p class="hint">All optional. Spotify, SoundCloud and YouTube show as a player on your profile.</p>
					<!--
						pattern="..." is a regular expression the browser checks before submitting,
						like the regex checks we did in class. Each one only accepts that site's links.
						Linus checks again in PHP, because anyone can skip the browser's check.
						name="links[spotify]" makes PHP receive one array: $_POST["links"]["spotify"] and so on.
					-->
					<div class="linkRow">
						<label for="linkInstagram">Instagram</label>
						<input type="url" id="linkInstagram" name="links[instagram]" placeholder="https://instagram.com/..." pattern="https://(www\.)?instagram\.com/.+"/>
					</div>
					<div class="linkRow">
						<label for="linkSpotify">Spotify</label>
						<input type="url" id="linkSpotify" name="links[spotify]" placeholder="https://open.spotify.com/..." pattern="https://open\.spotify\.com/.+"/>
					</div>
					<div class="linkRow">
						<label for="linkYoutube">YouTube</label>
						<input type="url" id="linkYoutube" name="links[youtube]" placeholder="https://www.youtube.com/..." pattern="https://(www\.youtube\.com|youtu\.be)/.+"/>
					</div>
					<div class="linkRow">
						<label for="linkSoundcloud">SoundCloud</label>
						<input type="url" id="linkSoundcloud" name="links[soundcloud]" placeholder="https://soundcloud.com/..." pattern="https://(www\.)?soundcloud\.com/.+"/>
					</div>
					<div class="linkRow">
						<label for="linkTiktok">TikTok</label>
						<input type="url" id="linkTiktok" name="links[tiktok]" placeholder="https://tiktok.com/@..." pattern="https://(www\.)?tiktok\.com/@.+"/>
					</div>
					<div class="linkRow">
						<label for="linkOther">Other link</label>
						<input type="url" id="linkOther" name="links[other]" placeholder="https://..."/>
					</div>
				</fieldset>

				<fieldset class="card">
					<legend>When you're free</legend>
					<!--
						A real <table>, since this is a grid of days x times (we styled tables in class).
						The box wrapper scrolls sideways on small phones instead of squishing the table.
						Each checkbox sends a value like "tue_evening" in the free[] array.
					-->
					<div class="tableScroll">
						<table class="availability">
							<caption>Tick the times you can usually play</caption>
							<thead>
								<tr>
									<th scope="col"><span class="visuallyHidden">Time of day</span></th>
									<th scope="col">Mon</th><th scope="col">Tue</th><th scope="col">Wed</th><th scope="col">Thu</th>
									<th scope="col">Fri</th><th scope="col">Sat</th><th scope="col">Sun</th>
								</tr>
							</thead>
							<tbody>
								<tr>
									<th scope="row">Morning</th>
									<td><input type="checkbox" name="free[]" value="mon_morning" aria-label="Monday morning"/></td>
									<td><input type="checkbox" name="free[]" value="tue_morning" aria-label="Tuesday morning"/></td>
									<td><input type="checkbox" name="free[]" value="wed_morning" aria-label="Wednesday morning"/></td>
									<td><input type="checkbox" name="free[]" value="thu_morning" aria-label="Thursday morning"/></td>
									<td><input type="checkbox" name="free[]" value="fri_morning" aria-label="Friday morning"/></td>
									<td><input type="checkbox" name="free[]" value="sat_morning" aria-label="Saturday morning"/></td>
									<td><input type="checkbox" name="free[]" value="sun_morning" aria-label="Sunday morning"/></td>
								</tr>
								<tr>
									<th scope="row">Afternoon</th>
									<td><input type="checkbox" name="free[]" value="mon_afternoon" aria-label="Monday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="tue_afternoon" aria-label="Tuesday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="wed_afternoon" aria-label="Wednesday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="thu_afternoon" aria-label="Thursday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="fri_afternoon" aria-label="Friday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="sat_afternoon" aria-label="Saturday afternoon"/></td>
									<td><input type="checkbox" name="free[]" value="sun_afternoon" aria-label="Sunday afternoon"/></td>
								</tr>
								<tr>
									<th scope="row">Evening</th>
									<td><input type="checkbox" name="free[]" value="mon_evening" aria-label="Monday evening"/></td>
									<td><input type="checkbox" name="free[]" value="tue_evening" aria-label="Tuesday evening"/></td>
									<td><input type="checkbox" name="free[]" value="wed_evening" aria-label="Wednesday evening"/></td>
									<td><input type="checkbox" name="free[]" value="thu_evening" aria-label="Thursday evening"/></td>
									<td><input type="checkbox" name="free[]" value="fri_evening" aria-label="Friday evening"/></td>
									<td><input type="checkbox" name="free[]" value="sat_evening" aria-label="Saturday evening"/></td>
									<td><input type="checkbox" name="free[]" value="sun_evening" aria-label="Sunday evening"/></td>
								</tr>
							</tbody>
						</table>
					</div>
				</fieldset>

				<div class="formActions">
					<a class="btn" href="index.php">Skip for now</a>
					<input class="btn btnPrimary" type="submit" name="submit" value="Save profile"/>
				</div>
			</form>
		</main>

		<?php include "footer.php"; ?>

		<!-- Scripts go at the end of <body>, like our class pages, so the HTML above exists before the code runs -->
		<script src="scripts/main.js"></script>
	</body>
</html>
