<?php
// FT-13 Mood after log in: "How is your mood today?" with four emojis, once a day.
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/moods.php';

$me = (int) $_SESSION['user_id'];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && save_mood($db, $me, (int) ($_POST['mood'] ?? 0))) {
    $_SESSION['flash'] = 'Thanks, your mood for today is saved.';
}
// a user who has given the mood today goes on to the home page
if (has_mood_today($db, $me)) {
    header('Location: home.php');
    exit;
}

$title = 'Mood of the day';
require __DIR__ . '/includes/header.php';
?>
<div class="form-page mx-auto text-center">
    <h1 class="h3 mb-2">How is your mood today?</h1>
    <p class="text-secondary mb-4">Choose one emoji. We ask once a day.</p>
    <form method="post" class="row g-3">
        <?php foreach (MOODS as $number => $mood): ?>
            <div class="col-6">
                <button type="submit" name="mood" value="<?= $number ?>" class="mood-choice w-100">
                    <span class="mood-emoji" aria-hidden="true"><?= $mood['emoji'] ?></span>
                    <span><?= e($mood['name']) ?></span>
                </button>
            </div>
        <?php endforeach; ?>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
