<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Keranjang';
$items = cartDetails($pdo);
$subtotal = 0;
foreach ($items as $it) { $subtotal += $it['subtotal']; }

include __DIR__ . '/includes/layout_header.php';
?>

<div class="container section">
  <div class="section-title"><h2>Keranjang Belanja</h2></div>

  <?php if (empty($items)): ?>
    <div class="empty-state">
      <div class="emoji">🛍</div>
      Keranjang Anda masih kosong.
      <div style="margin-top:16px;"><a class="btn btn-outline" style="width:auto; display:inline-flex; padding:10px 22px;" href="/toko/index.php">Mulai Belanja</a></div>
    </div>
  <?php else: ?>
    <table class="cart-table">
      <thead>
        <tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): $p = $item['product']; $img = productImageUrl($p['image_key']); ?>
          <tr>
            <td>
              <div class="cart-row-product">
                <?php if ($img): ?>
                  <img src="<?= htmlspecialchars($img) ?>" alt="">
                <?php else: $ph = productPlaceholder($p['name'], $p['category']); ?>
                  <div style="width:56px;height:56px;border-radius:8px;background:<?= $ph['bg'] ?>;display:flex;align-items:center;justify-content:center;font-size:22px;"><?= $ph['emoji'] ?></div>
                <?php endif; ?>
                <div>
                  <div style="font-weight:600;"><?= htmlspecialchars($p['name']) ?></div>
                  <div style="font-size:12px;color:var(--ink-muted);"><?= htmlspecialchars($p['category']) ?></div>
                </div>
              </div>
            </td>
            <td><?= rupiah($p['price']) ?></td>
            <td>
              <form method="POST" action="/toko/cart_update.php" style="display:flex; gap:6px; align-items:center;">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="redirect" value="/toko/keranjang.php">
                <input type="number" name="qty" value="<?= $item['qty'] ?>" min="0" max="<?= (int)$p['stock'] ?>" style="width:60px; padding:6px 8px; border:1px solid var(--border); border-radius:6px;">
                <button type="submit" class="btn btn-outline btn-sm">Update</button>
              </form>
            </td>
            <td style="font-weight:700;"><?= rupiah($item['subtotal']) ?></td>
            <td>
              <form method="POST" action="/toko/cart_update.php">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                <input type="hidden" name="redirect" value="/toko/keranjang.php">
                <button type="submit" class="btn btn-ghost btn-sm" onclick="return confirm('Hapus produk ini dari keranjang?');">✕ Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="display:flex; justify-content:flex-end; margin-top:22px;">
      <div class="cart-summary" style="width:320px;">
        <div class="summary-line"><span>Subtotal</span><span><?= rupiah($subtotal) ?></span></div>
        <div class="summary-line" style="font-size:12.5px;">Ongkir dihitung saat checkout</div>
        <div class="summary-line total"><span>Total</span><span><?= rupiah($subtotal) ?></span></div>
        <a class="btn btn-primary" style="margin-top:10px;" href="/toko/checkout.php">Lanjut ke Checkout →</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
