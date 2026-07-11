<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Resize Instance';
$activeNav = 'ec2';

$id = $_GET['id'] ?? $_POST['id'] ?? '';
$error = '';
$ec2 = getEc2Client();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newType = $_POST['instance_type'] ?? '';
    try {
        $ec2->modifyInstanceAttribute([
            'InstanceId'   => $id,
            'InstanceType' => ['Value' => $newType],
        ]);
        flash('success', "Tipe instance $id berhasil diubah menjadi $newType.");
        header('Location: /ec2/index.php');
        exit;
    } catch (AwsException $e) {
        $error = $e->getAwsErrorMessage() ?? $e->getMessage();
    }
}

$instance = null;
try {
    $desc = $ec2->describeInstances(['InstanceIds' => [$id]]);
    $instance = $desc['Reservations'][0]['Instances'][0] ?? null;
} catch (AwsException $e) {
    $error = $error ?: ($e->getAwsErrorMessage() ?? $e->getMessage());
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">EC2 · <?= htmlspecialchars($id) ?></div>
    <h1>Resize Instance</h1>
    <div class="subtitle">Instance harus dalam kondisi <strong>stopped</strong> untuk bisa diubah tipenya.</div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($instance): ?>
  <div class="panel">
    <div class="panel-header">
      <h2>Detail Saat Ini</h2>
      <?php $state = $instance['State']['Name']; ?>
      <span class="badge <?= $state === 'stopped' ? 'state-warn' : 'state-run' ?>"><span class="led"></span><?= $state ?></span>
    </div>
    <div class="panel-body pad">
      <p style="color:var(--text-muted); font-size:13.5px; margin-top:0;">
        Tipe saat ini: <strong style="color:var(--text-primary)"><?= $instance['InstanceType'] ?></strong>
      </p>

      <?php if ($state !== 'stopped'): ?>
        <div class="alert alert-info">Stop instance ini terlebih dahulu sebelum mengubah tipenya.</div>
      <?php else: ?>
        <form method="POST">
          <input type="hidden" name="id" value="<?= htmlspecialchars($id) ?>">
          <label for="instance_type">Tipe Baru</label>
          <select name="instance_type" id="instance_type">
            <?php foreach (['t2.micro','t2.small','t2.medium','t3.micro','t3.small','t3.medium','m5.large','m5.xlarge'] as $t): ?>
              <option value="<?= $t ?>" <?= $t === $instance['InstanceType'] ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary">Ubah Tipe</button>
        </form>
      <?php endif; ?>

      <a class="btn btn-ghost" href="/ec2/index.php">Kembali</a>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
