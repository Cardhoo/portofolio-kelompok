<?php
/**
 * admin/auth_check.php
 * ---------------------------------------------------------------
 * Penjaga akses Admin Panel + helper CSRF & Flash Message.
 * Wajib di-include di setiap halaman admin (kecuali login.php).
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

// Cek apakah admin sudah login
if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

/** Hasilkan atau ambil CSRF token sesi saat ini. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Input hidden CSRF untuk ditempel di dalam <form>. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validasi CSRF token pada request POST. Hentikan jika tidak cocok. */
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Permintaan ditolak: CSRF token tidak valid. Silakan muat ulang halaman.');
    }
}

/** Simpan pesan notifikasi sementara di session. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Ambil dan hapus pesan notifikasi dari session. */
function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}
