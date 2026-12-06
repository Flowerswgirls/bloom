<?php
require_once __DIR__ . '/../includes/auth.php';

$q        = get_str('q');
$category = validate_int($_GET['category'] ?? null, 1); // null = all
$sort     = get_str('sort');

// ORDER BY strict whitelist
$orders = [
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
    'newest'     => 'p.created_at DESC, p.id DESC',
];
$orderBy = $orders[$sort] ?? $orders['newest'];

$where  = [];
$params = [];

if ($q !== '') {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
}

if ($category !== null) {
    $where[]  = 'p.category_id = ?';
    $params[] = $category;
}

$sql = 'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category
        FROM products p
        JOIN categories c ON c.id = p.category_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY $orderBy";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$page_title = 'Catalog — Fialka';
require __DIR__ . '/../includes/header.php';
?>