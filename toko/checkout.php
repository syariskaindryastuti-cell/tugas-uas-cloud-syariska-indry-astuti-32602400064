<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Checkout';
$items = cartDetails($pdo);

if (empty($items)) {
    header('Location: /toko/keranjang.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $notes   = trim($_POST['notes'] ?? '');
    $payment = $_POST['payment'] ?? 'COD';

    if ($name === '')    $errors[] = 'Nama penerima wajib diisi.';
    if ($phone === '')   $errors[] = 'Nomor telepon wajib diisi.';
    if ($address === '') $errors[] = 'Alamat pengiriman wajib diisi.';

    // Re-check stock at submit time
    foreach ($items as $item) {
        if ($item['qty'] > $item['product']['stock']) {
            $errors[] = "Stok \"{$item['product']['name']}\" tidak mencukupi.";
        }
    }

    if (empty($errors)) {
        $subtotal = 0;
        foreach ($items as $it) { $subtotal += $it['subtotal']; }
        $shippingFee = $subtotal > 0 ? 20000 : 0;
        $total = $subtotal + $shippingFee;
        $orderCode = generateOrderCode();

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO orders (order_code, customer_name, email, phone, address, notes, payment_method, subtotal, shipping_fee, total, status)
                VALUES (:code, :name, :email, :phone, :address, :notes, :payment, :subtotal, :shipping, :total, :status)
            ');
            $stmt->execute([
                ':code' => $orderCode, ':name' => $name, ':email' => $email, ':phone' => $phone,
                ':address' => $address, ':notes' => $notes, ':payment' => $payment,
                ':subtotal' => $subtotal, ':shipping' => $shippingFee, ':total' => $total,
                ':status' => 'Menunggu Konfirmasi',
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare('
                INSERT INTO order_items (order_id, product_id, product_name, price, qty, subtotal)
                VALUES (:order_id, :product_id, :product_name, :price, :qty, :subtotal)
            ');
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id');

            foreach ($items as $item) {
                $p = $item['product'];
                $itemStmt->execute([
                    ':order_id' => $orderId, ':product_id' => $p['id'], ':product_name' => $p['name'],
                    ':price' => $p['price'], ':qty' => $item['qty'], ':subtotal' => $item['subtotal'],
                ]);
                $stockStmt->execute([':qty' => $item['qty'], ':id' => $p['id']]);
            }

            $pdo->commit();
            clearCart();
            header('Location: /toko/pesanan_sukses.php?code=' . urlencode($orderCode));
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Gagal memproses pesanan: ' . $e->getMessage();
        }
    }
}

$subtotal = 0;
foreach ($items as $it) { $subtotal += $it['subtotal']; }
$shippingFee = 20000;
$total = $subtotal + $shippingFee;

include __DIR__ . '/includes/layout_header.php';
?>

<div class="container section">
  <div class="section-title"><h2>Checkout</h2></div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $err): ?>&bull; <?= htmlspecialchars($err) ?><br><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form method="POST" class="checkout-grid">
    <div class="form-card">
      <h3 style="margin-bottom:16px;">Data Penerima</h3>
      <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Nomor Telepon / WhatsApp</label>
        <input type="text" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Email (opsional)</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Alamat Pengiriman</label>
        <textarea name="address" required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label>Catatan untuk Kurir/Ucapan Kartu (opsional)</label>
        <textarea name="notes"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label>Metode Pembayaran</label>
        <div class="pay-options">
          <label class="pay-option"><input type="radio" name="payment" value="COD" checked> Bayar di Tempat</label>
          <label class="pay-option"><input type="radio" name="payment" value="Transfer Bank"> Transfer Bank</label>
          <label class="pay-option"><input type="radio" name="payment" value="QRIS"> QRIS</label>
        </div>
      </div>
    </div>

    <div class="cart-summary">
      <h3 style="margin-bottom:12px;">Ringkasan Pesanan</h3>
      <?php foreach ($items as $item): ?>
        <div class="summary-line"><span><?= htmlspecialchars($item['product']['name']) ?> × <?= $item['qty'] ?></span><span><?= rupiah($item['subtotal']) ?></span></div>
      <?php endforeach; ?>
      <div class="summary-line"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
      <div class="summary-line"><span>Ongkos Kirim</span><span><?= rupiah($shippingFee) ?></span></div>
      <div class="summary-line total"><span>Total</span><span><?= rupiah($total) ?></span></div>
      <button type="submit" class="btn btn-primary" style="margin-top:10px;">Buat Pesanan</button>
      <a class="btn btn-ghost" href="/toko/keranjang.php">← Kembali ke Keranjang</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
