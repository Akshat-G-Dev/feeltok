<?php
// FT-12 Reactions: a Hi Six emoji for each of the six values; one reaction per user on each post.
require_once __DIR__ . '/values.php';

// the emoji of each value, in the order of SIX_VALUES
const VALUE_EMOJIS = ['Love' => '❤️', 'Gratitude' => '🙏', 'Apology' => '🙇', 'Appreciation' => '👏', 'Mindfulness' => '🧘', 'Thank you' => '💐'];

// saves my reaction to a visible post (a new one, or my old one changed) and notifies the author;
// returns false for a wrong post or value
function react(mysqli $db, int $me, string $my_name, int $post_id, string $value): bool
{
    if (!in_array($value, SIX_VALUES, true)) {
        return false;
    }
    $stmt = $db->prepare("SELECT user_id FROM posts WHERE id = ? AND status = 'active'");
    $stmt->bind_param('i', $post_id);
    $stmt->execute();
    $author = (int) ($stmt->get_result()->fetch_row()[0] ?? 0);
    if ($author === 0) {
        return false;
    }
    $stmt = $db->prepare('SELECT value FROM reactions WHERE post_id = ? AND user_id = ?');
    $stmt->bind_param('ii', $post_id, $me);
    $stmt->execute();
    if (($stmt->get_result()->fetch_row()[0] ?? '') === $value) {
        return true; // the same emoji again: nothing changes
    }
    $stmt = $db->prepare('INSERT INTO reactions (post_id, user_id, value) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE value = ?');
    $stmt->bind_param('iiss', $post_id, $me, $value, $value);
    $stmt->execute();
    if ($author !== $me) {
        $message = "$my_name reacted $value to your post.";
        $stmt = $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
        $stmt->bind_param('is', $author, $message);
        $stmt->execute();
    }
    return true;
}

// the reactions of the visible posts: [post id][value] => ['total' => count, 'mine' => 1 when it is my reaction]
function post_reactions(mysqli $db, int $me): array
{
    $stmt = $db->prepare("SELECT r.post_id, r.value, COUNT(*) AS total, MAX(r.user_id = ?) AS mine
                          FROM reactions r JOIN posts p ON p.id = r.post_id
                          WHERE p.status = 'active' GROUP BY r.post_id, r.value");
    $stmt->bind_param('i', $me);
    $stmt->execute();
    $reactions = [];
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $reactions[$row['post_id']][$row['value']] = ['total' => (int) $row['total'], 'mine' => (int) $row['mine']];
    }
    return $reactions;
}
