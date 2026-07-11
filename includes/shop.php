<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/aws_clients.php';

use Aws\Exception\AwsException;

/** Nama bucket S3 (LocalStack) khusus foto produk bunga. */
const FLOWER_BUCKET = 'flower-shop-images';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------------------------------------------------------------------
 * Umum
 * ------------------------------------------------------------------- */

function rupiah(int $amount): string
{
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-') ?: 'produk';
}

function uniqueSlug(PDO $pdo, string $base, ?int $excludeId = null): string
{
    $slug = slugify($base);
    $original = $slug;
    $i = 2;
    while (true) {
        $sql = 'SELECT COUNT(*) FROM products WHERE slug = :slug';
        $params = [':slug' => $slug];
        if ($excludeId) {
            $sql .= ' AND id != :id';
            $params[':id'] = $excludeId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $original . '-' . $i;
        $i++;
    }
}

function generateOrderCode(): string
{
    return 'BG-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/* ---------------------------------------------------------------------
 * Integrasi S3 (foto produk) — pakai LocalStack via includes/aws_clients.php
 * ------------------------------------------------------------------- */

function ensureFlowerBucket(): void
{
    $s3 = getS3Client();
    try {
        $s3->headBucket(['Bucket' => FLOWER_BUCKET]);
    } catch (AwsException $e) {
        try {
            $params = ['Bucket' => FLOWER_BUCKET];
            if (currentRegion() !== 'us-east-1') {
                $params['CreateBucketConfiguration'] = ['LocationConstraint' => currentRegion()];
            }
            $s3->createBucket($params);
            $s3->waitUntil('BucketExists', ['Bucket' => FLOWER_BUCKET]);
        } catch (AwsException $e2) {
            // Bucket mungkin sudah dibuat proses lain (race) — abaikan.
        }
    }
}

/**
 * Upload file foto produk ke S3, return object key, atau null kalau tidak ada file.
 */
function uploadProductImage(array $file, string $slug): ?string
{
    if (empty($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }
    ensureFlowerBucket();

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
    $key = 'products/' . $slug . '-' . time() . '.' . $ext;

    $s3 = getS3Client();
    $s3->putObject([
        'Bucket'     => FLOWER_BUCKET,
        'Key'        => $key,
        'SourceFile' => $file['tmp_name'],
        'ContentType'=> $file['type'] ?: 'application/octet-stream',
    ]);

    return $key;
}

function deleteProductImage(?string $key): void
{
    if (!$key) {
        return;
    }
    try {
        $s3 = getS3Client();
        $s3->deleteObject(['Bucket' => FLOWER_BUCKET, 'Key' => $key]);
    } catch (AwsException $e) {
        // abaikan kalau sudah tidak ada
    }
}

/** URL gambar produk (lewat proxy toko/image.php, jalan baik bucket publik maupun privat). */
function productImageUrl(?string $key): ?string
{
    return $key ? '/toko/image.php?key=' . urlencode($key) : null;
}

/**
 * Placeholder visual produk selama foto asli belum diunggah ke S3
 * (image_key masih NULL). Dipilih berdasarkan kata kunci di nama/kategori
 * produk supaya tiap jenis bunga tampil beda, bukan ikon generik yang sama.
 * Return: ['emoji' => string, 'bg' => hex warna latar lembut].
 */
function productPlaceholder(string $name, string $category = ''): array
{
    $text = mb_strtolower($name . ' ' . $category);

    $map = [
        'mawar'     => ['🌹', '#fbe0e6'],
        'matahari'  => ['🌻', '#fff3d6'],
        'anggrek'   => ['🏵️', '#f1e6fb'],
        'tulip'     => ['🌷', '#ffe3ec'],
        'baby'      => ['🤍', '#f3f0ea'],
        'lily'      => ['🌸', '#fbe7ef'],
        'lili'      => ['🌸', '#fbe7ef'],
        'papan'     => ['💐', '#e6f3ea'],
        'krisan'    => ['🌼', '#fff8dc'],
        'sakura'    => ['🌸', '#ffe3ec'],
    ];

    foreach ($map as $keyword => $pair) {
        if (strpos($text, $keyword) !== false) {
            return ['emoji' => $pair[0], 'bg' => $pair[1]];
        }
    }

    return ['emoji' => '🌸', 'bg' => '#fbe7ef'];
}

/* ---------------------------------------------------------------------
 * Keranjang belanja (session-based)
 * ------------------------------------------------------------------- */

function &cart(): array
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function addToCart(int $productId, int $qty): void
{
    $cart = &cart();
    $qty = max(1, $qty);
    $cart[$productId] = ($cart[$productId] ?? 0) + $qty;
}

function setCartQty(int $productId, int $qty): void
{
    $cart = &cart();
    if ($qty <= 0) {
        unset($cart[$productId]);
    } else {
        $cart[$productId] = $qty;
    }
}

function removeFromCart(int $productId): void
{
    $cart = &cart();
    unset($cart[$productId]);
}

function clearCart(): void
{
    $_SESSION['cart'] = [];
}

function cartCount(): int
{
    return array_sum(cart());
}

/** Ambil detail keranjang lengkap dengan data produk terbaru dari DB. */
function cartDetails(PDO $pdo): array
{
    $cart = cart();
    if (empty($cart)) {
        return [];
    }
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();

    $items = [];
    foreach ($products as $p) {
        $qty = $cart[$p['id']] ?? 0;
        if ($qty <= 0) continue;
        $items[] = [
            'product'  => $p,
            'qty'      => $qty,
            'subtotal' => $p['price'] * $qty,
        ];
    }
    return $items;
}

function cartSubtotal(PDO $pdo): int
{
    $total = 0;
    foreach (cartDetails($pdo) as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}