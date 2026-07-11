<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop.php';

$pdo = getDb();
$pageTitle = 'Toko Kembang — Bunga Segar untuk Setiap Momen';

$category = $_GET['kategori'] ?? '';
$search   = trim($_GET['q'] ?? '');

$categories = $pdo->query('SELECT DISTINCT category FROM products ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM products WHERE 1=1';
$params = [];
if ($category !== '') {
    $sql .= ' AND category = :category';
    $params[':category'] = $category;
}
if ($search !== '') {
    $sql .= ' AND name LIKE :q';
    $params[':q'] = '%' . $search . '%';
}
$sql .= ' ORDER BY featured DESC, created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

include __DIR__ . '/includes/layout_header.php';
?>

<div class="shop-hero">
  <div class="container">
    <h1>Bunga Segar, Dikirim Hari Ini 🌷</h1>
    <p>Buket, rangkaian, dan papan bunga untuk setiap momen spesial Anda — dipetik dan dirangkai langsung sebelum dikirim.</p>
    <div class="hero-badges">
      <div class="hero-badge">🚚 Kirim Sameday</div>
      <div class="hero-badge">🌿 Bunga Segar Pilihan</div>
      <div class="hero-badge">💳 Bayar di Tempat / Transfer</div>
    </div>
  </div>
</div>

<div class="container section" id="produk">
  <div class="section-title">
    <div>
      <h2>Katalog Bunga</h2>
      <div class="sub"><?= count($products) ?> produk tersedia</div>
    </div>
    <form method="GET" style="display:flex; gap:8px;">
      <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari bunga..." style="padding:9px 14px; border-radius:999px; border:1px solid var(--border); font-size:13.5px; min-width:200px;">
      <?php if ($category): ?><input type="hidden" name="kategori" value="<?= htmlspecialchars($category) ?>"><?php endif; ?>
    </form>
  </div>

  <div class="filter-row">
    <a class="filter-chip <?= $category === '' ? 'active' : '' ?>" href="/toko/index.php<?= $search ? '?q=' . urlencode($search) : '' ?>">Semua</a>
    <?php foreach ($categories as $cat): ?>
      <a class="filter-chip <?= $category === $cat ? 'active' : '' ?>"
         href="/toko/index.php?kategori=<?= urlencode($cat) ?><?= $search ? '&q=' . urlencode($search) : '' ?>"><?= htmlspecialchars($cat) ?></a>
    <?php endforeach; ?>
  </div>

  <?php if (empty($products)): ?>
    <div class="empty-state">
      <div class="emoji">🥀</div>
      Produk tidak ditemukan. Coba kata kunci atau kategori lain.
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($products as $p): $img = productImageUrl($p['image_key']); ?>
        <div class="product-card">
          <a href="/toko/produk.php?slug=<?= urlencode($p['slug']) ?>">
            <?php if ($img): ?>
              <img class="product-thumb" src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <?php else: $ph = productPlaceholder($p['name'], $p['category']); ?>
              <div class="product-thumb" style="display:flex;align-items:center;justify-content:center;font-size:48px;background:<?= $ph['bg'] ?>;"><?= $ph['emoji'] ?></div>
            <?php endif; ?>
          </a>
          <div class="product-card-body">
            <div class="product-cat"><?= htmlspecialchars($p['category']) ?></div>
            <a href="/toko/produk.php?slug=<?= urlencode($p['slug']) ?>"><div class="product-name"><?= htmlspecialchars($p['name']) ?></div></a>
            <div class="product-stock"><?= $p['stock'] > 0 ? $p['stock'] . ' stok tersedia' : 'Stok habis' ?></div>
            <div class="product-price"><?= rupiah($p['price']) ?></div>
          </div>
          <div class="product-card-footer">
            <a class="btn btn-primary" href="/toko/produk.php?slug=<?= urlencode($p['slug']) ?>">Lihat Detail</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>
