<?php
// FT-34 to FT-36 Friends: every query uses a prepared statement.

// FT-34 the users (role user) whose names contain the letters, without me, A to Z; at least two letters are needed
function search_users(mysqli $db, string $letters, int $me): array
{
    $letters = trim($letters);
    if (mb_strlen($letters) < 2) {
        return [];
    }
    $like = '%' . addcslashes($letters, '%_\\') . '%';
    $stmt = $db->prepare("SELECT id, name FROM users WHERE role = 'user' AND id <> ? AND name LIKE ? ORDER BY name, id");
    $stmt->bind_param('is', $me, $like);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// FT-35 my link with each user, by user id: 'sent' (I asked him), 'received' (he asked me) or 'friends' (accepted)
function friend_links(mysqli $db, int $me): array
{
    $stmt = $db->prepare('SELECT sender_id, receiver_id, status FROM friends WHERE sender_id = ? OR receiver_id = ?');
    $stmt->bind_param('ii', $me, $me);
    $stmt->execute();
    $links = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $other = (int) ($row['sender_id'] == $me ? $row['receiver_id'] : $row['sender_id']);
        $links[$other] = $row['status'] === 'accepted' ? 'friends' : ($row['sender_id'] == $me ? 'sent' : 'received');
    }
    return $links;
}

// FT-35 saves a pending request and notifies the user; returns his name, or '' when the request cannot be sent
function send_request(mysqli $db, int $me, string $my_name, int $to): string
{
    $stmt = $db->prepare("SELECT name FROM users WHERE id = ? AND role = 'user'");
    $stmt->bind_param('i', $to);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user || $to === $me || isset(friend_links($db, $me)[$to])) {
        return ''; // not a user, myself, or already a request between us
    }
    $stmt = $db->prepare('INSERT INTO friends (sender_id, receiver_id) VALUES (?, ?)');
    $stmt->bind_param('ii', $me, $to);
    $stmt->execute();
    $message = $my_name . ' sent you a friend request.';
    $stmt = $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $stmt->bind_param('is', $to, $message);
    $stmt->execute();
    return $user['name'];
}

// FT-36 the users who sent me a request that is still pending, oldest first
function pending_requests(mysqli $db, int $me): array
{
    $stmt = $db->prepare("SELECT u.id, u.name FROM friends f JOIN users u ON u.id = f.sender_id
                          WHERE f.receiver_id = ? AND f.status = 'pending' ORDER BY f.created_at, f.id");
    $stmt->bind_param('i', $me);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// FT-36 accepts the request of a user and notifies him; returns his name, or '' when there is no such request
function accept_request(mysqli $db, int $me, string $my_name, int $from): string
{
    $stmt = $db->prepare("UPDATE friends SET status = 'accepted' WHERE sender_id = ? AND receiver_id = ? AND status = 'pending'");
    $stmt->bind_param('ii', $from, $me);
    $stmt->execute();
    if ($stmt->affected_rows !== 1) {
        return '';
    }
    $message = $my_name . ' accepted your friend request.';
    $stmt = $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $stmt->bind_param('is', $from, $message);
    $stmt->execute();
    $stmt = $db->prepare('SELECT name FROM users WHERE id = ?');
    $stmt->bind_param('i', $from);
    $stmt->execute();
    return $stmt->get_result()->fetch_row()[0] ?? '';
}

// FT-36 declines the request of a user: the request is removed and nobody is added
function decline_request(mysqli $db, int $me, int $from): bool
{
    $stmt = $db->prepare("DELETE FROM friends WHERE sender_id = ? AND receiver_id = ? AND status = 'pending'");
    $stmt->bind_param('ii', $from, $me);
    $stmt->execute();
    return $stmt->affected_rows === 1;
}

// FT-36 my friends (accepted in either direction), A to Z
function my_friends(mysqli $db, int $me): array
{
    $stmt = $db->prepare("SELECT u.id, u.name FROM friends f
                          JOIN users u ON u.id = IF(f.sender_id = ?, f.receiver_id, f.sender_id)
                          WHERE (f.sender_id = ? OR f.receiver_id = ?) AND f.status = 'accepted' ORDER BY u.name, u.id");
    $stmt->bind_param('iii', $me, $me, $me);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
