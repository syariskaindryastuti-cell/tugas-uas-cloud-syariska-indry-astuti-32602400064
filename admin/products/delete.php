<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

$pdo = getDb();
$id = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if ($product) {
    deleteProductImage($product['image_key']);
    $del = $pdo->prepare('DELETE FROM products WHERE id = :id');
    $del->execute([':id' => $id]);
    flash('success', "Produk \"{$product['name']}\" berhasil dihapus.");
} else {
    flash('error', 'Produk tidak ditemukan.');
}

header('Location: /admin/products/index.php');
exit;
