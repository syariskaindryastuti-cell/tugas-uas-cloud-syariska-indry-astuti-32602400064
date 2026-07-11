<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'EC2 Instance';
$activeNav = 'ec2';

$instances = [];
$error = '';

try {
    $ec2 = getEc2Client();
    $reservations = $ec2->describeInstances()['Reservations'];
    foreach ($reservations as $r) {
        foreach ($r['Instances'] as $inst) {
            $instances[] = $inst;
        }
    }
} catch (AwsException $e) {
    $error = $e->getAwsErrorMessage() ?? $e->getMessage();
}

function stateClass(string $state): string
{
    switch ($state) {
        case 'running':
            return 'state-run';
        case 'stopped':
        case 'stopping':
            return 'state-warn';
        case 'terminated':
        case 'shutting-down':
            return 'state-danger';
        default:
            return 'state-idle';
    }
}

function nameTag(array $inst): string
{
    foreach ($inst['Tags'] ?? [] as $t) {
        if ($t['Key'] === 'Name') return $t['Value'];
    }
    return '(tanpa nama)';
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">EC2 · Compute</div>
    <h1>Instance</h1>
    <div class="subtitle">Kelola siklus hidup virtual machine Anda.</div>
  </div>
  <a class="btn btn-primary" href="/ec2/create.php">+ Launch Instance</a>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-body">
    <?php if (empty($instances)): ?>
      <div class="empty-state">Belum ada instance EC2 pada region ini.</div>
    <?php else: foreach ($instances as $inst):
      $id = $inst['InstanceId'];
      $state = $inst['State']['Name'];
      $cls = stateClass($state);
    ?>
      <div class="rail-row <?= $cls ?>">
        <div class="identity">
          <div class="name"><?= htmlspecialchars(nameTag($inst)) ?></div>
          <div class="meta"><?= $id ?> · <?= $inst['InstanceType'] ?> · <?= $inst['PublicIpAddress'] ?? 'no public ip' ?></div>
        </div>
        <span class="badge <?= $cls ?>"><span class="led"></span><?= $state ?></span>
        <div class="row-actions">
          <?php if ($state === 'stopped'): ?>
            <form method="POST" action="/ec2/action.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="do" value="start">
              <button type="submit" class="btn btn-sm btn-primary">Start</button>
            </form>
          <?php elseif ($state === 'running'): ?>
            <form method="POST" action="/ec2/action.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="do" value="stop">
              <button type="submit" class="btn btn-sm btn-warn">Stop</button>
            </form>
            <form method="POST" action="/ec2/action.php" style="display:inline;">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="do" value="reboot">
              <button type="submit" class="btn btn-sm">Reboot</button>
            </form>
          <?php endif; ?>
          <a class="btn btn-sm" href="/ec2/monitoring.php?id=<?= $id ?>">Monitoring</a>
          <a class="btn btn-sm" href="/ec2/tags.php?id=<?= $id ?>">Tag</a>
          <a class="btn btn-sm" href="/ec2/resize.php?id=<?= $id ?>">Resize</a>
          <?php if ($state !== 'terminated'): ?>
            <form method="POST" action="/ec2/action.php" onsubmit="return confirm('Terminate instance ini secara permanen?');" style="display:inline;">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="do" value="terminate">
              <button type="submit" class="btn btn-sm btn-danger">Terminate</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
