<?php
// Automatic checks. Open http://localhost/feeltok/tests/tests.php
// or run: C:\xampp\php\php.exe tests\tests.php
require __DIR__ . '/../includes/db.php';

$results = [];

function check($name, $ok)
{
    global $results;
    $results[] = [$name, (bool) $ok];
}

function count_rows($db, $sql)
{
    return (int) $db->query($sql)->fetch_row()[0];
}

// FT-01 project set-up
check('FT-01 The database connection works', $db->ping());
foreach (['users', 'posts', 'reactions', 'moods', 'notifications'] as $table) {
    check("FT-01 Table '$table' exists", $db->query("SHOW TABLES LIKE '$table'")->num_rows === 1);
}
check('FT-01 One super admin account exists', count_rows($db, "SELECT COUNT(*) FROM users WHERE role = 'super_admin'") === 1);
check('FT-01 An admin account exists', count_rows($db, "SELECT COUNT(*) FROM users WHERE role = 'admin'") >= 1);
check('FT-01 Four test users exist', count_rows($db, "SELECT COUNT(*) FROM users WHERE role = 'user'") >= 4);
$hash = $db->query("SELECT password FROM users WHERE email = 'sara@feeltok.test'")->fetch_row()[0] ?? '';
check('FT-01 Test passwords are stored as hashes', $hash !== 'Test@1234' && password_verify('Test@1234', $hash));
check('FT-01 The shared header and footer exist', is_file(__DIR__ . '/../includes/header.php') && is_file(__DIR__ . '/../includes/footer.php'));

// FT-02 welcome page: read the HTML that index.php sends to a visitor (the real session is kept as it is)
require_once __DIR__ . '/../includes/auth.php';
$saved_session = $_SESSION;
$_SESSION = [];
ob_start();
include __DIR__ . '/../index.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-02 The welcome page shows the logo', str_contains($page, 'alt="FeelTok logo"') && is_file(__DIR__ . '/../assets/img/logo-mark.png'));
check('FT-02 The welcome page shows the tagline', str_contains($page, 'Feel the need. Knead the feel.'));
$all_values = true;
foreach (['Love', 'Gratitude', 'Apology', 'Appreciation', 'Mindfulness', 'Thank you'] as $value) {
    $all_values = $all_values && str_contains($page, ">$value<");
}
check('FT-02 The welcome page shows the six values', $all_values);
check('FT-02 The welcome page has the Create account and Log in buttons',
    str_contains($page, 'href="register.php"') && str_contains($page, 'Create account')
    && str_contains($page, 'href="login.php"') && str_contains($page, 'Log in'));
check('FT-02 The page is set to fit the phone screen width', str_contains($page, 'width=device-width'));

// FT-03 registration: the checks and the saving of a new user
require_once __DIR__ . '/../includes/validation.php';
$errors = registration_errors($db, 'Test User', 'test.user.feeltok.test', 'Test1234');
check('FT-03 An email without "@" is refused', ($errors['email'] ?? '') === 'Please enter a valid email');
$errors = registration_errors($db, 'Test User', 'sara@feeltok.test', 'Test1234');
check('FT-03 An email that is already registered is refused', ($errors['email'] ?? '') === 'This email is already registered');
$errors = registration_errors($db, 'Test User', 'test.user@feeltok.test', 'abcdefgh');
check('FT-03 A password without a number is refused', isset($errors['password']));
check('FT-03 Correct details pass every check', registration_errors($db, 'Test User', 'free.' . time() . '@feeltok.test', 'Test1234') === []);
$db->begin_transaction();
$new_id = create_user($db, 'Test User', 'check.' . time() . '@feeltok.test', 'Test1234');
$row = $db->query("SELECT password, role FROM users WHERE id = $new_id")->fetch_assoc();
$db->rollback();
check('FT-03 A new user is saved with a hashed password and the role user',
    $row && $row['role'] === 'user' && password_verify('Test1234', $row['password']));

// FT-38 simple registration: the page a visitor sees has only Name, Email and Password
$saved_session = $_SESSION;
$_SESSION = [];
ob_start();
include __DIR__ . '/../register.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-38 The registration page has only Name, Email and Password',
    str_contains($page, 'id="name"') && str_contains($page, 'id="email"') && str_contains($page, 'id="password"') && !str_contains($page, 'story'));
check('FT-38 No story is saved: the users table has no story column', $db->query("SHOW COLUMNS FROM users LIKE 'story'")->num_rows === 0);

// FT-04 log in: the check of the email and the password
check('FT-04 The right email and password are accepted', (check_login($db, 'sara@feeltok.test', 'Test@1234')['role'] ?? '') === 'user');
check('FT-04 A wrong password is refused', check_login($db, 'sara@feeltok.test', 'Wrong1234') === null);
check('FT-04 An unknown email is refused', check_login($db, 'nobody@feeltok.test', 'Test@1234') === null);

// FT-05 home page: read the HTML that home.php sends to Sara after log in
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 3, 'name' => 'Sara', 'role' => 'user'];
ob_start();
include __DIR__ . '/../home.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-05 The home page greets the user by name', str_contains($page, 'Hello, Sara'));
$all_values = true;
foreach (['Love', 'Gratitude', 'Apology', 'Appreciation', 'Mindfulness', 'Thank you'] as $value) {
    $all_values = $all_values && str_contains($page, ">$value<");
}
check('FT-05 The home page shows the six values', $all_values);
$no_messages = count_rows($db, "SELECT COUNT(*) FROM posts WHERE status = 'active'") === 0;
check('FT-05 With no messages the home page invites the user to share the first one',
    !$no_messages || str_contains($page, 'No messages yet - share the first Hi Six!'));
check('FT-05 The menu has Home and Log out and folds under a button on a phone',
    str_contains($page, 'navbar-toggler') && str_contains($page, '/home.php">Home</a>') && str_contains($page, '/logout.php">Log out</a>'));

// FT-33 friends screen, read as Sara sees it (its four hard-coded friends were replaced by real friends in FT-36)
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 3, 'name' => 'Sara', 'role' => 'user'];
ob_start();
include __DIR__ . '/../friends.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-33 The menu of a user has Friends', str_contains($page, '/friends.php">Friends</a>'));

// FT-06 admin panel: the SB Admin layout, read as an admin sees it
check('FT-06 SB Admin is stored in the project with its MIT licence',
    is_file(__DIR__ . '/../assets/vendor/sb-admin/styles.css') && is_file(__DIR__ . '/../assets/vendor/sb-admin/scripts.js')
    && str_contains((string) @file_get_contents(__DIR__ . '/../assets/vendor/sb-admin/LICENSE'), 'MIT'));
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/index.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-06 The admin panel has the SB Admin top bar and side menu',
    str_contains($page, 'sb-topnav') && str_contains($page, 'id="layoutSidenav_nav"') && str_contains($page, '/admin/index.php">Dashboard</a>'));

// FT-06 the super admin adds an admin
$db->begin_transaction();
$admin_id = create_user($db, 'Check Admin', 'check.admin.' . time() . '@feeltok.test', 'Admin1234', 'admin');
$row = $db->query("SELECT password, role FROM users WHERE id = $admin_id")->fetch_assoc();
$db->rollback();
check('FT-06 The super admin can add an admin (role admin, hashed password)',
    $row && $row['role'] === 'admin' && password_verify('Admin1234', $row['password']));
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 1, 'name' => 'Super Admin', 'role' => 'super_admin'];
ob_start();
include __DIR__ . '/../admin/admins.php';
$page = ob_get_clean();
check('FT-06 The Admins page lists the admins and has the Add admin form',
    str_contains($page, 'superadmin@feeltok.test') && str_contains($page, 'admin@feeltok.test') && str_contains($page, '>Add admin</button>'));
$super_menu = str_contains($page, '/admin/admins.php">Admins</a>');
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/index.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
check('FT-06 Only the super admin sees Admins in the side menu', $super_menu && !str_contains($page, '/admin/admins.php">Admins</a>'));

// FT-07 access by role (the real session is kept as it is)
$saved_session = $_SESSION;
$homes = [];
foreach (['user', 'admin', 'super_admin'] as $role) {
    $_SESSION = ['user_id' => 3, 'name' => 'Check', 'role' => $role];
    $homes[$role] = role_home();
}
$_SESSION = ['user_id' => 3, 'name' => 'Sara', 'role' => 'user'];
$user_ok = has_role('user') && !has_role('admin', 'super_admin');
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
$admin_ok = !has_role('user') && has_role('admin', 'super_admin');
$_SESSION = $saved_session;
check('FT-07 After log in a user goes to the home page, an admin and the super admin to the admin dashboard',
    $homes['user'] === BASE_URL . '/home.php' && $homes['admin'] === BASE_URL . '/admin/index.php' && $homes['super_admin'] === BASE_URL . '/admin/index.php');
check('FT-07 Only users can open the pages of the app, and only admins the admin pages', $user_ok && $admin_ok);

// FT-08 admin dashboard, read as an admin sees it
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/index.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$users_now = count_rows($db, "SELECT COUNT(*) FROM users WHERE role = 'user'");
check('FT-08 The dashboard shows the number of registered users', str_contains($page, 'id="user-count">' . $users_now . '<'));
$newest = newest_users($db, 10);
$dates = array_column($newest, 'created_at');
$sorted = $dates;
rsort($sorted);
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/users.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$all_listed = true;
foreach ($db->query('SELECT email FROM users') as $account) {
    $all_listed = $all_listed && str_contains($page, '>' . $account['email'] . '<');
}
check('FT-08 The Users page lists every account with its name, email, role and join date',
    $all_listed && str_contains($page, '<th>Role</th>') && str_contains($page, '<th>Joined</th>'));
check('FT-08 The dashboard lists at most 10 users, newest first', count($newest) <= 10 && count($newest) === min(10, $users_now) && $dates === $sorted);

// FT-09 access control: the helpers in auth.php (the real session is kept as it is)
$saved_session = $_SESSION;
$_SESSION = [];
check('FT-09 A visitor who is not logged in is not let in', !is_logged_in());
$_SESSION = ['user_id' => 2, 'role' => 'admin'];
check('FT-09 An admin has the admin role', has_role('admin', 'super_admin'));
$_SESSION = ['user_id' => 3, 'role' => 'user'];
check('FT-09 A user does not have the admin role', !has_role('admin', 'super_admin'));
$_SESSION = $saved_session;

// FT-09 safe output and safe queries
require_once __DIR__ . '/../includes/security.php';
check('FT-09 "<script>" typed by a user is shown as plain text', e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
check('FT-09 Quotes typed by a user cannot break out of a form field', e('" onfocus="alert(1)') === '&quot; onfocus=&quot;alert(1)');
$plain = 0;
foreach ($db->query('SELECT password FROM users') as $user) {
    $plain += password_get_info($user['password'])['algoName'] === 'unknown' ? 1 : 0;
}
check('FT-09 Every password in the database is stored as a hash', $plain === 0);
$unsafe = [];
foreach (array_merge(glob(__DIR__ . '/../*.php'), glob(__DIR__ . '/../includes/*.php')) as $file) {
    if (preg_match('/->query\(\s*(\$|"[^"]*\$)/', file_get_contents($file))) {
        $unsafe[] = basename($file);
    }
}
check('FT-09 No page puts a value straight into an SQL query (prepared statements are used)', $unsafe === []);

// NFR-02 responsive and easy to use: the shared styles of the app and of the admin panel
$app_css = (string) @file_get_contents(__DIR__ . '/../assets/css/style.css');
$admin_css = (string) @file_get_contents(__DIR__ . '/../assets/css/admin.css');
$admin_top = (string) @file_get_contents(__DIR__ . '/../includes/admin_header.php');
check('NFR-02 Buttons and form fields are at least 44 px high, and help text is as large as the body text',
    str_contains($app_css, 'min-height: 44px') && str_contains($admin_css, 'min-height: 44px') && str_contains($admin_top, 'assets/css/admin.css')
    && preg_match('/\.form-text\s*\{\s*font-size:\s*1rem;/', $app_css) && preg_match('/\.form-text\s*\{\s*font-size:\s*1rem;/', $admin_css));
$stacked = true;
foreach (['index.php', 'users.php', 'admins.php'] as $file) {
    $stacked = $stacked && str_contains((string) @file_get_contents(__DIR__ . '/../admin/' . $file), 'table-stack');
}
check('NFR-02 On a phone each row of the admin tables is shown as a block, so no column is cut off',
    $stacked && str_contains($admin_css, '.table-stack td::before'));

// Database version 2 (ERD v2, Sprint 2): the friends table and moods from 1 to 4
check("FT-35 Table 'friends' exists with one request for each pair of users",
    $db->query("SHOW TABLES LIKE 'friends'")->num_rows === 1
    && $db->query("SHOW INDEX FROM friends WHERE Key_name = 'one_request_per_pair'")->num_rows === 2);
$mood_check = false;
try {
    $mood_check = $db->query("INSERT INTO moods (user_id, mood, mood_date) VALUES ((SELECT MIN(id) FROM users), 5, '2000-01-01')") === false;
} catch (mysqli_sql_exception $e) {
    $mood_check = true;
}
$db->query("DELETE FROM moods WHERE mood_date = '2000-01-01'");
check('FT-13 A mood can only be 1 to 4 (four emojis)', $mood_check);

// FT-10 New post page, read as Sara sees it
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 3, 'name' => 'Sara', 'role' => 'user'];
ob_start();
include __DIR__ . '/../post.php';
$page = ob_get_clean();
ob_start();
include __DIR__ . '/../home.php';
$home = ob_get_clean();
$_SESSION = $saved_session;
check('FT-10 The New post page has the six values to choose and a message of at most 280 characters',
    substr_count($page, 'type="radio" class="btn-check" name="value"') === 6 && str_contains($page, 'name="text"') && str_contains($page, 'maxlength="280"'));
check('FT-10 The menu and the home page link to the New post page',
    str_contains($page, '/post.php">New post</a>') && str_contains($home, 'href="post.php" class="btn btn-dark">Share a Hi Six</a>'));

// FT-10 saving a post: the checks, then one post saved and taken back (rollback)
require_once __DIR__ . '/../includes/posts.php';
$empty = post_errors('', '');
check('FT-10 An empty message or no value is refused with a message',
    ($empty['value'] ?? '') === 'Please choose a value' && ($empty['text'] ?? '') === 'Please write a message of 1 to 280 characters'
    && isset(post_errors('Gratitude', str_repeat('a', 281))['text']));
$db->begin_transaction();
$post_id = create_post($db, 3, 'Gratitude', 'Test post from tests.php');
$saved = $db->query("SELECT user_id, value, status FROM posts WHERE id = $post_id")->fetch_assoc();
$db->rollback();
check('FT-10 A correct post is saved with its value and its user',
    post_errors('Gratitude', 'Thank you for your help today.') === []
    && ($saved['user_id'] ?? 0) == 3 && ($saved['value'] ?? '') === 'Gratitude' && ($saved['status'] ?? '') === 'active');

// FT-11 home feed: three new posts, one of them deleted, taken back at the end (rollback)
$db->begin_transaction();
$first = create_post($db, 4, 'Love', 'First test post from tests.php');
$hidden = create_post($db, 4, 'Apology', 'Deleted test post from tests.php');
$db->query("UPDATE posts SET status = 'deleted' WHERE id = $hidden");
$newest = create_post($db, 3, 'Gratitude', 'Newest test post from tests.php');
$feed = feed_posts($db);
$ids = array_column($feed, 'id');
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 5, 'name' => 'Lina', 'role' => 'user'];
ob_start();
include __DIR__ . '/../home.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-11 The feed shows at most 50 visible posts, newest first, without deleted posts',
    count($feed) <= 50 && ($ids[0] ?? 0) == $newest && in_array($first, $ids) && !in_array($hidden, $ids));
check('FT-11 Each post shows its author, its value and the time',
    str_contains($page, 'value-badge value-gratitude">Gratitude</span>') && str_contains($page, 'Sara · just now')
    && post_time(5, '') === '5 min ago' && post_time(150, '') === '2 h ago' && post_time(3000, '2026-11-28 10:00:00') === '28/11/2026');

// FT-17 positive content check
check('FT-17 A message with a blocked word is refused with "Please keep FeelTok positive"',
    (post_errors('Love', 'I hate Mondays')['text'] ?? '') === 'Please keep FeelTok positive'
    && (post_errors('Gratitude', 'You are STUPID')['text'] ?? '') === 'Please keep FeelTok positive'
    && (post_errors('Mindfulness', 'Please shut up and listen')['text'] ?? '') === 'Please keep FeelTok positive');
check('FT-17 A word that only contains a blocked word is allowed',
    post_errors('Gratitude', 'Thank you for teaching me a new skill, whatever the weather') === []);

// FT-12 reactions between two new test users, taken back at the end (rollback)
require_once __DIR__ . '/../includes/reactions.php';
$db->begin_transaction();
$poster = create_user($db, 'Test Poster', 'poster.' . time() . '@feeltok.test', 'Test1234');
$fan = create_user($db, 'Test Fan', 'fan.' . time() . '@feeltok.test', 'Test1234');
$post_id = create_post($db, $poster, 'Gratitude', 'Test post for reactions');
react($db, $fan, 'Test Fan', $post_id, 'Love');
$love_after_click = post_reactions($db, $fan)[$post_id]['Love']['total'] ?? 0;
react($db, $fan, 'Test Fan', $post_id, 'Gratitude');
$after_change = post_reactions($db, $fan)[$post_id] ?? [];
$fan_rows = count_rows($db, "SELECT COUNT(*) FROM reactions WHERE post_id = $post_id AND user_id = $fan");
react($db, $poster, 'Test Poster', $post_id, 'Love');
$poster_notes = count_rows($db, "SELECT COUNT(*) FROM notifications WHERE user_id = $poster AND message LIKE 'Test Fan reacted %'");
$own_notes = count_rows($db, "SELECT COUNT(*) FROM notifications WHERE user_id = $poster AND message LIKE 'Test Poster reacted %'");
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $fan, 'name' => 'Test Fan', 'role' => 'user'];
ob_start();
include __DIR__ . '/../home.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-12 A click adds 1 to the count, and a different emoji changes my reaction (one per post)',
    $love_after_click === 1 && !isset($after_change['Love']) && ($after_change['Gratitude']['total'] ?? 0) === 1 && $fan_rows === 1);
check('FT-12 Each post has the six emojis, my reaction is shown, and the author is notified (not for his own post)',
    substr_count($page, 'name="reaction"') >= 6 && str_contains($page, 'class="btn reaction reaction-mine"') && $poster_notes === 2 && $own_notes === 0);

// FT-34 search for a friend, as Sara (id 3) searches
require_once __DIR__ . '/../includes/friends.php';
$names = array_column(search_users($db, 'ar', 3), 'name');
$admins = array_column(search_users($db, 'Admin', 3), 'name');
check('FT-34 A search finds users by part of the name, without myself and without the admins',
    in_array('Omar', $names, true) && !in_array('Sara', $names, true) && !in_array('Admin', $admins, true) && !in_array('Super Admin', $admins, true));
// the pages are read as a new test user with no requests, taken back at the end (rollback)
$db->begin_transaction();
$searcher = create_user($db, 'Test Searcher', 'searcher.' . time() . '@feeltok.test', 'Test1234');
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $searcher, 'name' => 'Test Searcher', 'role' => 'user'];
$saved_get = $_GET;
$_GET = ['name' => 'a'];
ob_start();
include __DIR__ . '/../friends.php';
$page_one = ob_get_clean();
$_GET = ['name' => 'Om'];
ob_start();
include __DIR__ . '/../friends.php';
$page = ob_get_clean();
$_GET = $saved_get;
$_SESSION = $saved_session;
$db->rollback();
check('FT-34 A search needs two letters, and each user found has a Send request button',
    search_users($db, 'a', 3) === [] && str_contains($page_one, 'Type at least two letters.')
    && str_contains($page, '<span class="flex-grow-1">Omar</span>') && str_contains($page, '>Send request</button>'));

// FT-35 send a friend request between two new test users, taken back at the end (rollback)
$db->begin_transaction();
$sender = create_user($db, 'Test Sender', 'sender.' . time() . '@feeltok.test', 'Test1234');
$receiver = create_user($db, 'Test Receiver', 'receiver.' . time() . '@feeltok.test', 'Test1234');
$sent_to = send_request($db, $sender, 'Test Sender', $receiver);
$request = $db->query("SELECT status FROM friends WHERE sender_id = $sender AND receiver_id = $receiver")->fetch_row()[0] ?? '';
$notified = count_rows($db, "SELECT COUNT(*) FROM notifications WHERE user_id = $receiver AND message = 'Test Sender sent you a friend request.'");
check('FT-35 A friend request is saved as pending and the user gets a notification',
    $sent_to === 'Test Receiver' && $request === 'pending' && $notified === 1);
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $sender, 'name' => 'Test Sender', 'role' => 'user'];
$saved_get = $_GET;
$_GET = ['name' => 'Test Rec'];
ob_start();
include __DIR__ . '/../friends.php';
$page = ob_get_clean();
$_GET = $saved_get;
$_SESSION = $saved_session;
check('FT-35 A second request is refused and the search shows Request sent',
    send_request($db, $sender, 'Test Sender', $receiver) === '' && send_request($db, $receiver, 'Test Receiver', $sender) === ''
    && str_contains($page, '>Request sent</button>'));
$db->rollback();

// FT-36 accept and decline, between three new test users, taken back at the end (rollback)
$db->begin_transaction();
$ann = create_user($db, 'Test Ann', 'ann.' . time() . '@feeltok.test', 'Test1234');
$ben = create_user($db, 'Test Ben', 'ben.' . time() . '@feeltok.test', 'Test1234');
$cal = create_user($db, 'Test Cal', 'cal.' . time() . '@feeltok.test', 'Test1234');
send_request($db, $ann, 'Test Ann', $ben);
send_request($db, $cal, 'Test Cal', $ben);
$waiting = array_column(pending_requests($db, $ben), 'name');
$accepted = accept_request($db, $ben, 'Test Ben', $ann);
$declined = decline_request($db, $ben, $cal);
$ann_notified = count_rows($db, "SELECT COUNT(*) FROM notifications WHERE user_id = $ann AND message = 'Test Ben accepted your friend request.'");
$cal_rows = count_rows($db, "SELECT COUNT(*) FROM friends WHERE sender_id = $cal OR receiver_id = $cal");
$ben_friends = array_column(my_friends($db, $ben), 'name');
$ann_friends = array_column(my_friends($db, $ann), 'name');
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $ben, 'name' => 'Test Ben', 'role' => 'user'];
ob_start();
include __DIR__ . '/../friends.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-36 Accept adds both users to each other\'s friends and notifies the sender',
    $waiting === ['Test Ann', 'Test Cal'] && $accepted === 'Test Ann' && $ben_friends === ['Test Ann'] && $ann_friends === ['Test Ben'] && $ann_notified === 1);
check('FT-36 Decline removes the request and adds nobody; My friends shows the real friends',
    $declined && $cal_rows === 0 && str_contains($page, '<span>Test Ann</span>') && !str_contains($page, 'Maya') && !str_contains($page, '>Accept</button>'));

// FT-16 an admin deletes a post of a new test user with a reason, taken back at the end (rollback)
$db->begin_transaction();
$author = create_user($db, 'Test Author', 'author.' . time() . '@feeltok.test', 'Test1234');
$off_topic = create_post($db, $author, 'Love', 'Test holiday message from tests.php');
$kept = create_post($db, $author, 'Gratitude', 'Test post that stays');
$no_reason = delete_post($db, $off_topic, ' ');
$deleted = delete_post($db, $off_topic, 'Off topic: a holiday message');
$row = $db->query("SELECT status, delete_reason FROM posts WHERE id = $off_topic")->fetch_assoc();
$feed_ids = array_column(feed_posts($db), 'id');
$told = count_rows($db, "SELECT COUNT(*) FROM notifications WHERE user_id = $author AND message = 'An admin deleted your post: Off topic: a holiday message'");
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/activity.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-16 A post deleted with a reason disappears from the feed and its author gets the reason',
    !$no_reason && $deleted && ($row['status'] ?? '') === 'deleted' && ($row['delete_reason'] ?? '') === 'Off topic: a holiday message'
    && !in_array($off_topic, $feed_ids) && in_array($kept, $feed_ids) && $told === 1);
check('FT-16 The admin Activity page has a reason box and a Delete button for each visible post, and only admins can open it',
    str_contains($page, 'Test post that stays') && str_contains($page, 'name="reason"')
    && str_contains($page, '>Delete</button>') && str_contains($page, '/admin/activity.php">Activity</a>')
    && str_contains(file_get_contents(__DIR__ . '/../admin/activity.php'), "require_role('admin', 'super_admin');"));

// FT-14 notifications of a new test user, taken back at the end (rollback)
require_once __DIR__ . '/../includes/notifications.php';
$db->begin_transaction();
$reader = create_user($db, 'Test Reader', 'reader.' . time() . '@feeltok.test', 'Test1234');
$db->query("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES
    ($reader, 'Test old note', 1, NOW() - INTERVAL 2 HOUR),
    ($reader, 'Test middle note', 0, NOW() - INTERVAL 1 HOUR),
    ($reader, 'Test newest note', 0, NOW())");
$unread_before = unread_count($db, $reader);
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $reader, 'name' => 'Test Reader', 'role' => 'user'];
ob_start();
include __DIR__ . '/../notifications.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$unread_after = unread_count($db, $reader);
$db->rollback();
check('FT-14 The Notifications page shows my notifications newest first, the unread ones highlighted, and the menu shows how many are unread',
    $unread_before === 2 && substr_count($page, 'notification-unread') === 2
    && strpos($page, 'Test newest note') < strpos($page, 'Test middle note') && strpos($page, 'Test middle note') < strpos($page, 'Test old note')
    && str_contains($page, 'aria-label="2 unread">2</span>'));
check('FT-14 After the Notifications page is opened, all notifications are marked as read', $unread_after === 0);

// FT-13 mood after log in: a new test user is asked, gives a mood and tries a second one on the same day, taken back at the end (rollback)
require_once __DIR__ . '/../includes/moods.php';
$db->begin_transaction();
$moody = create_user($db, 'Test Moody', 'moody.' . time() . '@feeltok.test', 'Test1234');
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $moody, 'name' => 'Test Moody', 'role' => 'user'];
ob_start();
include __DIR__ . '/../mood.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$asked = !has_mood_today($db, $moody);
$first_mood = save_mood($db, $moody, 3);
$given = has_mood_today($db, $moody);
$second_mood = save_mood($db, $moody, 1);
$mood_rows = $db->query("SELECT mood FROM moods WHERE user_id = $moody AND mood_date = CURDATE()")->fetch_all();
$db->rollback();
check('FT-13 After log in a user without a mood today is asked "How is your mood today?" with four emojis',
    $asked && str_contains($page, 'How is your mood today?') && substr_count($page, 'name="mood"') === 4
    && str_contains(file_get_contents(__DIR__ . '/../login.php'), '!has_mood_today($db'));
check('FT-13 The mood is saved for today, and a second mood on the same day is not saved',
    $first_mood && $given && !$second_mood && count($mood_rows) === 1 && (int) $mood_rows[0][0] === 3);

// FT-13 Happiness Calendar: a new test user with moods today, 3 days ago and 20 days ago, taken back at the end (rollback)
$db->begin_transaction();
$calendar_user = create_user($db, 'Test Calendar', 'calendar.' . time() . '@feeltok.test', 'Test1234');
$db->query("INSERT INTO moods (user_id, mood, mood_date) VALUES ($calendar_user, 4, CURDATE()),
            ($calendar_user, 2, CURDATE() - INTERVAL 3 DAY), ($calendar_user, 1, CURDATE() - INTERVAL 20 DAY)");
$calendar_days = array_values(last_moods($db, $calendar_user));
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $calendar_user, 'name' => 'Test Calendar', 'role' => 'user'];
ob_start();
include __DIR__ . '/../calendar.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-13 The Happiness Calendar shows the last 14 days with the mood of each day, today last',
    count($calendar_days) === 14 && $calendar_days[13] === 4 && $calendar_days[10] === 2 && $calendar_days[0] === null
    && substr_count($page, 'class="calendar-day') === 14 && str_contains($page, 'Super happy') && str_contains($page, 'Today'));
check('FT-13 A mood older than 14 days is not shown, and the summary counts the days with a mood',
    !in_array(1, $calendar_days, true) && str_contains($page, 'You gave your mood on 2 of the last 14 days'));

// FT-15 admin activity view: 21 posts of a new test user, one of them deleted, taken back at the end (rollback)
$db->begin_transaction();
$writer = create_user($db, 'Test Writer', 'writer.' . time() . '@feeltok.test', 'Test1234');
$writer_posts = [];
for ($n = 1; $n <= 21; $n++) {
    $writer_posts[] = create_post($db, $writer, 'Love', "Test activity post $n");
}
delete_post($db, $writer_posts[19], 'Off topic: a test reason');
$recent = recent_posts($db);
$recent_ids = array_column($recent, 'id');
$saved_session = $_SESSION;
$_SESSION = ['user_id' => 2, 'name' => 'Admin', 'role' => 'admin'];
ob_start();
include __DIR__ . '/../admin/activity.php';
$page = ob_get_clean();
$_SESSION = $saved_session;
$db->rollback();
check('FT-15 The Activity page lists the 20 most recent posts, newest first, the deleted ones too',
    count($recent) === 20 && ($recent_ids[0] ?? 0) == $writer_posts[20] && in_array($writer_posts[19], $recent_ids)
    && !in_array($writer_posts[0], $recent_ids));
check('FT-15 Each post shows its author, value, time and status; a deleted post shows the reason and has no Delete button',
    str_contains($page, 'Test Writer') && str_contains($page, 'value-badge value-love">Love</span>') && str_contains($page, 'just now')
    && substr_count($page, '>Visible</span>') === 19 && substr_count($page, 'name="reason"') === 19
    && str_contains($page, '>Deleted</span>') && str_contains($page, 'Reason: Off topic: a test reason'));

// NFR-01 fast pages: the two indexes, and the home page built with 60 posts of a new test user, taken back at the end (rollback)
$feed_index = $db->query("SHOW INDEX FROM posts WHERE Key_name = 'feed_order'")->num_rows;
$unread_index = $db->query("SHOW INDEX FROM notifications WHERE Key_name = 'user_notifications'")->num_rows;
check('NFR-01 The posts and notifications tables have indexes for the feed, the Activity page and the unread number',
    $feed_index === 2 && $unread_index === 2);
$db->begin_transaction();
$busy = create_user($db, 'Test Busy', 'busy.' . time() . '@feeltok.test', 'Test1234');
for ($n = 1; $n <= 60; $n++) {
    create_post($db, $busy, 'Gratitude', "Test speed post $n");
}
$saved_session = $_SESSION;
$_SESSION = ['user_id' => $busy, 'name' => 'Test Busy', 'role' => 'user'];
$started = microtime(true);
ob_start();
include __DIR__ . '/../home.php';
$page = ob_get_clean();
$seconds = microtime(true) - $started;
$_SESSION = $saved_session;
$db->rollback();
check('NFR-01 The home page with 50 posts is built on the server in under 1 second',
    $seconds < 1 && substr_count($page, '<article') === 50);

$passed = count(array_filter($results, fn($r) => $r[1]));
$total = count($results);

if (PHP_SAPI === 'cli') {
    foreach ($results as [$name, $ok]) {
        echo ($ok ? 'PASS' : 'FAIL') . "  $name\n";
    }
    echo "$passed of $total checks passed\n";
    exit($passed === $total ? 0 : 1);
}

$title = 'Tests';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h4">FeelTok checks</h1>
<p class="<?= $passed === $total ? 'text-success' : 'text-danger' ?> fw-bold"><?= $passed ?> of <?= $total ?> checks passed</p>
<div class="table-responsive">
    <table class="table table-sm bg-white">
        <thead><tr><th>Result</th><th>Check</th></tr></thead>
        <tbody>
        <?php foreach ($results as [$name, $ok]): ?>
            <tr>
                <td class="fw-bold <?= $ok ? 'text-success' : 'text-danger' ?>"><?= $ok ? 'PASS' : 'FAIL' ?></td>
                <td><?= e($name) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
