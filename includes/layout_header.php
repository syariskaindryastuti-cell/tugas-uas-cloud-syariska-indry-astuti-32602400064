<?php
/**
 * Expects $activeNav to be set by the including page: 'dashboard' | 's3' | 'ec2' | 'cloudwatch' | 'health' | 'settings'
 */
$activeNav = $activeNav ?? '';
$displayName = function_exists('currentDisplayName') ? currentDisplayName() : ($_SESSION['username'] ?? 'User');
$initials = strtoupper(substr($displayName, 0, 2));
$localstackEndpoint = defined('LOCALSTACK_ENDPOINT') ? LOCALSTACK_ENDPOINT : 'http://localhost:4566';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Console' ?> · AWS Console Manager</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <div class="brand"><span class="dot"></span> Console Manager</div>

    <div class="section-label">LAYANAN</div>
    <a class="nav-item <?= $activeNav === 's3' ? 'active' : '' ?>" href="/s3/index.php"><span class="ico">🪣</span> S3 · Storage</a>
    <a class="nav-item <?= $activeNav === 'ec2' ? 'active' : '' ?>" href="/ec2/index.php"><span class="ico">🖥</span> EC2 · Instance</a>

    <div class="section-label">TOKO BUNGA</div>
    <a class="nav-item <?= $activeNav === 'produk' ? 'active' : '' ?>" href="/admin/products/index.php"><span class="ico">🌸</span> Produk Bunga</a>
    <a class="nav-item <?= $activeNav === 'pesanan' ? 'active' : '' ?>" href="/admin/orders/index.php"><span class="ico">📦</span> Pesanan</a>
    <a class="nav-item" href="/toko/index.php" target="_blank"><span class="ico">🛍</span> Lihat Toko Online</a>

    <div class="section-label">LAINNYA</div>
    <a class="nav-item <?= $activeNav === 'cloudwatch' ? 'active' : '' ?>" href="/cloudwatch.php"><span class="ico">☁</span> CloudWatch</a>
    <a class="nav-item <?= $activeNav === 'health' ? 'active' : '' ?>" href="/healthcheck.php"><span class="ico">💓</span> Health Check</a>
    <a class="nav-item <?= $activeNav === 'settings' ? 'active' : '' ?>" href="/settings.php"><span class="ico">⚙</span> Pengaturan</a>

    <div class="status-widget">
      <div class="row1"><span class="led"></span> LocalStack</div>
      <div class="meta">Status: Healthy</div>
      <div class="meta">Endpoint: <?= htmlspecialchars($localstackEndpoint) ?></div>
      <a class="btn btn-primary btn-sm status-widget btn" href="/healthcheck.php">♥ Cek Kesehatan</a>
    </div>

    <div class="footer-note">Console Manager v1.0.0<br>© <?= date('Y') ?> LocalStack</div>
  </aside>

  <div style="flex:1; display:flex; flex-direction:column; min-width:0;">
    <div class="topbar">
      <div class="search-box">
        🔍 <input type="text" placeholder="Cari resource, bucket, instance...">
      </div>
      <div class="region-select">📍 <?= htmlspecialchars(currentRegion()) ?></div>
      <div class="icon-btn">🌙</div>
      <a class="user-chip" href="/settings.php" style="display:flex; text-decoration:none;">
        <span class="avatar"><?= htmlspecialchars($initials) ?></span>
        <span class="name"><?= htmlspecialchars($displayName) ?></span> ▾
      </a>
    </div>

    <main class="main">
      <?php if ($msg = flash('success')): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      <?php if ($msg = flash('error')): ?>
        <div class="alert alert-error"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>