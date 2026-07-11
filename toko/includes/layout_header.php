<?php
/** Expects optional $pageTitle */
$cartCount = cartCount();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' · ' : '' ?>Toko Kembang</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/toko/assets/css/shop.css">
</head>
<body>

<div class="shop-topbar">
  <div class="container shop-topbar-inner">
    <a class="shop-logo" href="/toko/index.php">🌸 Toko Kembang</a>
    <nav class="shop-nav">
      <a href="/toko/index.php">Beranda</a>
      <a href="/toko/index.php#produk">Katalog</a>
      <a href="/dashboard.php" class="admin-link">⚙ Admin Panel</a>
      <a class="cart-pill" href="/toko/keranjang.php">
        🛍 Keranjang <span class="count"><?= $cartCount ?></span>
      </a>
    </nav>
  </div>
</div>

<?php if ($msg = flash('shop_success')): ?>
  <div class="container" style="padding-top:18px;">
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
  </div>
<?php endif; ?>
<?php if ($msg = flash('shop_error')): ?>
  <div class="container" style="padding-top:18px;">
    <div class="alert alert-error"><?= htmlspecialchars($msg) ?></div>
  </div>
<?php endif; ?>
