<?php
// FT-05 Home page after log in: the greeting, the six values and the messages.
// FT-11 Home feed: up to 50 visible posts, newest first, with the author, the value and the time.
require_once __DIR__ . '/includes/auth.php';
require_user(); // FT-07 an admin is sent to the admin dashboard
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/posts.php';

$posts = feed_posts($db);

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
    <?php if (!$posts): ?>
        <div class="card border-0">
            <div class="card-body text-center py-5">
                <p class="mb-0">No messages yet - share the first Hi Six!</p>
            </div>
        </div>
    <?php endif; ?>
    <?php foreach ($posts as $post): ?>
        <article class="card border-0 mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="value-badge value-<?= array_search($post['value'], SIX_VALUES, true) ?>"><?= e($post['value']) ?></span>
                    <span class="text-secondary"><?= e($post['name']) ?> · <?= post_time((int) $post['minutes'], $post['created_at']) ?></span>
                </div>
                <p class="mb-0"><?= nl2br(e($post['text'])) ?></p>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
