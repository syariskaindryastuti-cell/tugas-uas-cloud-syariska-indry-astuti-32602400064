<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Health Check';
$activeNav = 'health';

$isHealthy = false;
$statusMessage = '';
$localstackEndpoint = defined('LOCALSTACK_ENDPOINT') ? LOCALSTACK_ENDPOINT : 'http://localhost:4566';

try {
    $s3 = getS3Client();
    $s3->listBuckets();
    $isHealthy = true;
    $statusMessage = 'LocalStack merespons dengan normal.';
} catch (AwsException $e) {
    $isHealthy = false;
    $statusMessage = $e->getAwsErrorMessage() ?? $e->getMessage();
} catch (\Exception $e) {
    $isHealthy = false;
    $statusMessage = $e->getMessage();
}

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Diagnostics</div>
    <h1>Health Check</h1>
    <div class="subtitle">Status koneksi ke endpoint LocalStack.</div>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Status Layanan</h2></div>
  <div class="panel-body pad">
    <div class="recent-row" style="padding:14px 0;">
      <div class="ico-badge" style="background:<?= $isHealthy ? 'var(--signal-run-dim)' : 'var(--signal-danger-dim)' ?>; color:<?= $isHealthy ? 'var(--signal-run)' : 'var(--signal-danger)' ?>;">
        <?= $isHealthy ? '✓' : '✕' ?>
      </div>
      <div class="info">
        <div class="title">LocalStack</div>
        <div class="sub">Endpoint: <?= htmlspecialchars($localstackEndpoint) ?></div>
      </div>
      <div class="side">
        <span class="badge <?= $isHealthy ? 'state-run' : 'state-danger' ?>">
          <span class="led"></span> <?= $isHealthy ? 'Healthy' : 'Error' ?>
        </span>
      </div>
    </div>
    <?php if (!$isHealthy): ?>
      <div class="alert alert-error" style="margin-top:14px;">
        <?= htmlspecialchars($statusMessage) ?>
      </div>
    <?php else: ?>
      <div class="alert alert-success" style="margin-top:14px;">
        <?= htmlspecialchars($statusMessage) ?>
      </div>
    <?php endif; ?>
    <a class="btn btn-primary" href="/healthcheck.php" style="margin-top:6px; display:inline-block;">↻ Cek Ulang</a>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>