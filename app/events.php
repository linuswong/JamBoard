<?php
declare(strict_types=1);

require_once __DIR__ . '/board.php';

function eventDate(string $date): DateTimeImmutable
{
    return new DateTimeImmutable($date, new DateTimeZone('America/Los_Angeles'));
}

function eventAttendance(array $posts, int $userId): array
{
    $ids = [];
    foreach ($posts as $post) {
        if ($post['type'] === 'event') {
            $ids[] = (int) $post['id'];
        }
    }
    if ($ids === []) {
        return [];
    }
    $marks = implode(', ', array_fill(0, count($ids), '?'));
    $query = database()->prepare('SELECT post_id, COUNT(*) AS total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine
        FROM event_rsvps WHERE post_id IN (' . $marks . ') GROUP BY post_id');
    $query->execute([$userId, ...$ids]);
    $counts = [];
    foreach ($query as $row) {
        $counts[$row['post_id']] = ['total' => (int) $row['total'], 'mine' => (bool) $row['mine']];
    }
    return $counts;
}

function changeRsvp(int $postId, int $userId, bool $going): string
{
    $db = database();
    $db->beginTransaction();
    try {
        // Let only one RSVP change for this event run at a time.
        $lock = $db->prepare('SELECT pg_advisory_xact_lock(CAST(? AS BIGINT))');
        $lock->execute([-$postId]);
        $lock->closeCursor();
        $query = $db->prepare("SELECT event_at, event_capacity FROM wanted_posts WHERE id = ? AND type = 'event'");
        $query->execute([$postId]);
        $event = $query->fetch();
        if (!$event) {
            $message = 'That event could not be found.';
        } elseif (!$going) {
            $db->prepare('DELETE FROM event_rsvps WHERE post_id = ? AND user_id = ?')->execute([$postId, $userId]);
            $message = 'RSVP canceled.';
        } elseif (eventDate($event['event_at']) <= new DateTimeImmutable('now')) {
            $message = 'This event has already started.';
        } else {
            $count = $db->prepare('SELECT COUNT(*) AS total, MAX(CASE WHEN user_id = ? THEN 1 ELSE 0 END) AS mine FROM event_rsvps WHERE post_id = ?');
            $count->execute([$userId, $postId]);
            $spots = $count->fetch();
            if ($spots['mine']) {
                $message = 'You are already on the list.';
            } elseif ((int) $spots['total'] >= (int) $event['event_capacity']) {
                $message = 'This event is full.';
            } else {
                $db->prepare('INSERT INTO event_rsvps (post_id, user_id) VALUES (?, ?)')->execute([$postId, $userId]);
                $message = 'RSVP confirmed.';
            }
        }
        $db->commit();
        return $message;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}
