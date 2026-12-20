<?php
/**
 * api/get_presence.php
 * ---------------------------------------------------------------
 * Mengecek berapa anggota tim yang sedang online menggunakan
 * Lanyard REST API (https://api.lanyard.rest/v1/users/{id})
 * dengan cache file lokal 30 detik.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/discord.php';

header('Content-Type: application/json; charset=utf-8');

$cacheFile = dirname(__DIR__) . '/cache/lanyard_presence.json';
$cacheTtl  = 30; // detik

if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
    $cached = json_decode((string) file_get_contents($cacheFile), true);
    if (is_array($cached)) {
        echo json_encode($cached, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$settings   = get_discord_settings();
$lanyardIds = $settings['lanyard_ids'];

if (empty($lanyardIds)) {
    $fallback = [
        'success'       => true,
        'configured'    => false,
        'online_count'  => 0,
        'total_members' => 4,
        'label'         => '4 Anggota Siap Membantu',
    ];
    echo json_encode($fallback, JSON_UNESCAPED_UNICODE);
    exit;
}

$onlineCount = 0;
foreach ($lanyardIds as $userId) {
    $ch = curl_init('https://api.lanyard.rest/v1/users/' . rawurlencode($userId));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $resp   = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp !== false && $status === 200) {
        $json = json_decode($resp, true);
        $presence = $json['data']['discord_status'] ?? 'offline';
        if (in_array($presence, ['online', 'idle', 'dnd'], true)) {
            $onlineCount++;
        }
    }
}

$total = count($lanyardIds);
$label = $onlineCount > 0
    ? "{$onlineCount} Anggota Online"
    : 'Sedang Offline · Tinggalkan Pesan';

$payload = [
    'success'       => true,
    'configured'    => true,
    'online_count'  => $onlineCount,
    'total_members' => $total,
    'label'         => $label,
];

if (!is_dir(dirname($cacheFile))) {
    mkdir(dirname($cacheFile), 0775, true);
}
file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_UNICODE), LOCK_EX);

echo json_encode($payload, JSON_UNESCAPED_UNICODE);
