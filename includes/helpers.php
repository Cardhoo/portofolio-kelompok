<?php
/**
 * includes/helpers.php
 * ---------------------------------------------------------------
 * Helper kecil yang dipakai di halaman publik maupun admin:
 *   e()              : escape output (anti XSS, wajib!)
 *   valid_url()      : validasi URL http/https (anti javascript:)
 *   format_tanggal() : format tanggal Indonesia (5 Sep 2024)
 *   badge_class()    : warna badge sesuai tipe link (Web/GitHub/Tools)
 *   status_class()   : warna badge status anggota
 *   initials()       : monogram nama (mis. "Raka Pradipta" -> RP)
 *   person_name()    : kapitalisasi nama konsisten ("RICKY Ganteng" -> "Ricky Ganteng")
 *   job_desc_points(): pecah job desc per baris menjadi daftar poin
 *   upload_image()   : validasi + simpan gambar upload
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

/** Escape semua output HTML. Selalu pakai fungsi ini saat mencetak data. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Validasi URL: harus valid dan hanya skema http/https (blokir javascript: dll). */
function valid_url(?string $url): bool
{
    if ($url === null || $url === '') {
        return false;
    }
    $trimmed = trim($url);
    if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
        return false;
    }
    $scheme = parse_url($trimmed, PHP_URL_SCHEME);
    return in_array($scheme, ['http', 'https'], true);
}

/** Format tanggal Indonesia: 2024-09-05 -> 5 Sep 2024 */
function format_tanggal(?string $date): string
{
    if (!$date) return '';
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($date);
    if ($ts === false) return e($date);
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Warna Tailwind untuk badge tipe link project. */
function badge_class(string $type): string
{
    return match ($type) {
        'Web'    => 'bg-teal-700/10 text-teal-800 border-teal-700/20',
        'GitHub' => 'bg-zinc-900/5 text-zinc-800 border-zinc-900/15',
        'Tools'  => 'bg-amber-700/10 text-amber-800 border-amber-700/20',
        default  => 'bg-zinc-900/5 text-zinc-700 border-zinc-300',
    };
}

/** Warna Tailwind untuk badge status anggota. */
function status_class(string $status): string
{
    return match ($status) {
        'Mahasiswa' => 'bg-teal-700/10 text-teal-800 border-teal-700/20',
        'Bekerja'   => 'bg-emerald-700/10 text-emerald-800 border-emerald-700/20',
        'Freelance' => 'bg-amber-700/10 text-amber-800 border-amber-700/20',
        default     => 'bg-zinc-900/5 text-zinc-700 border-zinc-300',
    };
}

/** Monogram dari nama: "Raka Pradipta" -> "RP" */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = mb_substr($parts[0] ?? '', 0, 1);
    $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($first . $last);
}

/**
 * Nama orang dengan kapitalisasi konsisten: huruf awal tiap kata kapital,
 * sisanya non-kapital. "RICKY Ganteng" -> "Ricky Ganteng".
 */
function person_name(?string $name): string
{
    $clean = trim(preg_replace('/\s+/u', ' ', (string) $name) ?? '');
    if ($clean === '') {
        return '';
    }
    $titled = mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');
    // Jaga kapital setelah apostrof: "O'brien" -> "O'Brien"
    return preg_replace_callback("/['’]([a-z])/u", static fn(array $m): string => $m[0][0] . mb_strtoupper($m[1], 'UTF-8'), $titled) ?? $titled;
}

/** Kata pertama dari nama yang sudah dinormalkan: "Ricky Ganteng" -> "Ricky" */
function person_first_name(?string $name): string
{
    $clean = person_name($name);
    return $clean === '' ? '' : explode(' ', $clean)[0];
}

/**
 * Pecah job desc (satu baris satu poin) menjadi array poin yang tidak kosong.
 */
function job_desc_points(?string $text): array
{
    $lines = preg_split('/\r\n|\r|\n/', (string) $text) ?: [];
    $points = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $points[] = $line;
        }
    }
    return $points;
}

/**
 * Mengembalikan URL logo resmi platform/tool (Simple Icons / Devicon CDN)
 * berdasarkan nama tool. Mengembalikan null jika belum terdaftar.
 */
function tool_icon_url(string $name): ?string
{
    $key = strtolower(trim($name));

    $map = [
        'php'          => 'https://cdn.simpleicons.org/php/777BB4',
        'javascript'   => 'https://cdn.simpleicons.org/javascript/EAB308',
        'js'           => 'https://cdn.simpleicons.org/javascript/EAB308',
        'typescript'   => 'https://cdn.simpleicons.org/typescript/3178C6',
        'html & css'   => 'https://cdn.simpleicons.org/html5/E34F26',
        'html'         => 'https://cdn.simpleicons.org/html5/E34F26',
        'css'          => 'https://cdn.simpleicons.org/css3/1572B6',
        'mysql'        => 'https://cdn.simpleicons.org/mysql/4479A1',
        'postgresql'   => 'https://cdn.simpleicons.org/postgresql/4169E1',
        'mongodb'      => 'https://cdn.simpleicons.org/mongodb/47A248',
        'tailwind css' => 'https://cdn.simpleicons.org/tailwindcss/06B6D4',
        'tailwind'     => 'https://cdn.simpleicons.org/tailwindcss/06B6D4',
        'bootstrap'    => 'https://cdn.simpleicons.org/bootstrap/7952B3',
        'laravel'      => 'https://cdn.simpleicons.org/laravel/FF2D20',
        'react'        => 'https://cdn.simpleicons.org/react/61DAFB',
        'vue'          => 'https://cdn.simpleicons.org/vuedotjs/4FC08D',
        'node.js'      => 'https://cdn.simpleicons.org/nodedotjs/339933',
        'python'       => 'https://cdn.simpleicons.org/python/3776AB',
        'laragon'      => 'https://cdn.simpleicons.org/laragon/0E83CD',
        'vs code'      => 'https://cdn.jsdelivr.net/gh/devicons/devicon/icons/vscode/vscode-original.svg',
        'vscode'       => 'https://cdn.jsdelivr.net/gh/devicons/devicon/icons/vscode/vscode-original.svg',
        'git'          => 'https://cdn.simpleicons.org/git/F05032',
        'github'       => 'https://cdn.simpleicons.org/github/18181B',
        'trello'       => 'https://cdn.simpleicons.org/trello/0052CC',
        'discord'      => 'https://cdn.simpleicons.org/discord/5865F2',
        'figma'        => 'https://cdn.simpleicons.org/figma/F24E1E',
        'notion'       => 'https://cdn.simpleicons.org/notion/18181B',
        'postman'      => 'https://cdn.simpleicons.org/postman/FF6C37',
        'docker'       => 'https://cdn.simpleicons.org/docker/2496ED',
        'linux'        => 'https://cdn.simpleicons.org/linux/18181B',
    ];

    return $map[$key] ?? null;
}

/**
 * Validasi dan simpan file gambar upload.
 * Aturan: hanya jpg/jpeg/png/webp, cek MIME asli dengan finfo_file(),
 * maksimal 2 MB, nama file di-rename dengan uniqid().
 *
 * @param array  $file      Elemen $_FILES['nama_field']
 * @param string $destDir   Folder tujuan, mis. __DIR__ . '/../uploads/members'
 * @return string|null      Nama file baru jika sukses, null jika gagal/tidak ada.
 */
function upload_image(array $file, string $destDir): ?string
{
    // Tidak ada file dipilih / upload gagal
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
        return null;
    }

    // Batas ukuran 2 MB
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return null;
    }

    // Ekstensi yang diizinkan
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return null;
    }

    // Verifikasi MIME type asli (bukan sekadar nama file)
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMime, true)) {
        return null;
    }

    if (!is_dir($destDir)) {
        mkdir($destDir, 0775, true);
    }

    // Rename dengan uniqid() agar aman dari nama file berbahaya / tabrakan
    $newName = uniqid('img_') . '.' . $ext;
    $target  = rtrim($destDir, '/\\') . DIRECTORY_SEPARATOR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return null;
    }

    return $newName;
}
