<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$name = trim($_POST['name'] ?? '');

if ($name === '') {
    flash('error', 'Nama bucket wajib diisi.');
    header('Location: /s3/index.php');
    exit;
}

try {
    $s3 = getS3Client();
    $params = ['Bucket' => $name];
    // LocationConstraint is required for any region other than us-east-1
    if (currentRegion() !== 'us-east-1') {
        $params['CreateBucketConfiguration'] = ['LocationConstraint' => currentRegion()];
    }
    $s3->createBucket($params);
    $s3->waitUntil('BucketExists', ['Bucket' => $name]);
    flash('success', "Bucket \"$name\" berhasil dibuat.");
} catch (AwsException $e) {
    flash('error', 'Gagal membuat bucket: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /s3/index.php');
exit;
