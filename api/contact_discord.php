<?php
/**
 * api/contact_discord.php
 * ---------------------------------------------------------------
 * Endpoint POST untuk widget CS pojok kanan bawah:
 *   1. Memvalidasi input (nama, kontak, topik, pesan).
 *   2. Membatasi spam sederhana via session (jeda 15 detik).
 *   3. Mengirim pesan terformat (Discord Embed) lewat PHP cURL ke
 *      Webhook channel Discord tim agar ke-4 anggota bisa merespons.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/discord.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

// Anti-spam sederhana: jeda 15 detik antar kiriman per sesi
$lastSent = (int) ($_SESSION['cs_last_sent'] ?? 0);
if (time() - $lastSent < 15) {
    $wait = 15 - (time() - $lastSent);
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'error'   => "Tunggu {$wait} detik sebelum mengirim pesan berikutnya.",
    ]);
    exit;
}

$raw  = (string) file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    $body = $_POST;
}

$name    = trim((string) ($body['name'] ?? ''));
$contact = trim((string) ($body['contact'] ?? ''));
$topic   = trim((string) ($body['topic'] ?? 'Kolaborasi Project'));
$message = trim((string) ($body['message'] ?? ''));

$allowedTopics = ['Kolaborasi Project', 'Jasa Pembuatan Web', 'Pertanyaan Umum'];
if (!in_array($topic, $allowedTopics, true)) {
    $topic = 'Pertanyaan Umum';
}

if ($name === '' || $contact === '' || $message === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Nama, kontak, dan pesan wajib diisi.']);
    exit;
}

if (mb_strlen($name) > 80 || mb_strlen($contact) > 120 || mb_strlen($message) > 1000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Teks terlalu panjang.']);
    exit;
}

$settings   = get_discord_settings();
$webhookUrl = $settings['webhook_url'];

// Simpan arsip lokal di cache/discord_inquiries.json sebagai catatan cadangan
$logFile = dirname(__DIR__) . '/cache/discord_inquiries.json';
$logs    = is_file($logFile) ? (json_decode((string) file_get_contents($logFile), true) ?: []) : [];
$logs[]  = [
    'time'    => date('c'),
    'name'    => $name,
    'contact' => $contact,
    'topic'   => $topic,
    'message' => $message,
];
if (!is_dir(dirname($logFile))) {
    mkdir(dirname($logFile), 0775, true);
}
file_put_contents($logFile, json_encode(array_slice($logs, -50), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

if ($webhookUrl === '' || !valid_url($webhookUrl)) {
    $_SESSION['cs_last_sent'] = time();
    echo json_encode([
        'success' => true,
        'mode'    => 'local_only',
        'message' => 'Pesan tercatat! (Webhook Discord belum dipasang di Admin Panel, silakan atur di /admin/manage_discord.php.)',
    ]);
    exit;
}

$discordPayload = [
    'username' => 'Confused man CS',
    'embeds'   => [
        [
            'title'       => 'Pesan Baru dari Website Portofolio',
            'color'       => 1013358, // #0F766E (Deep Emerald)
            'description' => $message,
            'fields'      => [
                ['name' => 'Pengirim', 'value' => $name,    'inline' => true],
                ['name' => 'Kontak',   'value' => $contact, 'inline' => true],
                ['name' => 'Topik',    'value' => $topic,   'inline' => true],
            ],
            'footer'      => ['text' => 'Confused man · CS Widget'],
            'timestamp'   => date('c'),
        ],
    ],
];

$ch = curl_init($webhookUrl);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode($discordPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
]);

$resp   = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp === false || $status < 200 || $status >= 300) {
    http_response_code(502);
    echo json_encode([
        'success' => false,
        'error'   => 'Gagal meneruskan pesan ke Discord. Periksa Webhook URL di Admin Panel.',
    ]);
    exit;
}

$_SESSION['cs_last_sent'] = time();
echo json_encode([
    'success' => true,
    'mode'    => 'discord',
    'message' => 'Pesan berhasil dikirim ke Discord tim! Kami akan segera menghubungi Anda.',
]);
