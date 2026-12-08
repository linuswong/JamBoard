<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

function contactBetween(int $first, int $second): ?array
{
    $query = database()->prepare('SELECT id, status FROM contact_requests WHERE user_low = ? AND user_high = ?');
    $query->execute([min($first, $second), max($first, $second)]);
    return $query->fetch() ?: null;
}

function sendContactRequest(int $sender, int $recipient, ?int $postId, string $note): bool
{
    $query = database()->prepare('INSERT INTO contact_requests (sender_id, recipient_id, user_low, user_high, post_id, note)
        VALUES (?, ?, ?, ?, ?, ?) ON CONFLICT (user_low, user_high) DO NOTHING');
    $query->execute([$sender, $recipient, min($sender, $recipient), max($sender, $recipient), $postId, $note]);
    return $query->rowCount() === 1;
}

function respondToContact(int $request, int $recipient, string $status): bool
{
    $query = database()->prepare("UPDATE contact_requests SET status = ? WHERE id = ? AND recipient_id = ? AND status = 'pending'");
    $query->execute([$status, $request, $recipient]);
    return $query->rowCount() === 1;
}

function inboxRequests(int $userId): array
{
    $query = database()->prepare("SELECT r.id, r.sender_id, r.recipient_id, r.note, r.status, r.post_id,
        sender.name AS sender_name, recipient.name AS recipient_name, p.title AS post_title
        FROM contact_requests r JOIN users sender ON sender.id = r.sender_id JOIN users recipient ON recipient.id = r.recipient_id
        LEFT JOIN wanted_posts p ON p.id = r.post_id
        WHERE r.sender_id = ? OR r.recipient_id = ? ORDER BY r.created_at DESC, r.id DESC");
    $query->execute([$userId, $userId]);
    return $query->fetchAll();
}

function inboxConversation(int $id, int $userId): ?array
{
    $query = database()->prepare("SELECT r.note, r.sender_id, u.id AS person_id, u.name AS person_name, u.email AS person_email
        FROM contact_requests r JOIN users u ON u.id = CASE WHEN r.sender_id = ? THEN r.recipient_id ELSE r.sender_id END
        WHERE r.id = ? AND r.status = 'accepted' AND (r.sender_id = ? OR r.recipient_id = ?)");
    $query->execute([$userId, $id, $userId, $userId]);
    return $query->fetch() ?: null;
}

function sendMessage(int $conversation, int $userId, string $body): bool
{
    $query = database()->prepare("INSERT INTO messages (request_id, sender_id, body)
        SELECT id, CAST(? AS BIGINT), ? FROM contact_requests
        WHERE id = ? AND status = 'accepted' AND (sender_id = ? OR recipient_id = ?)");
    $query->execute([$userId, $body, $conversation, $userId, $userId]);
    return $query->rowCount() === 1;
}

function conversationMessages(int $conversation, int $userId): array
{
    $db = database();
    // Select after the update so every message marked as read is included in the thread.
    $read = $db->prepare("UPDATE messages SET read_at = CURRENT_TIMESTAMP WHERE request_id = ? AND sender_id <> ? AND read_at IS NULL
        AND EXISTS (SELECT 1 FROM contact_requests r WHERE r.id = messages.request_id AND r.status = 'accepted'
            AND (r.sender_id = ? OR r.recipient_id = ?))");
    $read->execute([$conversation, $userId, $userId, $userId]);
    $query = $db->prepare("SELECT m.sender_id, m.body FROM messages m JOIN contact_requests r ON r.id = m.request_id
        WHERE m.request_id = ? AND r.status = 'accepted' AND (r.sender_id = ? OR r.recipient_id = ?) ORDER BY m.id");
    $query->execute([$conversation, $userId, $userId]);
    return $query->fetchAll();
}

function inboxUnreadCount(int $userId): int
{
    $query = database()->prepare("SELECT
        (SELECT COUNT(*) FROM contact_requests WHERE recipient_id = ? AND status = 'pending') +
        (SELECT COUNT(*) FROM messages m JOIN contact_requests r ON r.id = m.request_id WHERE m.read_at IS NULL
         AND m.sender_id <> ? AND r.status = 'accepted' AND (r.sender_id = ? OR r.recipient_id = ?))");
    $query->execute([$userId, $userId, $userId, $userId]);
    return (int) $query->fetchColumn();
}
