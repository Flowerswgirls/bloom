
<?php
/**
 * Customer contact form.
 * Owner: Aruuke (M4).
 *
 * Saves customer messages to the existing messages table.
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Store form errors and previously entered values.
$errors = [];
$name = '';
$email = '';
$message = '';

// Logged-in customers don't have to type their name and email again:
// fill them in from their account (they can still change them).
if (is_logged_in()) {
    $accountStmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
    $accountStmt->execute([(int) $_SESSION['user_id']]);
    $account = $accountStmt->fetch();

    if ($account) {
        $name = (string) $account['name'];
        $email = (string) $account['email'];
    }
}

// Process the form after submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check CSRF token before processing submitted data.
    verify_csrf();

    // Get and clean submitted values.
    $name = post_str('name');
    $email = strtolower(post_str('email'));
    $message = post_str('message');

    // Validate customer name.
    if (!validate_length($name, 2, 80)) {
        $errors[] = 'Name must be between 2 and 80 characters.';
    }

    // Validate email address.
    if (!validate_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate message content.
    if (!validate_length($message, 10, 5000)) {
        $errors[] = 'Message must be between 10 and 5000 characters.';
    }

    // Save the message if all validation checks pass.
    if (empty($errors)) {
        $stmt = db()->prepare(
            'INSERT INTO messages (name, email, message)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$name, $email, $message]);

        // Show success notification and prevent duplicate submissions.
        set_flash('success', 'Your message has been sent successfully!');

        redirect('pages/contact.php');
    }
}

// Load the shared website header.
$page_title = 'Contact Us — Fialka';
$extra_css = 'account.css';
require __DIR__ . '/../includes/header.php';
?>

<section class="auth-page contact-page">

    <h1>Contact us</h1>

    <p>
        Have a question or need help?
        Send us a message and our team will get back to you.
    </p>

    <?php if (!empty($errors)): ?>
        <div class="form-errors" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form
        method="post"
        action="<?= e(url('pages/contact.php')) ?>"
        class="auth-form"
    >

        <!-- CSRF protection field -->
        <?= csrf_field() ?>

        <div class="form-row">
            <label for="name">Your name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="<?= e($name) ?>"
                maxlength="80"
                required
            >
        </div>

        <div class="form-row">
            <label for="email">Email address</label>

            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($email) ?>"
                maxlength="254"
                required
            >
        </div>

        <div class="form-row">
            <label for="message">Your message</label>

            <textarea
                id="message"
                name="message"
                rows="6"
                maxlength="5000"
                required
            ><?= e($message) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            Send message
        </button>

    </form>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
