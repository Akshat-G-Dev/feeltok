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
