<?php
	/*
	 * footer.php: the footer shared by every page.
	 * Included at the bottom of each page with: <?php include "footer.php"; ?>
	 *
	 * Our class pages print the year with JavaScript (document.write).
	 * Since this is a PHP file, date("Y") prints the current year from the server instead.
	 */
?>
<footer id="siteFooter">
	<p>Jam Board, a CSEN 161 class project for SCU musicians. Copyright &copy; <?php echo date("Y"); ?></p>
	<p><a href="#">Safety tips</a> <a href="about.php">About</a></p>
</footer>
