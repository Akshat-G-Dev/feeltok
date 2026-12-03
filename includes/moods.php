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

// FT-13 Happiness Calendar: the last 14 days, oldest first, each with its mood or null; "today" comes from the database clock
function last_moods(mysqli $db, int $user_id, int $days = 14): array
{
    $today = $db->query('SELECT CURDATE()')->fetch_row()[0];
    $stmt = $db->prepare('SELECT mood_date, mood FROM moods WHERE user_id = ? AND mood_date > CURDATE() - INTERVAL ? DAY');
    $stmt->bind_param('ii', $user_id, $days);
    $stmt->execute();
    $given = [];
    foreach ($stmt->get_result()->fetch_all() as [$day, $mood]) {
        $given[$day] = (int) $mood;
    }
    $calendar = [];
    for ($n = $days - 1; $n >= 0; $n--) {
        $day = date('Y-m-d', strtotime("$today -$n day"));
        $calendar[$day] = $given[$day] ?? null;
    }
    return $calendar;
}

// FT-13 the mood given most often in the calendar (on a tie, the one given last); null when there is none
function most_often(array $calendar): ?int
{
    $count = [];
    $last = [];
    $n = 0;
    foreach ($calendar as $mood) {
        $n++;
        if ($mood !== null) {
            $count[$mood] = ($count[$mood] ?? 0) + 1;
            $last[$mood] = $n;
        }
    }
    $best = null;
    foreach ($count as $mood => $times) {
        if ($best === null || $times > $count[$best] || ($times === $count[$best] && $last[$mood] > $last[$best])) {
            $best = $mood;
        }
    }
    return $best;
}
