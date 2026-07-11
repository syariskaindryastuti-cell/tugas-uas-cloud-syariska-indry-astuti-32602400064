<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

use Aws\Exception\AwsException;

$pdo = getDb();
$pageTitle = 'Tambah Produk';
$activeNav = 'produk';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $category    = trim($_POST['category'] ?? 'Bunga Segar');
    $price       = (int) ($_POST['price'] ?? 0);
    $stock       = (int) ($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $featured    = isset($_POST['featured']) ? 1 : 0;

    if ($name === '') $errors[] = 'Nama produk wajib diisi.';
    if ($price <= 0)  $errors[] = 'Harga harus lebih dari 0.';

    if (empty($errors)) {
        $slug = uniqueSlug($pdo, $name);
        $imageKey = null;

        try {
            if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageKey = uploadProductImage($_FILES['image'], $slug);
            }
        } catch (AwsException $e) {
            $errors[] = 'Gagal upload foto ke S3: ' . ($e->getAwsErrorMessage() ?? $e->getMessage());
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('
                INSERT INTO products (name, slug, category, price, stock, description, image_key, featured)
                VALUES (:name, :slug, :category, :price, :stock, :description, :image_key, :featured)
            ');
            $stmt->execute([
                ':name' => $name, ':slug' => $slug, ':category' => $category,
                ':price' => $price, ':stock' => $stock, ':description' => $description,
                ':image_key' => $imageKey, ':featured' => $featured,
            ]);
            flash('success', "Produk \"$name\" berhasil ditambahkan.");
            header('Location: /admin/products/index.php');
            exit;
        }
    }
}

include __DIR__ . '/../../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Toko Bunga · Katalog</div>
    <h1>Tambah Produk Baru</h1>
    <div class="subtitle">Foto yang diunggah akan disimpan sebagai object di S3 bucket <code><?= FLOWER_BUCKET ?></code> (LocalStack).</div>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-body pad">
    <form method="POST" enctype="multipart/form-data">
      <label for="name">Nama Produk</label>
      <input type="text" name="name" id="name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Buket Mawar Merah">

      <label for="category">Kategori</label>
      <input type="text" name="category" id="category" value="<?= htmlspecialchars($_POST['category'] ?? 'Buket') ?>" placeholder="Buket / Rangkaian / Papan Bunga">

      <label for="price">Harga (Rp)</label>
      <input type="number" name="price" id="price" min="0" required value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">

      <label for="stock">Stok</label>
      <input type="number" name="stock" id="stock" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? '0') ?>">

      <label for="description">Deskripsi</label>
      <textarea name="description" id="description" rows="4" style="width:100%; font-family:inherit; padding:10px; border-radius:6px; background:var(--bg-panel-raised); border:1px solid var(--border-line); color:var(--text-primary);"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

      <label for="image">Foto Produk</label>
      <input type="file" name="image" id="image" accept="image/*">

      <label style="display:flex; align-items:center; gap:8px; margin-top:14px;">
        <input type="checkbox" name="featured" style="width:auto;" <?= !empty($_POST['featured']) ? 'checked' : '' ?>> Tampilkan sebagai produk unggulan
      </label>

      <div style="margin-top:18px; display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary">Simpan Produk</button>
        <a class="btn btn-ghost" href="/admin/products/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/layout_footer.php'; ?>
