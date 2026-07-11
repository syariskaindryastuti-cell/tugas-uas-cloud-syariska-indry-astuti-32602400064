<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$pageTitle = 'Launch Instance';
$activeNav = 'ec2';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ami        = trim($_POST['ami'] ?? '');
    $type       = trim($_POST['instance_type'] ?? 't2.micro');
    $keyName    = trim($_POST['key_name'] ?? '');
    $secGroupId = trim($_POST['sg_id'] ?? '');
    $name       = trim($_POST['name'] ?? '');

    if ($ami === '') {
        $error = 'AMI ID wajib diisi.';
    } else {
        try {
            $ec2 = getEc2Client();
            $params = [
                'ImageId'      => $ami,
                'InstanceType' => $type,
                'MinCount'     => 1,
                'MaxCount'     => 1,
            ];
            if ($keyName !== '') $params['KeyName'] = $keyName;
            if ($secGroupId !== '') $params['SecurityGroupIds'] = [$secGroupId];
            if ($name !== '') {
                $params['TagSpecifications'] = [[
                    'ResourceType' => 'instance',
                    'Tags' => [['Key' => 'Name', 'Value' => $name]],
                ]];
            }
            $result = $ec2->runInstances($params);
            $newId = $result['Instances'][0]['InstanceId'];
            flash('success', "Instance baru $newId berhasil di-launch.");
            header('Location: /ec2/index.php');
            exit;
        } catch (AwsException $e) {
            $error = $e->getAwsErrorMessage() ?? $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/layout_header.php';
?>

<div class="page-header">
  <div>
    <div class="eyebrow">EC2 · Compute</div>
    <h1>Launch Instance Baru</h1>
    <div class="subtitle">Tentukan spesifikasi virtual machine yang akan dibuat.</div>
  </div>
</div>

<?php if ($error): ?>
  <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="panel">
  <div class="panel-body pad">
    <form method="POST">
      <label for="name">Nama Instance (tag)</label>
      <input type="text" name="name" id="name" placeholder="web-server-01">

      <label for="ami">AMI ID</label>
      <input type="text" name="ami" id="ami" required placeholder="ami-0xxxxxxxxxxxxxxxx" value="<?= htmlspecialchars($_POST['ami'] ?? '') ?>">

      <div class="form-row">
        <div>
          <label for="instance_type">Instance Type</label>
          <select name="instance_type" id="instance_type">
            <?php foreach (['t2.micro','t2.small','t2.medium','t3.micro','t3.small','t3.medium','m5.large'] as $t): ?>
              <option value="<?= $t ?>"><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label for="key_name">Key Pair Name (opsional)</label>
          <input type="text" name="key_name" id="key_name" placeholder="my-keypair">
        </div>
      </div>

      <label for="sg_id">Security Group ID (opsional)</label>
      <input type="text" name="sg_id" id="sg_id" placeholder="sg-0xxxxxxxxxxxxxxxx">

      <button type="submit" class="btn btn-primary">Launch Instance</button>
      <a class="btn btn-ghost" href="/ec2/index.php">Batal</a>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/layout_footer.php'; ?>
