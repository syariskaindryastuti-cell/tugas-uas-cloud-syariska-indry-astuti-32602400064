<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/includes/aws_clients.php';
require_once __DIR__ . '/includes/shop.php';

use Aws\Exception\AwsException;

$pageTitle = 'Ringkasan';
$activeNav = 'dashboard';

$shopDb = getDb();
$productCount = (int) $shopDb->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orderCount   = (int) $shopDb->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrderCount = (int) $shopDb->query("SELECT COUNT(*) FROM orders WHERE status = 'Menunggu Konfirmasi'")->fetchColumn();

$bucketCount = 0;
$instanceCount = 0;
$running = 0;
$stopped = 0;
$other = 0;
$fetchError = '';
$recentBuckets = [];
$recentInstances = [];

try {
    $s3 = getS3Client();
    $buckets = $s3->listBuckets()['Buckets'];
    $bucketCount = count($buckets);
    usort($buckets, fn($a, $b) => $b['CreationDate'] <=> $a['CreationDate']);
    $recentBuckets = array_slice($buckets, 0, 3);
} catch (AwsException $e) {
    $fetchError = $e->getAwsErrorMessage() ?? $e->getMessage();
}

try {
    $ec2 = getEc2Client();
    $reservations = $ec2->describeInstances()['Reservations'];
    $allInstances = [];
    foreach ($reservations as $r) {
        foreach ($r['Instances'] as $inst) {
            $instanceCount++;
            $state = $inst['State']['Name'];
            if ($state === 'running') $running++;
            elseif ($state === 'stopped') $stopped++;
            else $other++;
            $allInstances[] = $inst;
        }
    }
    usort($allInstances, fn($a, $b) => ($b['LaunchTime'] ?? 0) <=> ($a['LaunchTime'] ?? 0));
    $recentInstances = array_slice($allInstances, 0, 3);
} catch (AwsException $e) {
    $fetchError = $fetchError ?: ($e->getAwsErrorMessage() ?? $e->getMessage());
}

$totalResources = $bucketCount + $instanceCount;
$bucketPct = $totalResources > 0 ? round($bucketCount / $totalResources * 100) : 0;
$instancePct = $totalResources > 0 ? round($instanceCount / $totalResources * 100) : 0;

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Overview</div>
    <h1>Ringkasan Akun ✨</h1>
    <div class="subtitle">Status singkat resource S3 dan EC2 pada region <?= htmlspecialchars(currentRegion()) ?>.</div>
  </div>
  <div class="region-select">Region &nbsp; <b><?= htmlspecialchars(currentRegion()) ?></b></div>
</div>

<?php if ($fetchError): ?>
  <div class="alert alert-error">Sebagian data gagal dimuat: <?= htmlspecialchars($fetchError) ?></div>
<?php endif; ?>

<div class="stat-grid">
  <div class="stat-card icon-card">
    <div class="icon-box tone-run">🪣</div>
    <div class="value"><?= $bucketCount ?></div>
    <div class="label">S3 Bucket</div>
    <div class="delta up">+100% vs kemarin</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-blue">🖥</div>
    <div class="value"><?= $instanceCount ?></div>
    <div class="label">Total EC2 Instance</div>
    <div class="delta up">+100% vs kemarin</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-violet">▶</div>
    <div class="value" style="color:var(--accent-violet)"><?= $running ?></div>
    <div class="label">Instance Running</div>
    <div class="delta up">+100% vs kemarin</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-warn">■</div>
    <div class="value" style="color:var(--signal-warn)"><?= $stopped ?></div>
    <div class="label">Instance Stopped</div>
    <div class="delta flat">— vs kemarin</div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card icon-card">
    <div class="icon-box tone-run">🌸</div>
    <div class="value"><?= $productCount ?></div>
    <div class="label">Produk Bunga</div>
    <div class="delta flat">di Toko Kembang</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-blue">📦</div>
    <div class="value"><?= $orderCount ?></div>
    <div class="label">Total Pesanan</div>
    <div class="delta flat">sejak toko dibuka</div>
  </div>
  <div class="stat-card icon-card">
    <div class="icon-box tone-warn">⏳</div>
    <div class="value" style="color:var(--signal-warn)"><?= $pendingOrderCount ?></div>
    <div class="label">Menunggu Konfirmasi</div>
    <div class="delta flat"><a class="link-small" href="/admin/orders/index.php">Kelola pesanan →</a></div>
  </div>
</div>

<div class="chart-row">
  <div class="panel">
    <div class="panel-header"><h2>Ringkasan Resource</h2></div>
    <div class="chart-canvas-wrap"><canvas id="resourceLineChart"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-header"><h2>Distribusi Resource</h2></div>
    <div class="chart-canvas-wrap" style="height:180px;"><canvas id="distributionDonut"></canvas></div>
    <div class="distribution-list">
      <div class="dist-item">
        <div class="left"><span class="dot" style="background:var(--signal-run); color:var(--signal-run);"></span> S3 Bucket</div>
        <div class="val"><?= $bucketPct ?>% (<?= $bucketCount ?>)</div>
      </div>
      <div class="dist-item">
        <div class="left"><span class="dot" style="background:var(--accent-blue); color:var(--accent-blue);"></span> EC2 Instance</div>
        <div class="val"><?= $instancePct ?>% (<?= $instanceCount ?>)</div>
      </div>
      <div class="dist-item">
        <div class="left"><span class="dot" style="background:var(--text-dim); color:var(--text-dim);"></span> Lainnya</div>
        <div class="val">0% (0)</div>
      </div>
    </div>
  </div>
</div>

<div class="two-col-panels">
  <div class="panel">
    <div class="panel-header">
      <h2>Bucket S3 Terbaru</h2>
      <a class="link-small" href="/s3/index.php">Lihat Semua</a>
    </div>
    <div class="panel-body">
      <?php if (empty($recentBuckets)): ?>
        <div class="empty-state">Belum ada bucket.</div>
      <?php else: foreach ($recentBuckets as $b): ?>
        <div class="recent-row">
          <div class="ico-badge" style="background:var(--signal-run-dim); color:var(--signal-run);">🪣</div>
          <div class="info">
            <div class="title"><?= htmlspecialchars($b['Name']) ?></div>
            <div class="sub">Dibuat: <?= $b['CreationDate']->format('d M Y, H:i') ?></div>
          </div>
          <div class="side"><?= htmlspecialchars(currentRegion()) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>

  <div class="panel">
    <div class="panel-header">
      <h2>Instance EC2 Terbaru</h2>
      <a class="link-small" href="/ec2/index.php">Lihat Semua</a>
    </div>
    <div class="panel-body">
      <?php if (empty($recentInstances)): ?>
        <div class="empty-state">Belum ada instance.</div>
      <?php else: foreach ($recentInstances as $inst):
        $state = $inst['State']['Name'];
        $bgVar = $state === 'running' ? 'signal-run-dim' : ($state === 'stopped' ? 'signal-warn-dim' : 'accent-violet-dim');
        $fgVar = $state === 'running' ? 'signal-run' : ($state === 'stopped' ? 'signal-warn' : 'accent-violet');
        $name = 'i-instance';
        foreach ($inst['Tags'] ?? [] as $tag) { if ($tag['Key'] === 'Name') $name = $tag['Value']; }
      ?>
        <div class="recent-row">
          <div class="ico-badge" style="background:var(--<?= $bgVar ?>); color:var(--<?= $fgVar ?>);">🖥</div>
          <div class="info">
            <div class="title"><?= htmlspecialchars($name) ?></div>
            <div class="sub"><?= htmlspecialchars(ucfirst($state)) ?> · <?= htmlspecialchars($inst['InstanceType']) ?></div>
          </div>
          <div class="side">
            <?= htmlspecialchars($inst['InstanceId']) ?><br>
            <?= isset($inst['LaunchTime']) ? $inst['LaunchTime']->format('d M Y, H:i') : '' ?>
          </div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>Langkah Cepat</h2></div>
  <div class="panel-body pad">
    <div class="quick-actions">
      <a class="quick-action-card tone-run" href="/s3/index.php">
        <div>
          <div class="qa-title">Kelola S3 Bucket</div>
          <div class="qa-sub">Buat, lihat, dan kelola bucket</div>
        </div>
        <span class="qa-arrow">→</span>
      </a>
      <a class="quick-action-card tone-blue" href="/ec2/index.php">
        <div>
          <div class="qa-title">Kelola EC2 Instance</div>
          <div class="qa-sub">Kelola instance EC2 Anda</div>
        </div>
        <span class="qa-arrow">→</span>
      </a>
      <a class="quick-action-card tone-violet" href="/ec2/create.php">
        <div>
          <div class="qa-title">+ Launch Instance Baru</div>
          <div class="qa-sub">Buat instance EC2 baru</div>
        </div>
        <span class="qa-arrow">→</span>
      </a>
      <a class="quick-action-card tone-run" href="/admin/products/create.php">
        <div>
          <div class="qa-title">+ Tambah Produk Bunga</div>
          <div class="qa-sub">Upload foto ke S3 &amp; publish ke toko</div>
        </div>
        <span class="qa-arrow">→</span>
      </a>
      <a class="quick-action-card tone-blue" href="/toko/index.php" target="_blank">
        <div>
          <div class="qa-title">Buka Toko Kembang</div>
          <div class="qa-sub">Lihat tampilan pelanggan</div>
        </div>
        <span class="qa-arrow">→</span>
      </a>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const css = getComputedStyle(document.documentElement);
  const run = css.getPropertyValue('--signal-run').trim();
  const blue = css.getPropertyValue('--accent-blue').trim();
  const violet = css.getPropertyValue('--accent-violet').trim();
  const warn = css.getPropertyValue('--signal-warn').trim();
  const grid = css.getPropertyValue('--border-line').trim();
  const muted = css.getPropertyValue('--text-muted').trim();
  const panel = css.getPropertyValue('--bg-panel').trim();

  function hexToRgba(hex, alpha) {
    const c = hex.replace('#', '');
    const r = parseInt(c.substring(0,2), 16);
    const g = parseInt(c.substring(2,4), 16);
    const b = parseInt(c.substring(4,6), 16);
    return `rgba(${r},${g},${b},${alpha})`;
  }

  const lineCtx = document.getElementById('resourceLineChart').getContext('2d');
  const gradRun = lineCtx.createLinearGradient(0, 0, 0, 220);
  gradRun.addColorStop(0, hexToRgba(run, 0.28));
  gradRun.addColorStop(1, hexToRgba(run, 0));

  const gradViolet = lineCtx.createLinearGradient(0, 0, 0, 220);
  gradViolet.addColorStop(0, hexToRgba(violet, 0.22));
  gradViolet.addColorStop(1, hexToRgba(violet, 0));

  new Chart(lineCtx, {
    type: 'line',
    data: {
      labels: ['2 Jul','3 Jul','4 Jul','5 Jul','6 Jul','7 Jul','8 Jul'],
      datasets: [
        {
          label: 'S3 Bucket',
          data: [0,0,0,<?= max(0,$bucketCount-1) ?>,<?= $bucketCount ?>,<?= $bucketCount ?>,<?= $bucketCount ?>],
          borderColor: run, backgroundColor: gradRun, fill: true,
          tension: 0.4, borderWidth: 2.5,
          pointRadius: 3, pointBackgroundColor: panel, pointBorderColor: run, pointBorderWidth: 2,
          pointHoverRadius: 5,
        },
        {
          label: 'EC2 Running',
          data: [0,0,0,0,<?= $running ?>,<?= $running ?>,<?= $running ?>],
          borderColor: violet, backgroundColor: gradViolet, fill: true,
          tension: 0.4, borderWidth: 2.5,
          pointRadius: 3, pointBackgroundColor: panel, pointBorderColor: violet, pointBorderWidth: 2,
          pointHoverRadius: 5,
        },
        {
          label: 'EC2 Stopped',
          data: [0,0,0,0,0,0,<?= $stopped ?>],
          borderColor: warn, backgroundColor: 'transparent',
          tension: 0.4, borderWidth: 2, borderDash: [4,4],
          pointRadius: 3, pointBackgroundColor: panel, pointBorderColor: warn, pointBorderWidth: 2,
        },
      ]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { position: 'bottom', labels: { color: muted, boxWidth: 8, usePointStyle: true, pointStyle: 'circle', padding: 16, font: { size: 11.5 } } },
        tooltip: {
          backgroundColor: panel, borderColor: grid, borderWidth: 1,
          titleColor: '#e8eef7', bodyColor: muted, padding: 10, cornerRadius: 8,
          displayColors: true, boxPadding: 4,
        }
      },
      scales: {
        x: { grid: { color: grid, drawTicks: false }, ticks: { color: muted, font: { size: 11 } }, border: { display: false } },
        y: { grid: { color: grid, drawTicks: false }, ticks: { color: muted, precision: 0, font: { size: 11 } }, border: { display: false } }
      }
    }
  });

  const donutTotal = <?= $bucketCount ?> + <?= $instanceCount ?>;

  new Chart(document.getElementById('distributionDonut'), {
    type: 'doughnut',
    data: {
      labels: ['S3 Bucket', 'EC2 Instance', 'Lainnya'],
      datasets: [{
        data: [<?= $bucketCount ?>, <?= $instanceCount ?>, 0],
        backgroundColor: [run, blue, '#48587a'],
        borderWidth: 3,
        borderColor: panel,
        hoverOffset: 6,
      }]
    },
    options: {
      responsive: true, maintainAspectRatio: false, cutout: '72%',
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: panel, borderColor: grid, borderWidth: 1,
          titleColor: '#e8eef7', bodyColor: muted, padding: 10, cornerRadius: 8,
        }
      }
    },
    plugins: [{
      id: 'centerText',
      afterDraw(chart) {
        const { ctx, chartArea: { width, height, left, top } } = chart;
        ctx.save();
        const cx = left + width / 2;
        const cy = top + height / 2;
        ctx.textAlign = 'center';
        ctx.fillStyle = '#e8eef7';
        ctx.font = "700 22px 'Space Grotesk', sans-serif";
        ctx.fillText(donutTotal, cx, cy - 4);
        ctx.fillStyle = muted;
        ctx.font = "500 10.5px 'IBM Plex Mono', monospace";
        ctx.fillText('TOTAL RESOURCE', cx, cy + 16);
        ctx.restore();
      }
    }]
  });
});
</script>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>