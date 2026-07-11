<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Detail Pesanan';
$activeNav = 'pesanan';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$statuses = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    if (in_array($status, $statuses, true)) {
        $upd = $pdo->prepare('UPDATE orders SET status = :status WHERE id = :id');
        $upd->execute([':status' => $status, ':id' => $id]);
        flash('success', 'Status pesanan diperbarui.');
    }
    header('Location: /admin/orders/view.php?id=' . $id);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id');
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Pesanan tidak ditemukan.');
    header('Location: /admin/orders/index.php');
    exit;
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :id');
$itemsStmt->execute([':id' => $id]);
$items = $itemsStmt->fetchAll();

include __DIR__ . '/../../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Toko Bunga · Penjualan</div>
    <h1><?= htmlspecialchars($order['order_code']) ?></h1>
    <div class="subtitle">Dibuat <?= htmlspecialchars($order['created_at']) ?></div>
  </div>
  <a class="btn btn-ghost" href="/admin/orders/index.php">← Kembali</a>
</div>

<div class="two-col-panels">
  <div class="panel">
    <div class="panel-header"><h2>Item Pesanan</h2></div>
    <div class="panel-body">
      <?php foreach ($items as $it): ?>
        <div class="rail-row state-idle">
          <div class="identity">
            <div class="name"><?= htmlspecialchars($it['product_name']) ?></div>
            <div class="meta"><?= $it['qty'] ?> × <?= rupiah($it['price']) ?></div>
          </div>
          <div class="side"><?= rupiah($it['subtotal']) ?></div>
        </div>
      <?php endforeach; ?>
      <div class="rail-row state-run">
        <div class="identity"><div class="name">Ongkos Kirim</div></div>
        <div class="side"><?= rupiah($order['shipping_fee']) ?></div>
      </div>
      <div class="rail-row state-run">
        <div class="identity"><div class="name" style="font-weight:700;">Total</div></div>
        <div class="side" style="font-weight:700;"><?= rupiah($order['total']) ?></div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header"><h2>Data Pelanggan</h2></div>
    <div class="panel-body pad" style="font-size:13.5px; color:var(--text-muted); line-height:1.9;">
      <div><b style="color:var(--text-primary);">Nama:</b> <?= htmlspecialchars($order['customer_name']) ?></div>
      <div><b style="color:var(--text-primary);">Telepon:</b> <?= htmlspecialchars($order['phone']) ?></div>
      <?php if ($order['email']): ?><div><b style="color:var(--text-primary);">Email:</b> <?= htmlspecialchars($order['email']) ?></div><?php endif; ?>
      <div><b style="color:var(--text-primary);">Alamat:</b> <?= nl2br(htmlspecialchars($order['address'])) ?></div>
      <?php if ($order['notes']): ?><div><b style="color:var(--text-primary);">Catatan:</b> <?= nl2br(htmlspecialchars($order['notes'])) ?></div><?php endif; ?>
      <div><b style="color:var(--text-primary);">Pembayaran:</b> <?= htmlspecialchars($order['payment_method']) ?></div>

      <form method="POST" style="margin-top:16px;">
        <input type="hidden" name="id" value="<?= $order['id'] ?>">
        <label for="status" style="color:var(--text-primary);">Status Pesanan</label>
        <select name="status" id="status">
          <?php foreach ($statuses as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary" style="margin-top:10px;">Perbarui Status</button>
      </form>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/layout_footer.php'; ?>
