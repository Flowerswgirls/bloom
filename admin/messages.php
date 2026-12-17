
<?php
/**
 * Admin message management.
 * Owner: Aruuke (M4).
 *
 * Allows administrators to view, mark as read,
 * and delete customer contact messages.
 */

require_once __DIR__ . '/../includes/auth.php';

// Only administrators can access this page.
require_admin();

// Get the shared database connection.
$pdo = db();

// Handle admin actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token before processing any action.
    verify_csrf();

    // Mark a message as read.
    if (isset($_POST['mark_read_id'])) {

        $messageId = validate_int($_POST['mark_read_id'], 1);

        if ($messageId === null) {
            set_flash('error', 'Invalid message ID.');
            redirect('admin/messages.php');
        }

        $stmt = $pdo->prepare(
            'UPDATE messages SET is_read = 1 WHERE id = ?'
        );

        $stmt->execute([$messageId]);

        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Message marked as read.');
        } else {
            set_flash('info', 'Message was already read or does not exist.');
        }

        redirect('admin/messages.php');
    }

    // Delete a message.
    if (isset($_POST['delete_message_id'])) {

        $messageId = validate_int($_POST['delete_message_id'], 1);

        if ($messageId === null) {
            set_flash('error', 'Invalid message ID.');
            redirect('admin/messages.php');
        }

        $stmt = $pdo->prepare(
            'DELETE FROM messages WHERE id = ?'
        );

        $stmt->execute([$messageId]);

        if ($stmt->rowCount() > 0) {
            set_flash('success', 'Message deleted successfully.');
        } else {
            set_flash('error', 'Message not found.');
        }

        redirect('admin/messages.php');
    }
}

// Get all customer messages, newest first.
$messageQuery = $pdo->query(
    'SELECT id, name, email, message, is_read, created_at
     FROM messages
     ORDER BY created_at DESC, id DESC'
);

$messages = $messageQuery->fetchAll();

// Calculate message statistics.
$statsQuery = $pdo->query(
    'SELECT
        COUNT(*) AS total_messages,
        COALESCE(SUM(is_read = 0), 0) AS unread_messages,
        COALESCE(SUM(is_read = 1), 0) AS read_messages
     FROM messages'
);

$stats = $statsQuery->fetch();

// Load the shared page layout.
$page_title = 'Customer Messages — Fialka Admin';
$extra_css = 'admin.css';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<section>
    <h1>Customer Messages</h1>
    <p>View and manage messages submitted through the contact form.</p>
</section>

<!-- Message summary statistics (same cards as the dashboard) -->
<div class="admin-stats">

    <div class="admin-stat">
        <span class="admin-stat-value"><?= (int) $stats['total_messages'] ?></span>
        <span class="admin-stat-label">Total messages</span>
    </div>

    <div class="admin-stat <?= (int) $stats['unread_messages'] > 0 ? 'is-attention' : '' ?>">
        <span class="admin-stat-value"><?= (int) $stats['unread_messages'] ?></span>
        <span class="admin-stat-label">Unread</span>
    </div>

    <div class="admin-stat">
        <span class="admin-stat-value"><?= (int) $stats['read_messages'] ?></span>
        <span class="admin-stat-label">Read</span>
    </div>

</div>

<!-- Customer message list -->
<section>
    <h2>Inbox</h2>

    <?php if (empty($messages)): ?>

        <div class="card">
            <p>No customer messages yet.</p>
        </div>

    <?php else: ?>

        <?php foreach ($messages as $customerMessage): ?>

            <?php
            $messageId = (int) $customerMessage['id'];
            $isRead = (int) $customerMessage['is_read'] === 1;
            ?>

            <article class="card">

                <h3><?= e($customerMessage['name']) ?></h3>

                <p>
                    <strong>Email:</strong>
                    <a href="mailto:<?= e($customerMessage['email']) ?>">
                        <?= e($customerMessage['email']) ?>
                    </a>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($customerMessage['created_at']) ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <?= $isRead ? 'Read' : 'Unread' ?>
                </p>

                <div>
                    <strong>Message:</strong>
                    <p><?= nl2br(e($customerMessage['message'])) ?></p>
                </div>

                <div>

                    <?php if (!$isRead): ?>

                        <!-- Mark this message as read. -->
                        <form
                            method="POST"
                            action="<?= e(url('admin/messages.php')) ?>"
                        >
                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="mark_read_id"
                                value="<?= $messageId ?>"
                            >

                            <button type="submit" class="btn btn-primary">
                                Mark as Read
                            </button>
                        </form>

                    <?php endif; ?>

                    <!-- Delete this message. -->
                    <form
                        method="POST"
                        action="<?= e(url('admin/messages.php')) ?>"
                        onsubmit="return confirm('Are you sure you want to delete this message?');"
                    >
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="delete_message_id"
                            value="<?= $messageId ?>"
                        >

                        <button type="submit" class="btn">
                            Delete Message
                        </button>
                    </form>

                </div>

            </article>

        <?php endforeach; ?>

    <?php endif; ?>
</section>

<?php
// Load the shared footer.
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>
