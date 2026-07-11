<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Aws\S3\S3Client;
use Aws\Ec2\Ec2Client;
use Aws\CloudWatch\CloudWatchClient;

/**
 * === LOCALSTACK MODE ===
 * App ini jalan melawan LocalStack (emulator AWS lokal), bukan akun AWS asli.
 * Tidak ada login/credentials sungguhan — semua request diarahkan ke
 * LOCALSTACK_ENDPOINT dengan dummy key/secret ('test'/'test'), sesuai
 * konvensi LocalStack (kredensial-nya tidak divalidasi sama sekali).
 *
 * Jalankan LocalStack dulu sebelum pakai app ini:
 *   docker compose up -d
 *
 * Kalau suatu saat mau pindah ke AWS asli lagi, tinggal hapus blok
 * 'endpoint' + 'use_path_style_endpoint' di bawah dan pasang credentials asli.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const LOCALSTACK_ENDPOINT = 'http://localhost:4566';
const LOCALSTACK_REGION   = 'us-east-1';

/**
 * Daftar region yang boleh dipilih dari halaman Pengaturan.
 * LocalStack tidak benar-benar membedakan region secara fisik,
 * tapi tetap mempengaruhi endpoint/partisi resource di beberapa layanan.
 */
function availableRegions(): array
{
    return [
        'us-east-1'      => 'US East (N. Virginia)',
        'us-west-2'      => 'US West (Oregon)',
        'eu-west-1'      => 'EU (Ireland)',
        'ap-southeast-1' => 'Asia Pacific (Singapore)',
        'ap-southeast-2' => 'Asia Pacific (Sydney)',
    ];
}

function currentCredentials(): array
{
    return [
        'key'    => 'test',
        'secret' => 'test',
    ];
}

function currentRegion(): string
{
    $region = $_SESSION['region'] ?? LOCALSTACK_REGION;
    return array_key_exists($region, availableRegions()) ? $region : LOCALSTACK_REGION;
}

function setRegion(string $region): bool
{
    if (!array_key_exists($region, availableRegions())) {
        return false;
    }
    $_SESSION['region'] = $region;
    return true;
}

function currentDisplayName(): string
{
    return $_SESSION['username'] ?? 'User';
}

function setDisplayName(string $name): void
{
    $name = trim($name);
    if ($name !== '') {
        $_SESSION['username'] = $name;
    }
}

function getS3Client(): S3Client
{
    return new S3Client([
        'version'                 => 'latest',
        'region'                  => currentRegion(),
        'credentials'             => currentCredentials(),
        'endpoint'                => LOCALSTACK_ENDPOINT,
        'use_path_style_endpoint' => true, // wajib untuk LocalStack
    ]);
}

function getEc2Client(): Ec2Client
{
    return new Ec2Client([
        'version'     => 'latest',
        'region'      => currentRegion(),
        'credentials' => currentCredentials(),
        'endpoint'    => LOCALSTACK_ENDPOINT,
    ]);
}

function getCloudWatchClient(): CloudWatchClient
{
    return new CloudWatchClient([
        'version'     => 'latest',
        'region'      => currentRegion(),
        'credentials' => currentCredentials(),
        'endpoint'    => LOCALSTACK_ENDPOINT,
    ]);
}