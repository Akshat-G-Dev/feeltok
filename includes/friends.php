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
