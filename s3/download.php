<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
require_once __DIR__ . '/../includes/aws_clients.php';

use Aws\Exception\AwsException;

$bucket = $_GET['bucket'] ?? '';
$key    = $_GET['key'] ?? '';

if ($bucket === '' || $key === '') {
    http_response_code(400);
    exit('Parameter tidak lengkap.');
}

try {
    $s3 = getS3Client();
    $result = $s3->getObject(['Bucket' => $bucket, 'Key' => $key]);

    header('Content-Type: ' . ($result['ContentType'] ?? 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . basename($key) . '"');
    header('Content-Length: ' . $result['ContentLength']);
    echo $result['Body'];
} catch (AwsException $e) {
    http_response_code(500);
    echo 'Gagal mengunduh file: ' . htmlspecialchars($e->getAwsErrorMessage() ?? $e->getMessage());
}
exit;
