<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$slug = $_GET['slug'] ?? '';

$stmt = $pdo->prepare('SELECT * FROM products WHERE slug = :slug');
$stmt->execute([':slug' => $slug]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: /toko/index.php');
    exit;
}

$pageTitle = $product['name'];
$img = productImageUrl($product['image_key']);

include __DIR__ . '/includes/layout_header.php';
?>

<div class="container section">
  <div class="breadcrumb">
    <a href="/toko/index.php">Beranda</a> / <a href="/toko/index.php?kategori=<?= urlencode($product['category']) ?>"><?= htmlspecialchars($product['category']) ?></a> / <?= htmlspecialchars($product['name']) ?>
  </div>

  <div class="product-detail">
    <div>
      <?php if ($img): ?>
        <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width:100%; aspect-ratio:1/1; object-fit:cover;">
      <?php else: $ph = productPlaceholder($product['name'], $product['category']); ?>
        <div style="width:100%; aspect-ratio:1/1; background:<?= $ph['bg'] ?>; border-radius:var(--radius); border:1px solid var(--border); display:flex; align-items:center; justify-content:center; font-size:96px;"><?= $ph['emoji'] ?></div>
      <?php endif; ?>
    </div>

    <div class="product-detail-info">
      <div class="product-cat"><?= htmlspecialchars($product['category']) ?></div>
      <h1><?= htmlspecialchars($product['name']) ?></h1>
      <div class="price"><?= rupiah($product['price']) ?></div>
      <p class="product-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

      <?php if ($product['stock'] > 0): ?>
        <form method="POST" action="/toko/cart_update.php">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
          <input type="hidden" name="redirect" value="/toko/produk.php?slug=<?= urlencode($product['slug']) ?>">
          <div class="qty-row">
            <div class="qty-box">
              <button type="button" onclick="stepQty(-1)">−</button>
              <input type="number" name="qty" id="qtyInput" value="1" min="1" max="<?= (int)$product['stock'] ?>">
              <button type="button" onclick="stepQty(1)">+</button>
            </div>
            <span class="product-stock"><?= $product['stock'] ?> stok tersedia</span>
          </div>
          <button type="submit" class="btn btn-primary">🛍 Tambah ke Keranjang</button>
        </form>
        <script>
          function stepQty(d){
            const el = document.getElementById('qtyInput');
            const max = parseInt(el.max || 999);
            let v = parseInt(el.value || '1') + d;
            if (v < 1) v = 1;
            if (v > max) v = max;
            el.value = v;
          }
        </script>
      <?php else: ?>
        <button class="btn" disabled>Stok Habis</button>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
