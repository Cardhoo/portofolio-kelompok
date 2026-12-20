<?php
/**
 * api/get_github.php
 * ---------------------------------------------------------------
 * Mengambil data publik GitHub lewat cURL, dengan cache file JSON
 * di folder /cache (durasi 1 jam) agar tidak kena rate limit.
 *
 * Data yang dikembalikan:
 *   - profil  : nama, bio, public_repos, followers, avatar
 *   - aktivitas terakhir (public event), untuk menghitung "Aktif x hari lalu"
 *   - repo populer (3 teratas berdasarkan stars)
 *
 * Keamanan:
 *   - username hanya boleh huruf, angka, tanda hubung
 *   - response selalu JSON
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

// Username GitHub: huruf, angka, tanda hubung (sesuai aturan GitHub)
$username = $_GET['username'] ?? '';
if (!is_string($username) || !preg_match('/^[a-zA-Z0-9-]{1,39}$/', $username)) {
    http_response_code(400);
    echo json_encode(['error' => 'Username GitHub tidak valid.']);
    exit;
}

define('CACHE_DIR', dirname(__DIR__) . '/cache');
define('CACHE_TTL', 3600); // 1 jam

$cacheFile = CACHE_DIR . '/github_' . strtolower($username) . '.json';

/**
 * Ambil URL dengan cURL + header User-Agent (wajib oleh GitHub API).
 * Mengembalikan array hasil decode JSON, atau null jika gagal.
 */
function fetch_json(string $url): ?array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/vnd.github+json',
            'User-Agent: PortofolioTim-App',
        ],
    ]);

    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // curl_close() tidak lagi diperlukan sejak PHP 8.0 (dan deprecated di 8.5).
    unset($ch);

    if ($response === false || $status !== 200) {
        return null;
    }

    $data = json_decode($response, true);
    return is_array($data) ? $data : null;
}

// ---------- 1. Cek cache ----------
if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TTL) {
    $cached = json_decode((string) file_get_contents($cacheFile), true);
    if (is_array($cached)) {
        $cached['cached'] = true;
        echo json_encode($cached, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ---------- 2. Ambil data dari GitHub ----------
$profile = fetch_json('https://api.github.com/users/' . rawurlencode($username));

if ($profile === null) {
    // Jika pernah ada cache lama, pakai itu sebagai fallback
    if (is_file($cacheFile)) {
        $stale = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($stale)) {
            $stale['cached'] = true;
            $stale['stale']  = true;
            echo json_encode($stale, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
      http_response_code(502);
    echo json_encode(['error' => 'Gagal mengambil data dari GitHub. Pastikan username benar dan koneksi internet aktif.']);
    exit;
}

$events = fetch_json('https://api.github.com/users/' . rawurlencode($username) . '/events/public?per_page=1') ?? [];
$repos  = fetch_json('https://api.github.com/users/' . rawurlencode($username) . '/repos?per_page=100&sort=updated') ?? [];

// Hitung aktivitas terakhir dari event publik terbaru
$lastActivity = null;
if (!empty($events[0]['created_at'])) {
    $lastActivity = $events[0]['created_at'];
}

// Ambil 3 repo dengan bintang terbanyak
usort($repos, static fn(array $a, array $b): int => ($b['stargazers_count'] ?? 0) <=> ($a['stargazers_count'] ?? 0));

$topRepos = array_map(static fn(array $r): array => [
    'name'        => $r['name'] ?? '',
    'description' => $r['description'] ?? '',
    'html_url'    => $r['html_url'] ?? '',
    'language'    => $r['language'] ?? '',
    'stars'       => $r['stargazers_count'] ?? 0,
], array_slice($repos, 0, 3));

$payload = [
    'success' => true,
    'cached'  => false,
    'profile' => [
        'login'        => $profile['login'] ?? $username,
        'name'         => $profile['name'] ?? ($profile['login'] ?? $username),
        'bio'          => $profile['bio'] ?? '',
        'avatar_url'   => $profile['avatar_url'] ?? '',
        'html_url'     => $profile['html_url'] ?? ('https://github.com/' . $username),
        'public_repos' => $profile['public_repos'] ?? 0,
        'followers'    => $profile['followers'] ?? 0,
        'following'    => $profile['following'] ?? 0,
        'created_at'   => $profile['created_at'] ?? null,
    ],
    'last_activity_at' => $lastActivity,
    'repos'            => $topRepos,
    'chart_url'        => 'https://ghchart.rshah.org/0F766E/' . $username,
];

// ---------- 3. Simpan ke cache ----------
if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0775, true);
}
file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);

echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
