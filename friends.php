<?php
// FT-34 Search for a friend: at least two letters of a name, without myself.
// FT-35 Send a friend request: saved as pending, the user gets a notification.
// FT-36 Accept or decline a request, and my friends from the database (they replace the four friends of FT-33).
require_once __DIR__ . '/includes/auth.php';
require_user();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/friends.php';

$me = (int) $_SESSION['user_id'];
$search = trim($_GET['name'] ?? '');
$searched = isset($_GET['name']);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['receiver_id'])) {
        $name = send_request($db, $me, $_SESSION['name'], (int) $_POST['receiver_id']);
        if ($name !== '') {
            $_SESSION['flash'] = "Request sent to $name.";
        }
    } elseif (isset($_POST['accept_id'])) {
        $name = accept_request($db, $me, $_SESSION['name'], (int) $_POST['accept_id']);
        if ($name !== '') {
            $_SESSION['flash'] = "You and $name are now friends.";
        }
    } elseif (isset($_POST['decline_id'])) {
        if (decline_request($db, $me, (int) $_POST['decline_id'])) {
            $_SESSION['flash'] = 'Request declined.';
        }
    }
    header('Location: friends.php' . ($searched ? '?name=' . urlencode($search) : ''));
    exit;
}
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$found = $searched ? search_users($db, $search, $me) : [];
$links = friend_links($db, $me);
$labels = ['sent' => 'Request sent', 'received' => 'Request received', 'friends' => 'Friends'];
$requests = pending_requests($db, $me);
$friends = my_friends($db, $me);

$title = 'Friends';
require __DIR__ . '/includes/header.php';
?>
<div class="home mx-auto">
    <?php if ($flash): ?>
        <div class="alert alert-success" role="status"><?= e($flash) ?></div>
    <?php endif; ?>
    <h1 class="h3 mb-4">Friends</h1>

    <h2 class="h6 text-uppercase text-secondary mb-3">Find friends</h2>
    <form method="get" class="d-flex gap-2 mb-3" role="search">
        <label for="name" class="visually-hidden">Name</label>
        <input type="search" id="name" name="name" class="form-control" maxlength="30"
               placeholder="Name (at least two letters)" value="<?= e($search) ?>">
        <button type="submit" class="btn btn-dark">Search</button>
    </form>
    <?php if ($searched && mb_strlen($search) < 2): ?>
        <p class="text-danger mb-4">Type at least two letters.</p>
    <?php elseif ($searched && !$found): ?>
        <p class="text-secondary mb-4">No users found.</p>
    <?php elseif ($found): ?>
        <ul class="list-group mb-4">
            <?php foreach ($found as $user): ?>
                <li class="list-group-item d-flex align-items-center gap-3 py-3">
                    <span class="friend-initial"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
                    <span class="flex-grow-1"><?= e($user['name']) ?></span>
                    <?php if (isset($links[$user['id']])): ?>
                        <button type="button" class="btn btn-outline-secondary" disabled><?= $labels[$links[$user['id']]] ?></button>
                    <?php else: ?>
                        <form method="post" action="friends.php?name=<?= urlencode($search) ?>" class="mb-0">
                            <input type="hidden" name="receiver_id" value="<?= (int) $user['id'] ?>">
                            <button type="submit" class="btn btn-dark">Send request</button>
                        </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($requests): ?>
        <h2 class="h6 text-uppercase text-secondary mb-3">Requests</h2>
        <ul class="list-group mb-4">
            <?php foreach ($requests as $user): ?>
                <li class="list-group-item d-flex flex-wrap align-items-center gap-2 py-3">
                    <span class="friend-initial"><?= e(mb_substr($user['name'], 0, 1)) ?></span>
                    <span class="flex-grow-1 ms-1"><?= e($user['name']) ?></span>
                    <form method="post" class="d-flex gap-2 mb-0">
                        <button type="submit" name="accept_id" value="<?= (int) $user['id'] ?>" class="btn btn-dark">Accept</button>
                        <button type="submit" name="decline_id" value="<?= (int) $user['id'] ?>" class="btn btn-outline-dark">Decline</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2 class="h6 text-uppercase text-secondary mb-3">My friends</h2>
    <?php if (!$friends): ?>
        <p class="text-secondary mb-0">No friends yet - find friends above.</p>
    <?php else: ?>
        <ul class="list-group mb-3">
            <?php foreach ($friends as $friend): ?>
                <li class="list-group-item d-flex align-items-center gap-3 py-3">
                    <span class="friend-initial"><?= e(mb_substr($friend['name'], 0, 1)) ?></span>
                    <span><?= e($friend['name']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
