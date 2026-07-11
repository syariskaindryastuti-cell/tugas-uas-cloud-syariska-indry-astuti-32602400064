<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'CloudWatch';
$activeNav = 'cloudwatch';

$instances = [];
$metricsError = '';
$alarms = [];
$alarmsError = '';

try {
    $ec2 = getEc2Client();
    $reservations = $ec2->describeInstances()['Reservations'];
    foreach ($reservations as $r) {
        foreach ($r['Instances'] as $inst) {
            $name = 'i-instance';
            foreach ($inst['Tags'] ?? [] as $tag) {
                if ($tag['Key'] === 'Name') $name = $tag['Value'];
            }
            $instances[] = [
                'id'    => $inst['InstanceId'],
                'name'  => $name,
                'state' => $inst['State']['Name'],
            ];
        }
    }
} catch (AwsException $e) {
    $metricsError = $e->getAwsErrorMessage() ?? $e->getMessage();
}

$cw = getCloudWatchClient();

// Ambil metrik CPUUtilization 1 jam terakhir per instance
$metricSeries = [];
if (empty($metricsError)) {
    foreach ($instances as $inst) {
        try {
            $result = $cw->getMetricStatistics([
                'Namespace'  => 'AWS/EC2',
                'MetricName' => 'CPUUtilization',
                'Dimensions' => [
                    ['Name' => 'InstanceId', 'Value' => $inst['id']],
                ],
                'StartTime'  => (new DateTime('-1 hour'))->format(DateTime::ATOM),
                'EndTime'    => (new DateTime())->format(DateTime::ATOM),
                'Period'     => 600,
                'Statistics' => ['Average'],
            ]);
            $points = $result['Datapoints'] ?? [];
            usort($points, fn($a, $b) => $a['Timestamp'] <=> $b['Timestamp']);
            $metricSeries[$inst['id']] = $points;
        } catch (AwsException $e) {
            $metricSeries[$inst['id']] = [];
        }
    }
}

// Ambil daftar CloudWatch Alarms sebagai "log events"
try {
    $alarmResult = $cw->describeAlarms();
    $alarms = $alarmResult['MetricAlarms'] ?? [];
} catch (AwsException $e) {
    $alarmsError = $e->getAwsErrorMessage() ?? $e->getMessage();
}

include __DIR__ . '/includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">Monitoring</div>
    <h1>CloudWatch</h1>
    <div class="subtitle">Metrik dan alarm dari resource EC2 pada region <?= htmlspecialchars(currentRegion()) ?>.</div>
  </div>
</div>

<?php if ($metricsError): ?>
  <div class="alert alert-error">Gagal memuat daftar instance: <?= htmlspecialchars($metricsError) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-header"><h2>Metrik CPU Utilization (1 Jam Terakhir)</h2></div>
  <div class="panel-body">
    <?php if (empty($instances)): ?>
      <div class="empty-state">Belum ada instance EC2 untuk dipantau.</div>
    <?php else: foreach ($instances as $inst):
      $points = $metricSeries[$inst['id']] ?? [];
      $tone = $inst['state'] === 'running' ? 'state-run' : ($inst['state'] === 'stopped' ? 'state-warn' : 'state-idle');
    ?>
      <div class="rail-row <?= $tone ?>">
        <div class="identity">
          <div class="name"><?= htmlspecialchars($inst['name']) ?></div>
          <div class="meta"><?= htmlspecialchars($inst['id']) ?> · <?= htmlspecialchars(ucfirst($inst['state'])) ?></div>
        </div>

        <div style="flex:1.4; min-width:220px;">
          <?php if (empty($points)): ?>
            <div class="empty-state" style="padding:8px 0; text-align:left; font-size:12px;">
              Belum ada data metrik (LocalStack tidak menghasilkan metrik CPU otomatis tanpa beban nyata).
            </div>
          <?php else: ?>
            <div class="metric-bars">
              <?php foreach ($points as $p):
                $val = round($p['Average'], 1);
                $height = max(2, min(100, $val));
              ?>
                <div class="bar" style="height:<?= $height ?>%;" title="<?= htmlspecialchars($p['Timestamp']->format('H:i')) ?> — <?= $val ?>%"></div>
              <?php endforeach; ?>
            </div>
            <div class="metric-axis">
              <span><?= htmlspecialchars($points[0]['Timestamp']->format('H:i')) ?></span>
              <span><?= htmlspecialchars(end($points)['Timestamp']->format('H:i')) ?></span>
            </div>
          <?php endif; ?>
        </div>

        <div class="badge <?= $tone ?>"><span class="led"></span> <?= htmlspecialchars(ucfirst($inst['state'])) ?></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2>CloudWatch Alarms</h2></div>
  <div class="panel-body">
    <?php if ($alarmsError): ?>
      <div class="alert alert-error" style="margin:18px;">Gagal memuat alarms: <?= htmlspecialchars($alarmsError) ?></div>
    <?php elseif (empty($alarms)): ?>
      <div class="empty-state">Belum ada CloudWatch Alarm yang dikonfigurasi.</div>
    <?php else: ?>
      <table class="plain">
        <tr>
          <th>Nama Alarm</th>
          <th>Metrik</th>
          <th>Status</th>
          <th>Kondisi</th>
        </tr>
        <?php foreach ($alarms as $alarm):
          $state = $alarm['StateValue'] ?? 'INSUFFICIENT_DATA';
          $badgeTone = $state === 'ALARM' ? 'state-danger' : ($state === 'OK' ? 'state-run' : 'state-idle');
        ?>
          <tr>
            <td><?= htmlspecialchars($alarm['AlarmName'] ?? '-') ?></td>
            <td><?= htmlspecialchars($alarm['MetricName'] ?? '-') ?></td>
            <td><span class="badge <?= $badgeTone ?>"><span class="led"></span> <?= htmlspecialchars($state) ?></span></td>
            <td><?= htmlspecialchars(($alarm['ComparisonOperator'] ?? '') . ' ' . ($alarm['Threshold'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_footer.php'; ?>