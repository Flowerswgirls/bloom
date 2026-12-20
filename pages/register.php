<?php
/**
 * Register a new customer. Owner: Asel (M1).
 * POST fields: name, email, password, password_confirm, csrf_token
 */
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name     = post_str('name');
    $email    = strtolower(post_str('email'));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm  = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (!validate_length($name, 2, 60)) {
        $errors[] = 'Name must be between 2 and 60 characters.';
    }
    if (!validate_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    // bcrypt only uses the first 72 bytes, so longer passwords are refused
    if (strlen($password) < 8 || strlen($password) > 72) {
        $errors[] = 'Password must be between 8 and 72 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists. Try logging in.';
        }
    }

    if (!$errors) {
        try {
            // role is NEVER read from the form: new accounts are always customers
            $stmt = db()->prepare(
                "INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'customer')"
            );
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            set_flash('success', 'Your account was created. You can log in now.');
            redirect('pages/login.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {      // two people registered the same email at once
                $errors[] = 'An account with this email already exists. Try logging in.';
            } else {
                throw $ex;
            }
        }
    }
}

$page_title = 'Create an account — Fialka';
$extra_css = 'auth.css';
require __DIR__ . '/../includes/header.php';
?>
<section class="auth-page">
    <h1>Create an account</h1>
    <p class="auth-intro">Save your own bouquets, order faster and track your orders.</p>

    <?php if ($errors): ?>
        <div class="form-errors" role="alert">
            <p>Please fix the following:</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('pages/register.php')) ?>" class="auth-form" novalidate>
        <?= csrf_field() ?>

        <div class="form-row">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="<?= e($name) ?>"
                   minlength="2" maxlength="60" autocomplete="name" required>
        </div>

        <div class="form-row">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                   maxlength="254" autocomplete="email" placeholder="you@example.com" required>
        </div>

        <div class="form-row">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   minlength="8" maxlength="72" autocomplete="new-password"
                   aria-describedby="password-hint" required>
            <small id="password-hint" class="form-hint">At least 8 characters, with a letter and a number.</small>
        </div>

        <div class="form-row">
            <label for="password_confirm">Repeat password</label>
            <input type="password" id="password_confirm" name="password_confirm"
                   minlength="8" maxlength="72" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary">Create account</button>
    </form>

    <p class="auth-switch">
        Already have an account? <a href="<?= e(url('pages/login.php')) ?>">Log in</a>
    </p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
