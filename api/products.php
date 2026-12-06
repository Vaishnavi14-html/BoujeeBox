<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $db = database_connection();
    $result = $db->query(
        'SELECT id, name, description, price_cents, category, image_url, stock
         FROM products WHERE is_active = 1 ORDER BY id'
    );
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $row['id'] = (int) $row['id'];
        $row['price_cents'] = (int) $row['price_cents'];
        $row['price'] = number_format($row['price_cents'] / 100, 2, '.', '');
        $row['stock'] = (int) $row['stock'];
        $products[] = $row;
    }
    echo json_encode(['items' => $products], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode(['error' => 'Product catalogue is temporarily unavailable.']);
}
