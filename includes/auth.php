<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * No-op sekarang. App berjalan melawan LocalStack dengan dummy credentials
 * (lihat includes/aws_clients.php), jadi tidak ada konsep login/session
 * AWS key lagi. Fungsi ini dipertahankan (kosong) supaya pemanggilan
 * requireLogin() di halaman lain tidak perlu dihapus satu-satu.
 */
function requireLogin(): void
{
    // sengaja dikosongkan — lihat catatan di atas
}

function flash(string $key, ?string $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}
