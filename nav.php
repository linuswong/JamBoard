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

	$userName = $user['name'];
	$userInitials = initials($userName);
	require_once __DIR__ . '/app/contact.php';
	$unreadCount = inboxUnreadCount((int) $user['id']);
	$notice = $_SESSION['notice'] ?? '';
	unset($_SESSION['notice']);
?>
<header id="siteHeader">
	<!-- Same structure as the class nav: ul#nav > li.navLi > a.navA -->
	<ul id="nav">
		<li class="navLi navBrand">
			<a class="navA" href="index.php"><span class="logoBox" aria-hidden="true">JB</span> Jam Board</a>
		</li>
		<li class="navLi"><a <?php echo navLink("home", $currentPage); ?> href="index.php">Home</a></li>
		<li class="navLi"><a <?php echo navLink("musicians", $currentPage); ?> href="musicians.php">Musicians</a></li>
		<li class="navLi"><a <?php echo navLink("inbox", $currentPage); ?> href="inbox.php">Inbox<?php if ($unreadCount > 0) { ?> <span class="badge"><?= $unreadCount ?></span><?php } ?></a></li>

		<!-- navRight pushes this item and everything after it to the right side of the bar -->
		<li class="navLi navRight"><a class="btn btnPrimary" href="new-post.php">New post</a></li>
		<li class="navLi">
			<a <?php echo navLink("profile", $currentPage); ?> href="edit-profile.php">
				<span class="avatarSmall" aria-hidden="true"><?= escape($userInitials) ?></span>
				<?= escape($userName) ?>
			</a>
		</li>
		<li class="navLi">
			<form method="post" action="logout.php">
				<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
				<button class="btn" type="submit">Sign out</button>
			</form>
		</li>
	</ul>
</header>
<?php if ($notice !== '') { ?>
	<div class="page narrow"><p class="banner" role="status"><?= escape($notice) ?></p></div>
<?php } ?>
