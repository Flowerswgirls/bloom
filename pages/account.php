<?php
/**
 * Bloom — My Account
 * Allows a logged-in user to view and update their profile.
 */

// Load shared authentication, database and helper functions.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in users can access this page.
require_login();

$pdo = db();

// Get the ID of the currently logged-in user.
$loggedInUser = current_user();
$userId = $loggedInUser['id'];

// Load the user's actual information from the database.
$stmt = $pdo->prepare(
    'SELECT id, name, email FROM users WHERE id = ? LIMIT 1'
);
$stmt->execute([$userId]);

$user = $stmt->fetch();

// Handle the unusual case where the account no longer exists.
if (!$user) {
    logout_user();
    set_flash('error', 'Your account could not be found. Please log in again.');
    redirect('pages/login.php');
}

// Store validation errors here (one list per form).
$errors = [];
$passwordErrors = [];

// The page has two forms; a hidden "form" field says which one was sent.
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$submittedForm = $isPost ? post_str('form') : '';

// Process the password form.
if ($isPost && $submittedForm === 'password') {

    // Check that the submitted form has a valid CSRF token.
    verify_csrf();

    // Passwords are read as raw strings (never trimmed).
    $currentPassword = isset($_POST['current_password']) && is_string($_POST['current_password'])
        ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) && is_string($_POST['new_password'])
        ? $_POST['new_password'] : '';
    $confirmPassword = isset($_POST['new_password_confirm']) && is_string($_POST['new_password_confirm'])
        ? $_POST['new_password_confirm'] : '';

    // Load the current hash for this user only (id from the session).
    $hashStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $hashStmt->execute([$userId]);
    $currentHash = (string) $hashStmt->fetchColumn();

    // The current password must be correct before anything changes.
    if (!password_verify($currentPassword, $currentHash)) {
        $passwordErrors[] = 'Your current password is incorrect.';
    }

    // Same rules as registration: 8 to 72 characters, letters and digits.
    if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
        $passwordErrors[] = 'The new password must be between 8 and 72 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
        $passwordErrors[] = 'The new password must contain at least one letter and one digit.';
    }

    if ($newPassword !== $confirmPassword) {
        $passwordErrors[] = 'The two new passwords do not match.';
    }

    if (empty($passwordErrors) && password_verify($newPassword, $currentHash)) {
        $passwordErrors[] = 'The new password must be different from the current one.';
    }

    // Save the new hash only if all checks passed.
    if (empty($passwordErrors)) {

        try {

            $update = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);

            // Give the session a new id after a credential change.
            session_regenerate_id(true);

            set_flash('success', 'Your password has been changed.');
            redirect('pages/account.php');

        } catch (PDOException $exception) {

            // Do not expose database errors to the user.
            $passwordErrors[] = 'Something went wrong while changing your password. Please try again.';
        }
    }
}

// Process the profile form.
if ($isPost && $submittedForm !== 'password') {

    // Check that the submitted form has a valid CSRF token.
    verify_csrf();

    // Get the submitted values using shared input helpers.
    $name = post_str('name');
    $email = post_str('email');

    // Keep the submitted values visible if validation fails.
    $user['name'] = $name;
    $user['email'] = $email;

    // Validate the user's name.
    if (!validate_required($name)) {
        $errors[] = 'Name is required.';
    } elseif (!validate_length($name, 2, 100)) {
        $errors[] = 'Name must contain between 2 and 100 characters.';
    }

    // Validate the email address.
    if (!validate_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check whether another user already uses this email.
    if (empty($errors)) {

        $emailCheck = $pdo->prepare(
            'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1'
        );

        $emailCheck->execute([$email, $userId]);

        if ($emailCheck->fetch()) {
            $errors[] = 'This email address is already registered to another account.';
        }
    }

    // Save the changes only if all validation checks passed.
    if (empty($errors)) {

        try {

            $update = $pdo->prepare(
                'UPDATE users SET name = ?, email = ? WHERE id = ?'
            );

            $update->execute([$name, $email, $userId]);

            // Keep the session name synchronized with the database.
            $_SESSION['name'] = $name;

            // Show a success message after redirecting.
            set_flash('success', 'Your profile has been updated successfully.');

            // Redirect to prevent accidental form resubmission.
            redirect('pages/account.php');

        } catch (PDOException $exception) {

            // Do not expose database errors to the user.
            $errors[] = 'Something went wrong while saving your profile. Please try again.';
        }
    }
}

// Set the page title for the shared header.
$page_title = 'My Account — Fialka';
$extra_css = 'account.css';

// Load Bloom's shared header and navigation.
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_account_nav.php';
?>

<h1>Profile</h1>
<p>Your name, email and password.</p>

<!-- Two cards side by side on a computer, one under the other on a phone. -->
<div class="profile-grid">

<section class="card">

    <h2>Personal information</h2>

    <?php if (!empty($errors)): ?>
        <div class="flash flash-error" role="alert">
            <strong>Please correct the following:</strong>

            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('pages/account.php')) ?>"
          class="auth-form">

        <?= csrf_field() ?>
        <input type="hidden" name="form" value="profile">

        <div class="form-row">
            <label for="name">Full name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= e($user['name']) ?>"
                maxlength="100"
                required
            >
        </div>

        <div class="form-row">
            <label for="email">Email address</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($user['email']) ?>"
                maxlength="254"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Save changes
        </button>

    </form>

</section>

<section class="card">

    <h2>Change password</h2>

    <?php if (!empty($passwordErrors)): ?>
        <div class="flash flash-error" role="alert">
            <strong>Please correct the following:</strong>

            <ul>
                <?php foreach ($passwordErrors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= e(url('pages/account.php')) ?>"
          class="auth-form">

        <?= csrf_field() ?>
        <input type="hidden" name="form" value="password">

        <div class="form-row">
            <label for="current_password">Current password</label>

            <input
                type="password"
                id="current_password"
                name="current_password"
                autocomplete="current-password"
                required
            >
        </div>

        <div class="form-row">
            <label for="new_password">New password</label>

            <input
                type="password"
                id="new_password"
                name="new_password"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >
            <small>At least 8 characters, with a letter and a digit.</small>
        </div>

        <div class="form-row">
            <label for="new_password_confirm">Repeat new password</label>

            <input
                type="password"
                id="new_password_confirm"
                name="new_password_confirm"
                minlength="8"
                maxlength="72"
                autocomplete="new-password"
                required
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Change password
        </button>

    </form>

</section>

</div>

<?php
// Load Bloom's shared footer.
require __DIR__ . '/_account_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>
