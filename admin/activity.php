<?php
// FT-16 Admin deletes an off-topic post: the visible posts, each with a reason box and a Delete button.
// FT-15 completes this page as the Activity view (02/12).
require_once __DIR__ . '/../includes/auth.php';
require_role('admin', 'super_admin');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/posts.php';

$error = '';
$error_id = 0;
$reason = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $post_id = (int) ($_POST['post_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    if (mb_strlen($reason) < 3 || mb_strlen($reason) > 200) {
        $error = 'Please give a reason of 3 to 200 characters';
        $error_id = $post_id;
    } elseif (delete_post($db, $post_id, $reason)) {
        $_SESSION['flash'] = 'The post was deleted and its author was told the reason.';
        header('Location: activity.php');
        exit;
    }
}
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$posts = feed_posts($db);

$title = 'Activity';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="h3 mb-1">Activity</h1>
<p class="text-muted mb-4">The visible posts, newest first. Delete a post that is not about the six values and give its author the reason.</p>
<?php if ($flash): ?>
    <div class="alert alert-success" role="status"><?= e($flash) ?></div>
<?php endif; ?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-stack align-middle mb-0">
            <thead><tr><th>Author</th><th>Message</th><th>Delete with a reason</th></tr></thead>
            <tbody>
            <?php foreach ($posts as $post): ?>
                <tr>
                    <td data-label="Author"><?= e($post['name']) ?></td>
                    <td data-label="Message"><?= e($post['text']) ?></td>
                    <td data-label="Delete">
                        <form method="post" class="d-flex gap-2 mb-0">
                            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
                            <label for="reason-<?= (int) $post['id'] ?>" class="visually-hidden">Reason</label>
                            <input type="text" id="reason-<?= (int) $post['id'] ?>" name="reason" maxlength="200" placeholder="Reason"
                                   class="form-control<?= $error_id === (int) $post['id'] ? ' is-invalid' : '' ?>"
                                   value="<?= $error_id === (int) $post['id'] ? e($reason) : '' ?>">
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                        <?php if ($error_id === (int) $post['id']): ?>
                            <div class="text-danger mt-1"><?= e($error) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$posts): ?>
                <tr><td colspan="3" class="text-muted">No posts yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
