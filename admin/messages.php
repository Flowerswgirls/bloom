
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

    // Go back to the same list (all / unread / read) after the action.
    $returnShow = in_array(post_str('show'), ['unread', 'read'], true) ? post_str('show') : '';
    $returnPath = 'admin/messages.php' . ($returnShow !== '' ? '?show=' . $returnShow : '');

    // Mark a message as read.
    if (isset($_POST['mark_read_id'])) {

        $messageId = validate_int($_POST['mark_read_id'], 1);

        if ($messageId === null) {
            set_flash('error', 'Invalid message ID.');
            redirect($returnPath);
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

        redirect($returnPath);
    }

    // Delete a message.
    if (isset($_POST['delete_message_id'])) {

        $messageId = validate_int($_POST['delete_message_id'], 1);

        if ($messageId === null) {
            set_flash('error', 'Invalid message ID.');
            redirect($returnPath);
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

        redirect($returnPath);
    }
}

// Which messages to show: all (default), only unread or only read (?show=...).
$show = get_str('show');
if (!in_array($show, ['unread', 'read'], true)) {
    $show = '';
}

// Get the customer messages: unread first, then newest first.
// The WHERE part is one of two fixed strings, never text from the URL.
$messageQuery = $pdo->query(
    'SELECT id, name, email, message, is_read, created_at
     FROM messages'
    . ($show === 'unread' ? ' WHERE is_read = 0' : ($show === 'read' ? ' WHERE is_read = 1' : '')) . '
     ORDER BY is_read ASC, created_at DESC, id DESC'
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

<div class="admin-page-head">
    <div>
        <h1>Messages</h1>
        <p>Questions sent through the Contact form. Unread ones are shown first in pink.</p>
    </div>
</div>

<!-- Message summary statistics (same cards as the dashboard) -->
<div class="admin-stats admin-stats-filter">

    <a class="admin-stat <?= $show === '' ? 'is-selected' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['total_messages'] ?></span>
        <span class="admin-stat-label">All messages</span>
    </a>

    <a class="admin-stat <?= (int) $stats['unread_messages'] > 0 ? 'is-attention' : '' ?> <?= $show === 'unread' ? 'is-selected' : '' ?>"
       href="<?= e(url('admin/messages.php?show=unread')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['unread_messages'] ?></span>
        <span class="admin-stat-label">Unread</span>
    </a>

    <a class="admin-stat <?= $show === 'read' ? 'is-selected' : '' ?>" href="<?= e(url('admin/messages.php?show=read')) ?>">
        <span class="admin-stat-value"><?= (int) $stats['read_messages'] ?></span>
        <span class="admin-stat-label">Read</span>
    </a>

</div>

<!-- Customer message list -->
<?php if (empty($messages)): ?>

    <p class="empty-note">
        <?php if ($show === 'unread'): ?>
            No unread messages. You're all caught up! <a href="<?= e(url('admin/messages.php')) ?>">Show all</a>
        <?php elseif ($show === 'read'): ?>
            No read messages yet. <a href="<?= e(url('admin/messages.php')) ?>">Show all</a>
        <?php else: ?>
            No customer messages yet.
        <?php endif; ?>
    </p>

<?php else: ?>

    <div class="admin-messages">
    <?php foreach ($messages as $customerMessage): ?>

        <?php
        $messageId = (int) $customerMessage['id'];
        $isRead = (int) $customerMessage['is_read'] === 1;
        ?>

        <article class="admin-message <?= $isRead ? '' : 'is-unread' ?>">

            <header class="admin-message-head">
                <div>
                    <h3><?= e($customerMessage['name']) ?></h3>
                    <a href="mailto:<?= e($customerMessage['email']) ?>"><?= e($customerMessage['email']) ?></a>
                </div>

                <div class="admin-message-meta">
                    <span class="admin-status <?= $isRead ? '' : 'is-pending' ?>"><?= $isRead ? 'Read' : 'New' ?></span>
                    <time datetime="<?= e($customerMessage['created_at']) ?>">
                        <?= e(date('d M Y, H:i', strtotime($customerMessage['created_at']))) ?>
                    </time>
                </div>
            </header>

            <p class="admin-message-text"><?= nl2br(e($customerMessage['message'])) ?></p>

            <div class="admin-row-actions">

                <a class="btn btn-primary btn-small"
                   href="mailto:<?= e($customerMessage['email']) ?>?subject=<?= rawurlencode('Re: your message to Fialka') ?>">Reply by email</a>

                <?php if (!$isRead): ?>
                    <!-- Mark this message as read. -->
                    <form method="POST" action="<?= e(url('admin/messages.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="mark_read_id" value="<?= $messageId ?>">
                        <input type="hidden" name="show" value="<?= e($show) ?>">
                        <button type="submit" class="btn btn-secondary btn-small">Mark as read</button>
                    </form>
                <?php endif; ?>

                <!-- Delete this message. -->
                <form method="POST" action="<?= e(url('admin/messages.php')) ?>"
                      onsubmit="return confirm('Delete this message? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="delete_message_id" value="<?= $messageId ?>">
                    <input type="hidden" name="show" value="<?= e($show) ?>">
                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                </form>

            </div>

        </article>

    <?php endforeach; ?>
    </div>

<?php endif; ?>

<?php
// Load the shared footer.
require __DIR__ . '/_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>
