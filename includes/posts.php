<?php
// FT-10 Posting a Hi Six message: the checks, and the query with a prepared statement.
require_once __DIR__ . '/values.php';

// one message for each wrong field
function post_errors(string $value, string $text): array
{
    $errors = [];
    if (!in_array($value, SIX_VALUES, true)) {
        $errors['value'] = 'Please choose a value';
    }
    $length = mb_strlen(trim($text));
    if ($length < 1 || $length > 280) {
        $errors['text'] = 'Please write a message of 1 to 280 characters';
    }
    return $errors;
}

// saves a new post of the user and returns its id
function create_post(mysqli $db, int $user_id, string $value, string $text): int
{
    $text = trim($text);
    $stmt = $db->prepare('INSERT INTO posts (user_id, value, text) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $user_id, $value, $text);
    $stmt->execute();
    return $db->insert_id;
}

// FT-11 the newest visible posts with their authors; the minutes since each post come from the database clock
function feed_posts(mysqli $db, int $limit = 50): array
{
    $stmt = $db->prepare("SELECT p.id, p.value, p.text, p.created_at, u.name, TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) AS minutes
                          FROM posts p JOIN users u ON u.id = p.user_id
                          WHERE p.status = 'active' ORDER BY p.created_at DESC, p.id DESC LIMIT ?");
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// FT-11 the time of a post: "just now", "5 min ago", "2 h ago", or the date when it is older than a day
function post_time(int $minutes, string $created_at): string
{
    if ($minutes < 1) {
        return 'just now';
    }
    if ($minutes < 60) {
        return "$minutes min ago";
    }
    if ($minutes < 24 * 60) {
        return intdiv($minutes, 60) . ' h ago';
    }
    return date('d/m/Y', strtotime($created_at));
}
