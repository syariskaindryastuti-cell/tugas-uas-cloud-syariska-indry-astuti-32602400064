<?php
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../../includes/shop.php';

use Aws\Exception\AwsException;

$pdo = getDb();
$pageTitle = 'Edit Produk';
$activeNav = 'produk';
$errors = [];

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Produk tidak ditemukan.');
    header('Location: /admin/products/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $category    = trim($_POST['category'] ?? 'Bunga Segar');
    $price       = (int) ($_POST['price'] ?? 0);
    $stock       = (int) ($_POST['stock'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $featured    = isset($_POST['featured']) ? 1 : 0;
    $removeImage = isset($_POST['remove_image']);

    if ($name === '') $errors[] = 'Nama produk wajib diisi.';
    if ($price <= 0)  $errors[] = 'Harga harus lebih dari 0.';

    if (empty($errors)) {
        $slug = uniqueSlug($pdo, $name, $id);
        $imageKey = $product['image_key'];

        try {
            if ($removeImage && $imageKey) {
                deleteProductImage($imageKey);
                $imageKey = null;
            }
            if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                if ($imageKey) deleteProductImage($imageKey);
                $imageKey = uploadProductImage($_FILES['image'], $slug);
            }
        } catch (AwsException $e) {
            $errors[] = 'Gagal memproses foto di S3: ' . ($e->getAwsErrorMessage() ?? $e->getMessage());
        }

        if (empty($errors)) {
            $upd = $pdo->prepare('
                UPDATE products SET name=:name, slug=:slug, category=:category, price=:price,
                    stock=:stock, description=:description, image_key=:image_key, featured=:featured
                WHERE id=:id
            ');
            $upd->execute([
                ':name' => $name, ':slug' => $slug, ':category' => $category, ':price' => $price,
                ':stock' => $stock, ':description' => $description, ':image_key' => $imageKey,
                ':featured' => $featured, ':id' => $id,
            ]);
            flash('success', "Produk \"$name\" berhasil diperbarui.");
            header('Location: /admin/products/index.php');
            exit;
        }
    }
}

include __DIR__ . '/../../includes/layout_header.php';
$img = productImageUrl($product['image_key']);
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Toko Bunga · Katalog</div>
    <h1>Edit Produk</h1>
    <div class="subtitle">Foto disimpan di S3 bucket <code><?= FLOWER_BUCKET ?></code> (LocalStack).</div>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-error"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-body pad">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $product['id'] ?>">

      <?php if ($img): ?>
        <div style="margin-bottom:16px;">
          <img src="<?= htmlspecialchars($img) ?>" alt="" style="width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--border-line);">
          <label style="display:flex; align-items:center; gap:8px; margin-top:8px;">
            <input type="checkbox" name="remove_image" style="width:auto;"> Hapus foto saat ini
          </label>
        </div>
      <?php endif; ?>

      <label for="name">Nama Produk</label>
      <input type="text" name="name" id="name" required value="<?= htmlspecialchars($_POST['name'] ?? $product['name']) ?>">

      <label for="category">Kategori</label>
      <input type="text" name="category" id="category" value="<?= htmlspecialchars($_POST['category'] ?? $product['category']) ?>">

      <label for="price">Harga (Rp)</label>
      <input type="number" name="price" id="price" min="0" required value="<?= htmlspecialchars($_POST['price'] ?? $product['price']) ?>">

      <label for="stock">Stok</label>
      <input type="number" name="stock" id="stock" min="0" value="<?= htmlspecialchars($_POST['stock'] ?? $product['stock']) ?>">

      <label for="description">Deskripsi</label>
      <textarea name="description" id="description" rows="4" style="width:100%; font-family:inherit; padding:10px; border-radius:6px; background:var(--bg-panel-raised); border:1px solid var(--border-line); color:var(--text-primary);"><?= htmlspecialchars($_POST['description'] ?? $product['description']) ?></textarea>

      <label for="image">Ganti Foto (opsional)</label>
      <input type="file" name="image" id="image" accept="image/*">

      <label style="display:flex; align-items:center; gap:8px; margin-top:14px;">
        <input type="checkbox" name="featured" style="width:auto;" <?= ($_POST['featured'] ?? $product['featured']) ? 'checked' : '' ?>> Tampilkan sebagai produk unggulan
      </label>

      <div style="margin-top:18px; display:flex; gap:10px;">
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-ghost" href="/admin/products/index.php">Batal</a>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../../includes/layout_footer.php'; ?>
