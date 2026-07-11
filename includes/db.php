<?php
/**
 * Database toko bunga — SQLite file lokal (data/shop.sqlite).
 * Terpisah dari AWS Manager (S3/EC2 tetap dikelola via LocalStack),
 * dipakai khusus untuk data produk & pesanan penjualan bunga.
 */

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $dataDir = __DIR__ . '/../data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $dataDir . '/shop.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS products (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            slug        TEXT NOT NULL UNIQUE,
            category    TEXT NOT NULL DEFAULT 'Bunga Segar',
            price       INTEGER NOT NULL DEFAULT 0,
            stock       INTEGER NOT NULL DEFAULT 0,
            description TEXT DEFAULT '',
            image_key   TEXT DEFAULT NULL,
            featured    INTEGER NOT NULL DEFAULT 0,
            created_at  TEXT NOT NULL DEFAULT (datetime('now'))
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            order_code      TEXT NOT NULL UNIQUE,
            customer_name   TEXT NOT NULL,
            email           TEXT,
            phone           TEXT NOT NULL,
            address         TEXT NOT NULL,
            notes           TEXT,
            payment_method  TEXT NOT NULL DEFAULT 'COD',
            subtotal        INTEGER NOT NULL DEFAULT 0,
            shipping_fee    INTEGER NOT NULL DEFAULT 0,
            total           INTEGER NOT NULL DEFAULT 0,
            status          TEXT NOT NULL DEFAULT 'Menunggu Konfirmasi',
            created_at      TEXT NOT NULL DEFAULT (datetime('now'))
        );
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS order_items (
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id     INTEGER NOT NULL,
            product_id   INTEGER,
            product_name TEXT NOT NULL,
            price        INTEGER NOT NULL,
            qty          INTEGER NOT NULL,
            subtotal     INTEGER NOT NULL,
            FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
        );
    ");

    seedProductsIfEmpty($pdo);

    return $pdo;
}

function seedProductsIfEmpty(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $seed = [
        ['Buket Mawar Merah',        'buket-mawar-merah',        'Buket',        185000, 24, 'Buket 12 tangkai mawar merah segar, dibalut kertas kraft dan pita satin. Cocok untuk hari jadi & ungkapan cinta.', 1],
        ['Buket Bunga Matahari',     'buket-bunga-matahari',     'Buket',        165000, 18, 'Buket ceria berisi 5 tangkai bunga matahari pilihan, dipadukan daun eukaliptus segar.', 1],
        ['Rangkaian Anggrek Bulan',  'rangkaian-anggrek-bulan',  'Rangkaian',    320000, 10, 'Rangkaian anggrek bulan putih dalam vas keramik, elegan untuk hadiah kantor atau ucapan duka cita.', 1],
        ['Papan Bunga Duka Cita',    'papan-bunga-duka-cita',    'Papan Bunga',  650000,  6, 'Papan bunga standing ucapan duka cita, tinggi 2 meter, custom teks sesuai permintaan.', 0],
        ['Buket Baby Breath Pastel', 'buket-baby-breath-pastel', 'Buket',        135000, 30, 'Buket lembut baby breath dengan aksen pita pastel, favorit untuk hampers & hadiah kecil.', 0],
        ['Karangan Bunga Tulip',     'karangan-bunga-tulip',     'Rangkaian',    275000, 14, 'Karangan 10 tangkai tulip impor warna campur dalam box akrilik.', 1],
    ];

    $stmt = $pdo->prepare('
        INSERT INTO products (name, slug, category, price, stock, description, image_key, featured)
        VALUES (:name, :slug, :category, :price, :stock, :description, NULL, :featured)
    ');

    foreach ($seed as [$name, $slug, $category, $price, $stock, $desc, $featured]) {
        $stmt->execute([
            ':name' => $name, ':slug' => $slug, ':category' => $category,
            ':price' => $price, ':stock' => $stock, ':description' => $desc,
            ':featured' => $featured,
        ]);
    }
}
