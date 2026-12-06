<?php
/**
 * config/discord.php
 * ---------------------------------------------------------------
 * Membaca & menyimpan pengaturan integrasi backend CS:
 *   - webhook_url : Discord Webhook untuk notifikasi ke 4 anggota
 *   - lanyard_ids : 4 Discord User ID untuk cek status online via Lanyard API
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

define('DISCORD_SETTINGS_FILE', __DIR__ . '/discord_settings.json');

/** Mengambil konfigurasi Discord & Lanyard saat ini. */
function get_discord_settings(): array
{
    $defaults = [
        'webhook_url' => '',
        'lanyard_ids' => [],
    ];

    if (!is_file(DISCORD_SETTINGS_FILE)) {
        return $defaults;
    }

    $raw  = (string) file_get_contents(DISCORD_SETTINGS_FILE);
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return $defaults;
    }

    $ids = array_values(array_filter(
        array_map('trim', (array) ($data['lanyard_ids'] ?? [])),
        static fn(string $id): bool => (bool) preg_match('/^\d{17,20}$/', $id)
    ));

    return [
        'webhook_url' => trim((string) ($data['webhook_url'] ?? '')),
        'lanyard_ids' => $ids,
    ];
}

/** Menyimpan konfigurasi Discord & Lanyard ke JSON lokal. */
function save_discord_settings(string $webhookUrl, array $lanyardIds): bool
{
    $cleanIds = array_values(array_filter(
        array_map('trim', $lanyardIds),
        static fn(string $id): bool => (bool) preg_match('/^\d{17,20}$/', $id)
    ));

    $payload = [
        'webhook_url' => trim($webhookUrl),
        'lanyard_ids' => $cleanIds,
    ];

    return file_put_contents(
        DISCORD_SETTINGS_FILE,
        json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    ) !== false;
}
