<?php
require_once __DIR__ . '/../includes/shop.php';

use Aws\Exception\AwsException;

$key = $_GET['key'] ?? '';

if ($key === '') {
    http_response_code(404);
    exit;
}

try {
    $s3 = getS3Client();
    $result = $s3->getObject([
        'Bucket' => FLOWER_BUCKET,
        'Key'    => $key,
    ]);

    header('Content-Type: ' . ($result['ContentType'] ?? 'image/jpeg'));
    header('Cache-Control: public, max-age=3600');
    echo $result['Body'];
} catch (AwsException $e) {
    // Fallback: placeholder SVG kalau file tidak ditemukan di S3
    header('Content-Type: image/svg+xml');
    header('Cache-Control: no-store');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400">'
       . '<rect width="100%" height="100%" fill="#fbe7ef"/>'
       . '<text x="50%" y="50%" font-size="64" text-anchor="middle" dominant-baseline="middle">🌸</text>'
       . '</svg>';
}
