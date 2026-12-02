<?php
	/*
	 * nav.php: the navigation bar shared by every page after login.
	 *
	 * Same idea as nav.php in our class code: each page pulls it in with
	 *     <?php include "nav.php"; ?>
	 * so the menu is written once. Change a link here and it changes on every page.
	 *
	 * Before including this file, each page sets $currentPage (for example "home").
	 * We compare it with each link so the page you're on gets the "active" class,
	 * the same .active class the class stylesheet uses to highlight a nav link.
	 */

	// If a page forgot to set $currentPage, use an empty string so nothing breaks.
	if(!isset($currentPage)){
		$currentPage = "";
	}

	// Returns the attributes for one nav link.
	// The current page gets class="navA active" plus aria-current="page",
	// which tells screen readers "you are here". The others just get class="navA".
	function navLink($page, $currentPage){
		if($page == $currentPage){
			return 'class="navA active" aria-current="page"';
		}
		return 'class="navA"';
	}

	// The logged-in student's name and initials. Placeholders for now.
	// Linus: replace these with the values saved in $_SESSION after the SCU login.
	$userName = "Alex Rivera";
	$userInitials = "AR";

	// Unread requests and messages. Linus: count these from the database.
	$unreadCount = 2;
?>
<header id="siteHeader">
	<!-- Same structure as the class nav: ul#nav > li.navLi > a.navA -->
	<ul id="nav">
		<li class="navLi navBrand">
			<a class="navA" href="index.php"><span class="logoBox" aria-hidden="true">JB</span> Jam Board</a>
		</li>
		<li class="navLi"><a <?php echo navLink("home", $currentPage); ?> href="index.php">Home</a></li>
		<li class="navLi"><a <?php echo navLink("musicians", $currentPage); ?> href="musicians.php">Musicians</a></li>
		<li class="navLi">
			<a <?php echo navLink("inbox", $currentPage); ?> href="inbox.php">
				Inbox <span class="badge"><?php echo $unreadCount; ?></span>
			</a>
		</li>

		<!-- navRight pushes this item and everything after it to the right side of the bar -->
		<li class="navLi navRight"><a class="btn btnPrimary" href="new-post.php">New post</a></li>
		<li class="navLi">
			<a <?php echo navLink("profile", $currentPage); ?> href="edit-profile.php">
				<span class="avatarSmall" aria-hidden="true"><?php echo $userInitials; ?></span>
				<?php echo $userName; ?>
			</a>
		</li>
	</ul>
</header>
