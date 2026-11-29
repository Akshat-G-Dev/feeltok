<?php
// FT-05 Home page after log in: the greeting, the six values and the messages.
require_once __DIR__ . '/includes/auth.php';
require_user(); // FT-07 an admin is sent to the admin dashboard
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/values.php';

// Messages are posted from FT-10 (Sprint 2); until then there are none.
$message_count = (int) $db->query("SELECT COUNT(*) FROM posts WHERE status = 'active'")->fetch_row()[0];

// FT-10 the message after a new post
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$title = 'Home';
require __DIR__ . '/includes/header.php';
?>
<div class="home mx-auto">
    <?php if ($flash): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
    <?php endif; ?>
    <h1 class="h3 mb-1">Hello, <?= e($_SESSION['name']) ?></h1>
    <p class="text-secondary mb-4">Welcome to FeelTok.</p>

    <h2 class="h6 text-uppercase text-secondary mb-3">The six values</h2>
    <div class="row g-2 mb-4">
        <?php foreach (SIX_VALUES as $key => $name): ?>
            <div class="col-6 col-md-4">
                <div class="value-card value-<?= $key ?>"><?= e($name) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 text-uppercase text-secondary mb-0">Messages</h2>
        <a href="post.php" class="btn btn-dark">Share a Hi Six</a>
    </div>
    <div class="card border-0">
        <div class="card-body text-center py-5">
            <?php if ($message_count === 0): ?>
                <p class="mb-0">No messages yet - share the first Hi Six!</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
