<?php
// FT-14 Notifications: newest first, the unread ones highlighted and counted in the menu;
// after the page has shown them, all of them are marked as read.
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/notifications.php';
require_once __DIR__ . '/includes/posts.php';

$me = (int) $_SESSION['user_id'];
$notes = my_notifications($db, $me);

$title = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<div class="home mx-auto">
    <h1 class="h3 mb-4">Notifications</h1>
    <?php if (!$notes): ?>
        <p class="text-secondary">No notifications yet.</p>
    <?php else: ?>
        <ul class="list-group mb-3">
            <?php foreach ($notes as $note): ?>
                <li class="list-group-item py-3<?= $note['is_read'] ? '' : ' notification-unread' ?>">
                    <div><?= e($note['message']) ?></div>
                    <div class="text-secondary"><?= post_time((int) $note['minutes'], $note['created_at']) ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
mark_all_read($db, $me);
require __DIR__ . '/includes/footer.php';
