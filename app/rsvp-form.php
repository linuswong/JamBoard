<?php
$going = $attendance['mine'] ?? false;
$total = $attendance['total'] ?? 0;
$full = $total >= (int) $post['event_capacity'];
$started = eventDate($post['event_at']) <= new DateTimeImmutable('now');
?>
<?php if (!$going && ($full || $started)) { ?>
	<span class="muted"><?= $started ? 'Event started' : 'Full' ?></span>
<?php } else { ?>
	<form method="post" action="rsvp.php">
		<input type="hidden" name="csrf" value="<?= escape(csrfToken()) ?>"/>
		<input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>"/>
		<input type="hidden" name="return" value="<?= escape($rsvpReturn) ?>"/>
		<button class="btn<?= $going ? '' : ' btnPrimary' ?>" type="submit" name="action" value="<?= $going ? 'cancel' : 'join' ?>"><?= $going ? 'Cancel RSVP' : 'RSVP' ?></button>
	</form>
<?php } ?>
