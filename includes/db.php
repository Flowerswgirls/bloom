<?php
/**
 * Database connection (PDO). Owner: Asel (M1).
 *
 * Use db() anywhere. After auth.php is included at page level, $pdo is also
 * available. ALWAYS use prepared statements for any value from the user:
 *
 *     $stmt = db()->prepare('SELECT * FROM products WHERE id = ?');
 *     $stmt->execute([$id]);
 *     $product = $stmt->fetch();      // associative array, or false
 */

require_once __DIR__ . '/functions.php';

/** One shared PDO connection per request. Errors throw PDOException. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $c = app_config();
    if ($c === []) {
        throw new RuntimeException(
            'includes/config.php is missing. Copy includes/config.example.php to includes/config.php and edit it.'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $c['db_host'] ?? 'localhost',
        $c['db_name'] ?? 'bloom',
        $c['db_charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, (string) ($c['db_user'] ?? 'root'), (string) ($c['db_pass'] ?? ''), [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

$pdo = db();
