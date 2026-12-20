<?php
/**
 * Log in. Owner: Asel (M1).
 * POST fields: email, password, next, csrf_token
 * ?next=pages/orders.php?id=3 sends the user back after login (checked by safe_next()).
 */
require_once __DIR__ . '/../includes/auth.php';

// A valid bcrypt hash used when the email is unknown, so the response time does not reveal which emails exist.
const DUMMY_PASSWORD_HASH = '$2y$10$x21tZc32b8btTnq3l89MDuxzUxknlWxGQITWTWJvE7vuMrbt9Dqt.';

$next = safe_next($_POST['next'] ?? ($_GET['next'] ?? ''));

if (is_logged_in()) {
    redirect($next !== '' ? $next : 'index.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email    = strtolower(post_str('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    $user = false;
    if (validate_email($email)) {
        $stmt = db()->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
    }

    $hash = $user ? $user['password_hash'] : DUMMY_PASSWORD_HASH;
    $ok   = password_verify($password, $hash) && $user;

    if ($ok) {
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $upd = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        login_user($user);
        set_flash('success', 'Welcome back, ' . $user['name'] . '!');
        redirect($next !== '' ? $next : 'index.php');
    }

    // One message for both cases: do not reveal whether the email exists
    $errors[] = 'Incorrect email or password.';
}

$page_title = 'Log in — Fialka';
$extra_css = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-page">
    <h1>Log in</h1>
    <p class="auth-intro">Welcome back! Log in to order bouquets and see your orders.</p>

    <?php if ($errors): ?>
        <div class="form-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('pages/login.php')) ?>" class="auth-form" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">

        <div class="form-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                   maxlength="254" autocomplete="email" placeholder="you@example.com" required>
        </div>

        <div class="form-row">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   maxlength="72" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-primary">Log in</button>
    </form>

    <p class="auth-switch">
        New to Fialka? <a href="<?= e(url('pages/register.php')) ?>">Create an account</a>
    </p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
