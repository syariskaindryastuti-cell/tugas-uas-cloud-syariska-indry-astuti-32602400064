<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$bucket = $_POST['bucket'] ?? '';
$prefix = $_POST['prefix'] ?? '';

if ($bucket === '' || empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Upload gagal: file tidak valid.');
    header('Location: /s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($prefix));
    exit;
}

$fileTmpPath = $_FILES['file']['tmp_name'];
$fileName    = basename($_FILES['file']['name']);
$key         = $prefix . $fileName;

try {
    $s3 = getS3Client();
    $s3->putObject([
        'Bucket'     => $bucket,
        'Key'        => $key,
        'SourceFile' => $fileTmpPath,
    ]);
    flash('success', "File \"$fileName\" berhasil diupload.");
} catch (AwsException $e) {
    flash('error', 'Upload gagal: ' . ($e->getAwsErrorMessage() ?? $e->getMessage()));
}

header('Location: /s3/index.php?bucket=' . urlencode($bucket) . '&prefix=' . urlencode($prefix));
exit;
