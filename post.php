<?php
// FT-10 Post a Hi Six message: choose one of the six values and write a message of 1-280 characters.
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/posts.php';

$value = $_POST['value'] ?? '';
$text = trim($_POST['text'] ?? '');
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $errors = post_errors($value, $text);
    if (!$errors) {
        create_post($db, (int) $_SESSION['user_id'], $value, $text);
        $_SESSION['flash'] = 'Your Hi Six is posted.';
        header('Location: home.php');
        exit;
    }
}

$title = 'New post';
require __DIR__ . '/includes/header.php';
?>
<div class="form-page mx-auto">
    <h1 class="h3 mb-3">Share a Hi Six</h1>
    <form method="post" novalidate>
        <fieldset class="mb-3">
            <legend class="form-label fs-6">Choose a value</legend>
            <div class="row g-2">
                <?php foreach (SIX_VALUES as $key => $name): ?>
                    <div class="col-6">
                        <input type="radio" class="btn-check" name="value" id="value-<?= $key ?>" value="<?= e($name) ?>"<?= $value === $name ? ' checked' : '' ?>>
                        <label class="value-choice value-<?= $key ?>" for="value-<?= $key ?>"><?= e($name) ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['value'])): ?>
                <div class="invalid-feedback d-block"><?= e($errors['value']) ?></div>
            <?php endif; ?>
        </fieldset>
        <div class="mb-3">
            <label for="text" class="form-label">Your message</label>
            <textarea id="text" name="text" class="form-control<?= isset($errors['text']) ? ' is-invalid' : '' ?>" rows="4" maxlength="280" required><?= e($text) ?></textarea>
            <?php if (isset($errors['text'])): ?>
                <div class="invalid-feedback"><?= e($errors['text']) ?></div>
            <?php endif; ?>
            <div class="form-text">1 to 280 characters.</div>
        </div>
        <div class="d-grid">
            <button type="submit" class="btn btn-dark btn-lg">Post</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
