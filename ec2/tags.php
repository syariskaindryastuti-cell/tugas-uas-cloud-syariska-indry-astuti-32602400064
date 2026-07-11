<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Kelola Tag';
$activeNav = 'ec2';

$id = $_GET['id'] ?? $_POST['id'] ?? '';
$error = '';
$ec2 = getEc2Client();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add') {
            $key = trim($_POST['key'] ?? '');
            $value = trim($_POST['value'] ?? '');
            if ($key !== '') {
                $ec2->createTags([
                    'Resources' => [$id],
                    'Tags' => [['Key' => $key, 'Value' => $value]],
                ]);
                flash('success', "Tag \"$key\" ditambahkan.");
            }
        } elseif ($action === 'remove') {
            $key = $_POST['key'] ?? '';
            $ec2->deleteTags([
                'Resources' => [$id],
                'Tags' => [['Key' => $key]],
            ]);
            flash('success', "Tag \"$key\" dihapus.");
        }
    } catch (AwsException $e) {
        flash('error', 'Gagal: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
    }
    header('Location: /ec2/tags.php?id=' . urlencode($id));
    exit;
}

$tags = [];
try {
    $desc = $ec2->describeInstances(['InstanceIds' => [$id]]);
    $tags = $desc['Reservations'][0]['Instances'][0]['Tags'] ?? [];
} catch (AwsException $e) {
    $error = $e->getAwsErrorMessage() ?? $e->getMessage();
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">EC2 · <?= htmlspecialchars($id) ?></div>
    <h1>Tag Instance</h1>
    <div class="subtitle">Gunakan tag untuk mengelompokkan dan mengidentifikasi resource.</div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-header"><h2>Tag Saat Ini</h2></div>
  <div class="panel-body pad">
    <?php if (empty($tags)): ?>
      <p style="color:var(--text-dim); font-size:13px;">Belum ada tag.</p>
    <?php else: foreach ($tags as $t): ?>
      <span class="tag-chip">
        <?= htmlspecialchars($t['Key']) ?> = <?= htmlspecialchars($t['Value']) ?>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus tag ini?');">
          <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
          <input type="hidden" name="action" value="remove">
          <input type="hidden" name="key" value="<?= htmlspecialchars($t['Key']) ?>">
          <button type="submit">✕</button>
        </form>
      </span>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Tambah Tag</h2></div>
  <div class="panel-body pad">
    <form method="POST">
      <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
      <input type="hidden" name="action" value="add">
      <div class="form-row">
        <div>
          <label for="key">Key</label>
          <input type="text" name="key" id="key" required placeholder="Environment">
        </div>
        <div>
          <label for="value">Value</label>
          <input type="text" name="value" id="value" placeholder="production">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Tambah Tag</button>
      <a class="btn btn-ghost" href="/ec2/index.php">Kembali</a>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
