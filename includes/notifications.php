<?php
// FT-14 Notifications: the queries, each with a prepared statement.

// my newest notifications; the minutes since each one come from the database clock
function my_notifications(mysqli $db, int $me, int $limit = 50): array
{
    $stmt = $db->prepare('SELECT id, message, is_read, created_at, TIMESTAMPDIFF(MINUTE, created_at, NOW()) AS minutes
                          FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ?');
    $stmt->bind_param('ii', $me, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// the number of my unread notifications, for the menu
function unread_count(mysqli $db, int $me): int
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $me);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
}

// marks all my notifications as read (after the Notifications page has shown them)
function mark_all_read(mysqli $db, int $me): void
{
    $stmt = $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $stmt->bind_param('i', $me);
    $stmt->execute();
}
