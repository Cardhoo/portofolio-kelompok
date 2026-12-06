<?php
/**
 * config/database.php
 * ---------------------------------------------------------------
 * Koneksi database (PDO) + beberapa helper dasar yang dipakai
 * di seluruh aplikasi (publik maupun admin panel).
 *
 * Dibuat sederhana agar mudah dijelaskan saat presentasi:
 *   1. Konstanta kredensial database.
 *   2. db()      -> satu koneksi PDO yang dipakai berulang (singleton).
 *   3. base_url()-> pembangun URL absolut, aman dipakai dari
 *                   halaman publik (/) maupun admin (/admin/).
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

// ---------------- Konfigurasi database ----------------
const DB_HOST    = '127.0.0.1';
const DB_PORT    = '3306';
const DB_NAME    = 'portofolio_tim';
const DB_USER    = 'root';
const DB_PASS    = '';          // Laragon default: tanpa password
const DB_CHARSET = 'utf8mb4';

/**
 * Mengembalikan koneksi PDO. Koneksi hanya dibuat sekali per request
 * (pola singleton sederhana memakai variabel static).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    $options = [
        // Error dilempar sebagai exception agar mudah dilacak.
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        // Hasil query berupa array asosiatif.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Matikan emulasi agar prepared statement benar-benar diproses MySQL.
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Pesan ramah untuk pengguna, detail hanya untuk pengembang.
        http_response_code(500);
        exit('Koneksi database gagal. Pastikan MySQL Laragon berjalan dan database '
            . DB_NAME . ' sudah diimpor dari database.sql. Detail: ' . $e->getMessage());
    }

    return $pdo;
}

/**
 * Membangun URL absolut berdasarkan lokasi folder proyek.
 * Contoh: base_url('uploads/raka.jpg')
 *      -> http://localhost/WEB_PROGRAMMING/portofolio-tim/uploads/raka.jpg
 */
function base_url(string $path = ''): string
{
    // Folder root proyek = folder induk dari /config
    $projectRoot = str_replace('\\', '/', dirname(__DIR__));
    $documentRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));

    // Ambil bagian path setelah document root, contoh: /WEB_PROGRAMMING/portofolio-tim
    $basePath = str_starts_with($projectRoot, $documentRoot)
        ? substr($projectRoot, strlen($documentRoot))
        : '';

    return rtrim($basePath, '/') . '/' . ltrim($path, '/');
}
