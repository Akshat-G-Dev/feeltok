<?php
// FT-13 Happiness Calendar: the mood emoji of each of the last 14 days.
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/moods.php';

$calendar = last_moods($db, (int) $_SESSION['user_id']);
$given = count(array_filter($calendar, fn($mood) => $mood !== null));
$often = most_often($calendar);
$today = array_key_last($calendar);

$title = 'Happiness Calendar';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-1">Happiness Calendar</h1>
<p class="text-secondary mb-3">Your mood on each of the last 14 days.</p>
<?php if ($given > 0): ?>
    <p class="calendar-summary">You gave your mood on <?= $given ?> of the last 14 days. Most often: <?= MOODS[$often]['emoji'] ?> <?= e(MOODS[$often]['name']) ?>.</p>
<?php else: ?>
    <p class="calendar-summary">No moods yet - FeelTok asks you after you log in.</p>
<?php endif; ?>
<ol class="calendar list-unstyled">
    <?php foreach ($calendar as $day => $mood): ?>
        <li class="calendar-day<?= $day === $today ? ' calendar-today' : '' ?>">
            <span class="calendar-date"><?= date('D', strtotime($day)) ?><br><?= date('d/m', strtotime($day)) ?></span>
            <?php if ($mood !== null): ?>
                <span class="calendar-emoji" aria-hidden="true"><?= MOODS[$mood]['emoji'] ?></span>
                <span><?= e(MOODS[$mood]['name']) ?></span>
            <?php else: ?>
                <span class="calendar-emoji text-secondary" aria-hidden="true">–</span>
                <span class="visually-hidden">No mood</span>
            <?php endif; ?>
            <?php if ($day === $today): ?>
                <span class="calendar-label">Today</span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
<?php require __DIR__ . '/includes/footer.php'; ?>
