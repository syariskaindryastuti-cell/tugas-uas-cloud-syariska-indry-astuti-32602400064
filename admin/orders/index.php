<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Pesanan';
$activeNav = 'pesanan';

$statusFilter = $_GET['status'] ?? '';
$sql = 'SELECT * FROM orders';
$params = [];
if ($statusFilter !== '') {
    $sql .= ' WHERE status = :status';
    $params[':status'] = $statusFilter;
}
$sql .= ' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statuses = ['Menunggu Konfirmasi', 'Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'];

include __DIR__ . '/../../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Toko Bunga · Penjualan</div>
    <h1>Pesanan</h1>
    <div class="subtitle">Semua pesanan yang masuk dari Toko Kembang.</div>
  </div>
</div>

<div class="filter-row" style="display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap;">
  <a class="btn btn-sm <?= $statusFilter === '' ? 'btn-primary' : '' ?>" href="/admin/orders/index.php">Semua</a>
  <?php foreach ($statuses as $s): ?>
    <a class="btn btn-sm <?= $statusFilter === $s ? 'btn-primary' : '' ?>" href="/admin/orders/index.php?status=<?= urlencode($s) ?>"><?= htmlspecialchars($s) ?></a>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="panel-body">
    <?php if (empty($orders)): ?>
      <div class="empty-state">Belum ada pesanan.</div>
    <?php else: foreach ($orders as $o): ?>
      <div class="rail-row state-run">
        <div class="identity">
          <div class="name"><?= htmlspecialchars($o['order_code']) ?> — <?= htmlspecialchars($o['customer_name']) ?></div>
          <div class="meta"><?= htmlspecialchars($o['status']) ?> · <?= rupiah($o['total']) ?> · <?= htmlspecialchars($o['created_at']) ?></div>
        </div>
        <div class="row-actions">
          <a class="btn btn-sm" href="/admin/orders/view.php?id=<?= $o['id'] ?>">Lihat Detail</a>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../../includes/layout_footer.php'; ?>
