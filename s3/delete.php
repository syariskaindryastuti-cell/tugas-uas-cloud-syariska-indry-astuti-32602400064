<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$bucket = $_POST['bucket'] ?? '';
$key    = $_POST['key'] ?? '';
$prefix = $_POST['prefix'] ?? '';

try {
    $s3 = getS3Client();
    $s3->deleteObject(['Bucket' => $bucket, 'Key' => $key]);
    flash('success', 'File berhasil dihapus.');
} catch (AwsException $e) {
    flash('error', 'Gagal menghapus file: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($prefix));
exit;
