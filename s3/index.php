<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'S3 Storage';
$activeNav = 's3';

$bucket = $_GET['bucket'] ?? null;
$prefix = $_GET['prefix'] ?? '';
$error = '';

$s3 = getS3Client();

if (!$bucket) {
    // ----- Bucket list view -----
    $buckets = [];
    try {
        $buckets = $s3->listBuckets()['Buckets'];
    } catch (AwsException $e) {
        $error = $e->getAwsErrorMessage() ?? $e->getMessage();
    }
} else {
    // ----- Object browser view for a single bucket -----
    $objects = [];
    $folders = [];
    try {
        $result = $s3->listObjectsV2([
            'Bucket'    => $bucket,
            'Prefix'    => $prefix,
            'Delimiter' => '/',
        ]);
        $folders = $result['CommonPrefixes'] ?? [];
        foreach (($result['Contents'] ?? []) as $obj) {
            if ($obj['Key'] === $prefix) continue; // skip the folder marker itself
            $objects[] = $obj;
        }
    } catch (AwsException $e) {
        $error = $e->getAwsErrorMessage() ?? $e->getMessage();
    }
}

include __DIR__ . '/../includes/layout_header.php';
?>

<?php if (!$bucket): ?>

  <div class="page-header">
    <div>
      <div class="eyebrow">S3 · Object Storage</div>
      <h1>Bucket</h1>
      <div class="subtitle">Semua bucket pada akun ini.</div>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('createBucketForm').classList.toggle('open-panel')">+ Buat Bucket</button>
  </div>

  <div class="panel" id="createBucketForm" style="display:none;">
    <div class="panel-header"><h2>Buat Bucket Baru</h2></div>
    <div class="panel-body pad">
      <form method="POST" action="/s3/create_bucket.php">
        <label for="name">Nama Bucket (global unik, huruf kecil)</label>
        <input type="text" name="name" id="name" pattern="[a-z0-9.\-]{3,63}" required placeholder="contoh-tugas-besar-2026">
        <button type="submit" class="btn btn-primary">Buat Bucket</button>
      </form>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="panel">
    <div class="panel-body">
      <?php if (empty($buckets)): ?>
        <div class="empty-state">Belum ada bucket. Buat bucket pertama Anda di atas.</div>
      <?php else: foreach ($buckets as $b): ?>
        <div class="rail-row state-run">
          <div class="identity">
            <div class="name"><?= htmlspecialchars($b['Name']) ?></div>
            <div class="meta">dibuat <?= $b['CreationDate']->format('d M Y H:i') ?></div>
          </div>
          <div class="row-actions">
            <a class="btn btn-sm" href="/s3/index.php?bucket=<?= urlencode($b['Name']) ?>">Buka</a>
            <a class="btn btn-sm" href="/s3/permissions.php?bucket=<?= urlencode($b['Name']) ?>">Izin Akses</a>
            <form method="POST" action="/s3/delete_bucket.php" onsubmit="return confirm('Hapus bucket <?= htmlspecialchars($b['Name']) ?>? Bucket harus kosong.');" style="display:inline;">
              <input type="hidden" name="name" value="<?= htmlspecialchars($b['Name']) ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

<?php else: ?>

  <div class="page-header">
    <div>
      <div class="eyebrow">S3 · <?= htmlspecialchars($bucket) ?></div>
      <h1>Isi Bucket</h1>
      <div class="breadcrumb">
        <a href="/s3/index.php">Semua Bucket</a> <span class="sep">/</span>
        <a href="/s3/index.php?bucket=<?= urlencode($bucket) ?>"><?= htmlspecialchars($bucket) ?></a>
        <?php
        $parts = array_filter(explode('/', trim($prefix, '/')));
        $accum = '';
        foreach ($parts as $p) {
            $accum .= $p . '/';
            echo ' <span class="sep">/</span> <a href="/s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($accum) . '">' . htmlspecialchars($p) . '</a>';
        }
        ?>
      </div>
    </div>
    <div class="row-actions">
      <button class="btn" onclick="document.getElementById('newFolderForm').classList.toggle('open-panel')">+ Folder</button>
      <button class="btn btn-primary" onclick="document.getElementById('uploadForm').classList.toggle('open-panel')">Upload File</button>
    </div>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="panel" id="uploadForm" style="display:none;">
    <div class="panel-header"><h2>Upload File</h2></div>
    <div class="panel-body pad">
      <form method="POST" action="/s3/upload.php" enctype="multipart/form-data">
        <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
        <input type="hidden" name="prefix" value="<?= htmlspecialchars($prefix) ?>">
        <label for="file">Pilih file</label>
        <input type="file" name="file" id="file" required>
        <button type="submit" class="btn btn-primary">Upload</button>
      </form>
    </div>
  </div>

  <div class="panel" id="newFolderForm" style="display:none;">
    <div class="panel-header"><h2>Buat Folder</h2></div>
    <div class="panel-body pad">
      <form method="POST" action="/s3/create_folder.php">
        <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
        <input type="hidden" name="prefix" value="<?= htmlspecialchars($prefix) ?>">
        <label for="folder">Nama folder</label>
        <input type="text" name="folder" id="folder" required placeholder="dokumen">
        <button type="submit" class="btn btn-primary">Buat</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-body">
      <?php if (empty($folders) && empty($objects)): ?>
        <div class="empty-state">Folder ini kosong.</div>
      <?php endif; ?>

      <?php foreach ($folders as $f):
        $folderName = rtrim(str_replace($prefix, '', $f['Prefix']), '/');
      ?>
        <div class="rail-row state-idle">
          <div class="identity">
            <div class="name">📁 <a href="/s3/index.php?bucket=<?= urlencode($bucket) ?>&prefix=<?= urlencode($f['Prefix']) ?>"><?= htmlspecialchars($folderName) ?></a></div>
            <div class="meta">folder</div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php foreach ($objects as $obj):
        $fileName = str_replace($prefix, '', $obj['Key']);
        if ($fileName === '') continue;
      ?>
        <div class="rail-row state-run">
          <div class="identity">
            <div class="name">📄 <?= htmlspecialchars($fileName) ?></div>
            <div class="meta"><?= number_format($obj['Size']/1024, 1) ?> KB · <?= $obj['LastModified']->format('d M Y H:i') ?></div>
          </div>
          <div class="row-actions">
            <a class="btn btn-sm" href="/s3/download.php?bucket=<?= urlencode($bucket) ?>&key=<?= urlencode($obj['Key']) ?>">Download</a>
            <form method="POST" action="/s3/delete.php" onsubmit="return confirm('Hapus file ini?');" style="display:inline;">
              <input type="hidden" name="bucket" value="<?= htmlspecialchars($bucket) ?>">
              <input type="hidden" name="key" value="<?= htmlspecialchars($obj['Key']) ?>">
              <input type="hidden" name="prefix" value="<?= htmlspecialchars($prefix) ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

<?php endif; ?>

<style>.open-panel{display:block !important;}</style>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
