<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Pesanan Berhasil';
$code = $_GET['code'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_code = :code');
$stmt->execute([':code' => $code]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: /toko/index.php');
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $order['id']]);
$items = $itemsStmt->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<div class="container section">
  <div class="success-box">
    <div class="emoji">🌷</div>
    <h1>Terima kasih, pesanan Anda diterima!</h1>
    <p style="color:var(--ink-muted);">Tim kami akan segera menghubungi Anda untuk konfirmasi pengiriman.</p>
    <div class="order-code">Kode Pesanan: <?= htmlspecialchars($order['order_code']) ?></div>
  </div>

  <div class="cart-summary" style="max-width:520px; margin: 0 auto;">
    <h3 style="margin-bottom:12px;">Detail Pesanan</h3>
    <?php foreach ($items as $it): ?>
      <div class="summary-line"><span><?= htmlspecialchars($it['product_name']) ?> × <?= $it['qty'] ?></span><span><?= rupiah($it['subtotal']) ?></span></div>
    <?php endforeach; ?>
    <div class="summary-line"><span>Ongkos Kirim</span><span><?= rupiah($order['shipping_fee']) ?></span></div>
    <div class="summary-line total"><span>Total</span><span><?= rupiah($order['total']) ?></span></div>
    <div class="summary-line"><span>Pembayaran</span><span><?= htmlspecialchars($order['payment_method']) ?></span></div>
    <div class="summary-line"><span>Status</span><span><?= htmlspecialchars($order['status']) ?></span></div>
    <a class="btn btn-outline" style="margin-top:14px;" href="/toko/index.php">← Belanja Lagi</a>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
