<?php
// FT-13 Mood of the day: four emojis and one mood for each user and day; "today" comes from the database clock.

// the four moods, from the best to the lowest (moods.mood is 1 to 4)
const MOODS = [
    4 => ['emoji' => '😄', 'name' => 'Super happy'],
    3 => ['emoji' => '🙂', 'name' => 'Happy'],
    2 => ['emoji' => '😐', 'name' => 'Neutral'],
    1 => ['emoji' => '😢', 'name' => 'Sad'],
];

// has the user already given a mood today?
function has_mood_today(mysqli $db, int $user_id): bool
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM moods WHERE user_id = ? AND mood_date = CURDATE()');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0] > 0;
}

// saves the mood of today; a second mood on the same day is not saved (one_mood_per_day)
function save_mood(mysqli $db, int $user_id, int $mood): bool
{
    if (!isset(MOODS[$mood])) {
        return false;
    }
    $stmt = $db->prepare('INSERT IGNORE INTO moods (user_id, mood, mood_date) VALUES (?, ?, CURDATE())');
    $stmt->bind_param('ii', $user_id, $mood);
    $stmt->execute();
    return $stmt->affected_rows === 1;
}
