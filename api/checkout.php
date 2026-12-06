<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Method not allowed.']);
}

$rawBody = file_get_contents('php://input');
if (strlen($rawBody) > 32768) {
    respond(413, ['error' => 'Checkout request is too large.']);
}
$csrf = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$sessionToken = (string) ($_SESSION['checkout_csrf'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $csrf)) {
    respond(403, ['error' => 'Checkout session expired. Refresh the page and try again.']);
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    respond(400, ['error' => 'Request body must be valid JSON.']);
}
$name = trim((string) ($input['customer_name'] ?? ''));
$email = trim((string) ($input['customer_email'] ?? ''));
$items = $input['items'] ?? null;

if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
    respond(422, ['error' => 'Name must contain between 2 and 120 characters.']);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
    respond(422, ['error' => 'Enter a valid email address.']);
}
if (!is_array($items) || count($items) < 1 || count($items) > 20) {
    respond(422, ['error' => 'Cart must contain between 1 and 20 product lines.']);
}

$quantities = [];
foreach ($items as $item) {
    if (!is_array($item)) {
        respond(422, ['error' => 'Invalid cart line.']);
    }
    $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
    if (!$productId || !$quantity || $quantity < 1 || $quantity > 10) {
        respond(422, ['error' => 'Each cart line needs a valid product ID and quantity from 1 to 10.']);
    }
    $quantities[$productId] = ($quantities[$productId] ?? 0) + $quantity;
    if ($quantities[$productId] > 10) {
        respond(422, ['error' => 'Maximum quantity per product is 10.']);
    }
}

$db = null;
try {
    $db = database_connection();
    $db->begin_transaction();

    $findProduct = $db->prepare(
        'SELECT id, name, price_cents, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE'
    );
    $insertOrder = $db->prepare(
        'INSERT INTO orders (customer_name, customer_email, total_cents, status) VALUES (?, ?, ?, ?)'
    );
    $insertItem = $db->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, unit_price_cents, quantity, line_total_cents)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $updateStock = $db->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');

    $resolved = [];
    $totalCents = 0;
    foreach ($quantities as $productId => $quantity) {
        $findProduct->bind_param('i', $productId);
        $findProduct->execute();
        $product = $findProduct->get_result()->fetch_assoc();
        if (!$product) {
            $db->rollback();
            respond(422, ['error' => 'One or more products are no longer available.']);
        }
        if ((int) $product['stock'] < $quantity) {
            $db->rollback();
            respond(409, ['error' => 'Insufficient stock for ' . $product['name'] . '.']);
        }
        $lineTotal = (int) $product['price_cents'] * $quantity;
        $totalCents += $lineTotal;
        $resolved[] = [
            'id' => (int) $product['id'],
            'name' => $product['name'],
            'price_cents' => (int) $product['price_cents'],
            'quantity' => $quantity,
            'line_total_cents' => $lineTotal,
        ];
    }

    $status = 'pending';
    $insertOrder->bind_param('ssis', $name, $email, $totalCents, $status);
    $insertOrder->execute();
    $orderId = (int) $db->insert_id;

    foreach ($resolved as $line) {
        $insertItem->bind_param(
            'iisiii',
            $orderId,
            $line['id'],
            $line['name'],
            $line['price_cents'],
            $line['quantity'],
            $line['line_total_cents']
        );
        $insertItem->execute();

        $updateStock->bind_param('iii', $line['quantity'], $line['id'], $line['quantity']);
        $updateStock->execute();
        if ($updateStock->affected_rows !== 1) {
            throw new RuntimeException('Inventory changed during checkout.');
        }
    }

    $db->commit();
    $_SESSION['checkout_csrf'] = bin2hex(random_bytes(32));
    respond(201, [
        'order_id' => $orderId,
        'status' => 'pending',
        'total' => number_format($totalCents / 100, 2, '.', ''),
        'currency' => 'USD',
        'message' => 'Order request received. No payment has been taken.',
    ]);
} catch (Throwable $exception) {
    if ($db instanceof mysqli) {
        try { $db->rollback(); } catch (Throwable $ignored) {}
    }
    respond(500, ['error' => 'Unable to create the order request. Please try again later.']);
}
