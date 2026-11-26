<?php

// Temporary user data.
// Later, we will retrieve this from the database.
$user = [
    'name' => 'Aruuke Asanbaeva',
    'email' => 'aruuke@example.com'
];

// Temporary saved bouquets.
// Later, these will come from the database.
$savedBouquets = [
    [
        'id' => 1,
        'name' => 'Spring Romance',
        'price' => 4500,
        'flowers' => 'Pink peonies, roses and eucalyptus'
    ],
    [
        'id' => 2,
        'name' => 'Summer Garden',
        'price' => 3200,
        'flowers' => 'Sunflowers, daisies and greenery'
    ],
    [
        'id' => 3,
        'name' => 'Elegant White',
        'price' => 5500,
        'flowers' => 'White roses and lilies'
    ]
];

// Store validation errors here.
$errors = [];

// Handle saved bouquet deletion.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['delete_bouquet_id'])) {

    $bouquetId = (int) $_POST['delete_bouquet_id'];

    foreach ($savedBouquets as $index => $bouquet) {

        if ($bouquet['id'] === $bouquetId) {
            unset($savedBouquets[$index]);
            break;
        }
    }

    $savedBouquets = array_values($savedBouquets);
}

// Process profile updates only when the profile form is submitted.
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['name'], $_POST['email'])
) {

    // Get submitted values.
    $user['name'] = trim($_POST['name'] ?? '');
    $user['email'] = trim($_POST['email'] ?? '');

    // Validate name.
    if ($user['name'] === '') {
        $errors[] = 'Name is required.';
    }

    // Validate email.
    if (
        $user['email'] === '' ||
        !filter_var($user['email'], FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check whether validation passed.
    if (empty($errors)) {
        $success = 'Your profile information is valid. Database saving will be added later.';
    }
}

// Escape values before displaying them in HTML.
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account | Bloom</title>
</head>

<body>

    <main>

        <h1>My Account</h1>
        <p>Manage your personal information.</p>

        <section>
            <h2>My Saved Bouquets</h2>

            <?php if (empty($savedBouquets)): ?>

                <p>You haven't saved any bouquets yet.</p>

            <?php else: ?>

                <?php foreach ($savedBouquets as $bouquet): ?>

                    <div>
                        <h3><?= e($bouquet['name']) ?></h3>

                        <p><?= e($bouquet['flowers']) ?></p>

                        <p>
                        <?= number_format($bouquet['price']) ?> сом
                        </p>

                        <form method="POST" action="account.php">

                            <input
                            type="hidden"
                            name="delete_bouquet_id"
                            value="<?= e($bouquet['id']) ?>"
                            >
                            <button type="submit">Remove bouquet</button>

                        </form>
                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

        <?php if (!empty($errors)): ?>
            <div class="error-message">
                <strong>Please correct the following:</strong>

                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (isset($success)): ?>
            <p><?= e($success) ?></p>
        <?php endif; ?>

        <form method="POST" action="account.php">

            <div>
                <label for="name">Full name</label>

                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?= e($user['name']) ?>"
                    required
                >
            </div>

            <div>
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($user['email']) ?>"
                    required
                >
            </div>

            <button type="submit">Save changes</button>

        </form>

    </main>

</body>
