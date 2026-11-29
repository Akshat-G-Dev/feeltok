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
