<?php
/**
 * api/cs_chat.php
 * ---------------------------------------------------------------
 * Endpoint Live Chat 2-arah antara pengunjung dan tim:
 *   - GET  ?token=... : ambil riwayat percakapan sesi pengunjung
 *   - POST            : simpan pesan pengunjung ke MySQL (cs_messages)
 *                       dan kirim notifikasi ke Discord Webhook (jika ada)
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/discord.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $token = trim((string) ($_GET['token'] ?? ''));
    if (!preg_match('/^[a-f0-9]{24,64}$/', $token)) {
        echo json_encode(['success' => true, 'messages' => []]);
        exit;
    }

    $stmt = $pdo->prepare(
        'SELECT id, sender, sender_name, message, created_at
           FROM cs_messages
          WHERE session_token = :token
          ORDER BY id ASC
          LIMIT 100'
    );
    $stmt->execute([':token' => $token]);

    echo json_encode([
        'success'  => true,
        'messages' => $stmt->fetchAll(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Metode tidak diizinkan.']);
    exit;
}

// Anti-spam ringan: jeda 3 detik antar pesan live chat
$lastSent = (int) ($_SESSION['cs_last_msg'] ?? 0);
if (time() - $lastSent < 3) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Terlalu cepat, tunggu sebentar.']);
    exit;
}

$raw  = (string) file_get_contents('php://input');
$body = json_decode($raw, true);
if (!is_array($body)) {
    $body = $_POST;
}

$token   = trim((string) ($body['token'] ?? ''));
$name    = trim((string) ($body['name'] ?? ''));
$contact = trim((string) ($body['contact'] ?? ''));
$topic   = trim((string) ($body['topic'] ?? 'Pertanyaan Umum'));
$message = trim((string) ($body['message'] ?? ''));

if (!preg_match('/^[a-f0-9]{24,64}$/', $token)) {
    $token = bin2hex(random_bytes(16));
}

$allowedTopics = ['Kolaborasi Project', 'Jasa Pembuatan Web', 'Pertanyaan Umum'];
if (!in_array($topic, $allowedTopics, true)) {
    $topic = 'Pertanyaan Umum';
}

if ($name === '' || $contact === '' || $message === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Nama, WhatsApp/Email, dan pesan wajib diisi.']);
    exit;
}

if (mb_strlen($name) > 80 || mb_strlen($contact) > 120 || mb_strlen($message) > 1000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Teks melebihi batas karakter.']);
    exit;
}

$ins = $pdo->prepare(
    'INSERT INTO cs_messages (session_token, visitor_name, visitor_contact, topic, sender, sender_name, message)
     VALUES (:token, :vname, :vcontact, :topic, :sender, :sname, :msg)'
);
$ins->execute([
    ':token'    => $token,
    ':vname'    => $name,
    ':vcontact' => $contact,
    ':topic'    => $topic,
    ':sender'   => 'visitor',
    ':sname'    => $name,
    ':msg'      => $message,
]);

$_SESSION['cs_last_msg'] = time();

// Teruskan notifikasi ke channel tim (di balik layar) jika Webhook terpasang
$settings   = get_discord_settings();
$webhookUrl = $settings['webhook_url'];
if ($webhookUrl !== '' && valid_url($webhookUrl)) {
    $embed = [
        'username' => 'Confused man Live Chat',
        'embeds'   => [
            [
                'title'       => 'Pesan Live Chat Baru',
                'color'       => 1013358,
                'description' => $message,
                'fields'      => [
                    ['name' => 'Pengirim', 'value' => $name,    'inline' => true],
                    ['name' => 'Kontak',   'value' => $contact, 'inline' => true],
                    ['name' => 'Topik',    'value' => $topic,   'inline' => true],
                ],
                'footer'      => ['text' => 'Balas lewat Admin Panel -> Live Chat CS'],
                'timestamp'   => date('c'),
            ],
        ],
    ];
    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($embed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    curl_exec($ch);
    curl_close($ch);
}

$stmt = $pdo->prepare(
    'SELECT id, sender, sender_name, message, created_at
       FROM cs_messages
      WHERE session_token = :token
      ORDER BY id ASC
      LIMIT 100'
);
$stmt->execute([':token' => $token]);

echo json_encode([
    'success'  => true,
    'token'    => $token,
    'messages' => $stmt->fetchAll(),
], JSON_UNESCAPED_UNICODE);
