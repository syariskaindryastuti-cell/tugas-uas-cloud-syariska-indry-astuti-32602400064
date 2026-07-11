<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$action = $_POST['action'] ?? '';
$productId = (int) ($_POST['product_id'] ?? 0);
$redirect = $_POST['redirect'] ?? '/toko/keranjang.php';

if ($productId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if ($product) {
        switch ($action) {
            case 'add':
                $qty = max(1, (int) ($_POST['qty'] ?? 1));
                $qty = min($qty, max(1, (int) $product['stock']));
                addToCart($productId, $qty);
                flash('shop_success', "\"{$product['name']}\" ditambahkan ke keranjang.");
                break;

            case 'update':
                $qty = max(0, (int) ($_POST['qty'] ?? 0));
                $qty = min($qty, (int) $product['stock']);
                setCartQty($productId, $qty);
                break;

            case 'remove':
                removeFromCart($productId);
                flash('shop_success', "\"{$product['name']}\" dihapus dari keranjang.");
                break;
        }
    }
}

header('Location: ' . $redirect);
exit;
