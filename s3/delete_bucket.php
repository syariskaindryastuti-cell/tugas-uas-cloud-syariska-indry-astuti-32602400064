<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$name = $_POST['name'] ?? '';

try {
    $s3 = getS3Client();
    $s3->deleteBucket(['Bucket' => $name]);
    flash('success', "Bucket \"$name\" berhasil dihapus.");
} catch (AwsException $e) {
    $msg = $e->getAwsErrorMessage() ?? $e->getMessage();
    if ($e->getAwsErrorCode() === 'BucketNotEmpty') {
        $msg = 'Bucket tidak kosong. Hapus semua file di dalamnya terlebih dahulu.';
    }
    flash('error', 'Gagal menghapus bucket: ' . $msg);
}

header('Location: /s3/index.php');
exit;
