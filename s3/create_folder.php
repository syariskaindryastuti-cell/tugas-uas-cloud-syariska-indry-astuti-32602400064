<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$bucket = $_POST['bucket'] ?? '';
$prefix = $_POST['prefix'] ?? '';
$folder = trim($_POST['folder'] ?? '', '/ ');

if ($bucket === '' || $folder === '') {
    flash('error', 'Nama folder wajib diisi.');
    header('Location: /s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($prefix));
    exit;
}

try {
    $s3 = getS3Client();
    $s3->putObject([
        'Bucket' => $bucket,
        'Key'    => $prefix . $folder . '/',
        'Body'   => '',
    ]);
    flash('success', "Folder \"$folder\" berhasil dibuat.");
} catch (AwsException $e) {
    flash('error', 'Gagal membuat folder: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($prefix));
exit;
