<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$id = $_POST['id'] ?? '';
$do = $_POST['do'] ?? '';

$labels = [
    'start'     => 'dijalankan',
    'stop'      => 'dihentikan',
    'reboot'    => 'di-reboot',
    'terminate' => 'diterminate',
];

try {
    $ec2 = getEc2Client();
    switch ($do) {
        case 'start':
            $ec2->startInstances(['InstanceIds' => [$id]]);
            break;
        case 'stop':
            $ec2->stopInstances(['InstanceIds' => [$id]]);
            break;
        case 'reboot':
            $ec2->rebootInstances(['InstanceIds' => [$id]]);
            break;
        case 'terminate':
            $ec2->terminateInstances(['InstanceIds' => [$id]]);
            break;
        default:
            throw new Exception('Aksi tidak dikenal.');
    }
    flash('success', "Instance $id berhasil " . ($labels[$do] ?? 'diproses') . '.');
} catch (AwsException $e) {
    flash('error', 'Aksi gagal: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
} catch (Exception $e) {
    flash('error', $e->getMessage());
}

header('Location: /ec2/index.php');
exit;
