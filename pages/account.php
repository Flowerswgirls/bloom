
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

// Store validation errors here.
$errors = [];

// Process the profile form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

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
$page_title = 'My Account';

// Load Bloom's shared header and navigation.
require_once __DIR__ . '/../includes/header.php';
?>

<h1>My Account</h1>
<p>Manage your personal information and account details.</p>

<section class="card">

    <h2>Personal Information</h2>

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
            Save Changes
        </button>

    </form>

</section>

<?php
// Load Bloom's shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>
