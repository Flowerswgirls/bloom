<?php
/**
 * Bloom — Saved Bouquets
 * Owner: Aruuke (M4).
 *
 * Lists the custom bouquets the logged-in customer saved in the builder.
 * POST actions (CSRF protected, own bouquets only):
 *   delete  — removes the bouquet (past orders keep their own name and price)
 *   reorder — adds the bouquet to the session cart (Aitunuk's cart format)
 */

// Load shared authentication, database and helper functions.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/orders.php';

// Only logged-in users can access this page.
require_login();

// Saved bouquets are for shoppers; send admins to their dashboard.
if (is_admin()) {
    set_flash('info', 'Saved bouquets are for customers. This is the admin dashboard.');
    redirect('admin/index.php');
}

$pdo = db();

// The user id always comes from the session, never from the form.
$userId = (int) current_user()['id'];

// Make sure the cart has the agreed structure before we add to it.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = ['products' => [], 'custom' => []];
}
$_SESSION['cart']['products'] = $_SESSION['cart']['products'] ?? [];
$_SESSION['cart']['custom']   = $_SESSION['cart']['custom'] ?? [];

// --------------------------------------------------
// Handle delete and reorder (POST only)
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check that the submitted form has a valid CSRF token.
    verify_csrf();

    $action    = post_str('action');
    $bouquetId = validate_int($_POST['id'] ?? null, 1);

    // Ownership check: the bouquet must belong to the logged-in user.
    $bouquet = null;
    if ($bouquetId !== null) {
        $stmt = $pdo->prepare(
            'SELECT id, name FROM custom_bouquets WHERE id = ? AND user_id = ? LIMIT 1'
        );
        $stmt->execute([$bouquetId, $userId]);
        $bouquet = $stmt->fetch();
    }

    if (!$bouquet) {
        set_flash('error', 'That bouquet could not be found.');
    } elseif ($action === 'delete') {

        // user_id is checked again in the DELETE itself.
        $stmt = $pdo->prepare(
            'DELETE FROM custom_bouquets WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$bouquetId, $userId]);

        // A deleted bouquet can no longer stay in the cart.
        unset($_SESSION['cart']['custom'][$bouquetId]);

        set_flash('success', 'Bouquet "' . $bouquet['name'] . '" was deleted.');

    } elseif ($action === 'reorder') {

        // Add one more of this bouquet, up to the cart limit of 50.
        $current = (int) ($_SESSION['cart']['custom'][$bouquetId] ?? 0);
        $_SESSION['cart']['custom'][$bouquetId] = min($current + 1, 50);

        set_flash('success', 'Bouquet "' . $bouquet['name'] . '" was added to your cart.');
        redirect('pages/cart.php');

    } else {
        set_flash('error', 'Unknown action.');
    }

    // Post/Redirect/Get: a page refresh never repeats the action.
    redirect('pages/saved_bouquets.php');
}

// --------------------------------------------------
// Load the user's saved bouquets with their stems
// --------------------------------------------------

$stmt = $pdo->prepare(
    'SELECT id, name, created_at
     FROM custom_bouquets
     WHERE user_id = ?
     ORDER BY created_at DESC, id DESC'
);
$stmt->execute([$userId]);
$bouquets = $stmt->fetchAll();

// Stems for all of the user's bouquets in one query, grouped by bouquet.
$itemsByBouquet = [];
$stmt = $pdo->prepare(
    'SELECT i.custom_bouquet_id, f.name, f.color, f.price, i.quantity
     FROM custom_bouquet_items i
     JOIN custom_bouquets cb ON cb.id = i.custom_bouquet_id
     JOIN flowers f ON f.id = i.flower_id
     WHERE cb.user_id = ?
     ORDER BY f.type, f.name'
);
$stmt->execute([$userId]);
foreach ($stmt->fetchAll() as $item) {
    $itemsByBouquet[(int) $item['custom_bouquet_id']][] = $item;
}

// Set the title for Bloom's shared header.
$page_title = 'Saved Bouquets — Fialka';
$extra_css = 'account.css';

// Load the shared navigation and page layout.
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_account_nav.php';
?>

<h1>Saved Bouquets</h1>

<p>Bouquets you built and saved. Order one again or delete the ones you no longer need.</p>

<?php if (empty($bouquets)): ?>

    <!-- Display a message when the customer has no saved bouquets. -->
    <div class="card">
        <p>You haven't saved any bouquets yet.</p>

        <a href="<?= e(url('pages/builder.php')) ?>" class="btn btn-primary">
            Build a Bouquet
        </a>
    </div>

<?php else: ?>

    <?php foreach ($bouquets as $bouquet): ?>
        <?php
        $items = $itemsByBouquet[(int) $bouquet['id']] ?? [];
        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) $item['price'] * (int) $item['quantity'];
        }
        ?>

        <article class="card">

            <h2><?= e($bouquet['name']) ?></h2>

            <p>
                Saved on
                <strong><?= e(date('d M Y', strtotime($bouquet['created_at']))) ?></strong>
            </p>

            <?php if (empty($items)): ?>

                <p>This bouquet has no stems.</p>

            <?php else: ?>

                <ul>
                    <?php foreach ($items as $item): ?>
                        <li>
                            <?= (int) $item['quantity'] ?> ×
                            <?= e($item['name']) ?>
                            (<?= e($item['color']) ?>)
                            — <?= e(format_price((float) $item['price'] * (int) $item['quantity'])) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- Current price, calculated from today's stem prices. -->
                <p>
                    Current price:
                    <strong><?= e(format_price($total)) ?></strong>
                </p>

            <?php endif; ?>

            <div class="actions">

                <?php if (!empty($items)): ?>
                    <form method="post" action="<?= e(url('pages/saved_bouquets.php')) ?>" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reorder">
                        <input type="hidden" name="id" value="<?= (int) $bouquet['id'] ?>">
                        <button type="submit" class="btn btn-primary">Order again</button>
                    </form>
                <?php endif; ?>

                <form method="post" action="<?= e(url('pages/saved_bouquets.php')) ?>" style="display:inline"
                      onsubmit="return confirm('Delete this bouquet? This cannot be undone.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $bouquet['id'] ?>">
                    <button type="submit" class="btn">Delete</button>
                </form>

            </div>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

<?php
// Load Bloom's shared footer.
require __DIR__ . '/_account_nav_end.php';
require_once __DIR__ . '/../includes/footer.php';
?>
