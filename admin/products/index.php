<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Produk Bunga';
$activeNav = 'produk';

$products = $pdo->query('SELECT * FROM products ORDER BY created_at DESC')->fetchAll();

include __DIR__ . '/../../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Toko Bunga · Katalog</div>
    <h1>Produk Bunga</h1>
    <div class="subtitle">Kelola produk yang tampil di <a href="/toko/index.php" style="color:var(--signal-run)">Toko Kembang</a>. Foto produk otomatis disimpan ke S3 bucket <code><?= FLOWER_BUCKET ?></code>.</div>
  </div>
  <a class="btn btn-primary" href="/admin/products/create.php">+ Tambah Produk</a>
</div>

<div class="panel">
  <div class="panel-body">
    <?php if (empty($products)): ?>
      <div class="empty-state">Belum ada produk. Tambahkan produk pertama Anda.</div>
    <?php else: foreach ($products as $p): $img = productImageUrl($p['image_key']); ?>
      <div class="rail-row <?= $p['stock'] > 0 ? 'state-run' : 'state-warn' ?>">
        <div class="identity" style="display:flex; align-items:center; gap:12px;">
          <?php if ($img): ?>
            <img src="<?= htmlspecialchars($img) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--border-line);">
          <?php else: $ph = productPlaceholder($p['name'], $p['category']); ?>
            <div style="width:44px;height:44px;border-radius:8px;background:<?= $ph['bg'] ?>;display:flex;align-items:center;justify-content:center;"><?= $ph['emoji'] ?></div>
          <?php endif; ?>
          <div>
            <div class="name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="meta"><?= htmlspecialchars($p['category']) ?> · <?= rupiah($p['price']) ?> · stok <?= $p['stock'] ?><?= $p['featured'] ? ' · ⭐ unggulan' : '' ?></div>
          </div>
        </div>
        <div class="row-actions">
          <a class="btn btn-sm" href="/toko/produk.php?slug=<?= urlencode($p['slug']) ?>" target="_blank">Lihat di Toko</a>
          <a class="btn btn-sm" href="/admin/products/edit.php?id=<?= $p['id'] ?>">Edit</a>
          <form method="POST" action="/admin/products/delete.php" onsubmit="return confirm('Hapus produk <?= htmlspecialchars($p['name']) ?>? Foto di S3 juga akan dihapus.');" style="display:inline;">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
          </form>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../../includes/layout_footer.php'; ?>
