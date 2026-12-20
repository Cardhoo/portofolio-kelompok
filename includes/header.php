<?php
/**
 * includes/header.php
 * ---------------------------------------------------------------
 * Bagian <head> + tag pembuka <body>.
 * Variabel opsional yang bisa di-set sebelum include:
 *   $pageTitle  : judul tab browser
 *   $activePage : id section aktif untuk navbar
 * ---------------------------------------------------------------
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

$pageTitle  = $pageTitle  ?? 'Portofolio Tim — Web Pemrograman';
$activePage = $activePage ?? 'hero';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="Website portofolio kelompok mahasiswa mata kuliah Web Pemrograman. Empat anggota, satu ruang kerja.">

    <!-- Terapkan tema & status preloader sebelum render agar tidak berkedip -->
    <script>
        (function () {
            try {
                if (localStorage.getItem('cm_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
                // Preloader "memuat aset" hanya untuk pembukaan pertama situs
                // dan saat halaman di-reload. Perpindahan antar halaman
                // (beranda <-> anggota <-> galeri) memakai aset yang sudah termuat.
                var navEntries = performance.getEntriesByType && performance.getEntriesByType('navigation');
                var navType = (navEntries && navEntries[0] && navEntries[0].type) || 'navigate';
                var isReload = navType === 'reload';
                var alreadyOpened = sessionStorage.getItem('cm_preloader_seen') === '1';
                // Hanya beranda yang punya elemen preloader
                var hasPreloader = <?= ($activePage ?? 'hero') === 'hero' ? 'true' : 'false' ?>;

                if (hasPreloader && !isReload && alreadyOpened) {
                    document.documentElement.classList.add('skip-preloader');
                }
                if (hasPreloader) {
                    sessionStorage.setItem('cm_preloader_seen', '1');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Google Fonts: Space Grotesk (heading), Plus Jakarta Sans (body), JetBrains Mono (mono) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Konfigurasi tema "Warm Editorial Studio" (Siang Linen Hangat / Malam Espresso)
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        alabaster: '#F2EFE9',
                        sand:      '#E7E3DA',
                        ink:       '#1F201D',
                        muted:     '#5B5A54',
                        line:      '#DCD8CE',
                        emerald:   '#1F6E5C',
                    },
                    fontFamily: {
                        display: ['"Space Grotesk"', 'sans-serif'],
                        body:    ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono:    ['"JetBrains Mono"', 'monospace'],
                    },
                },
            },
        };
    </script>

    <style>
        /* ---------- Permukaan "kertas" untuk sticky stacking ---------- */
        .paper {
            position: sticky;
            top: 0;
            min-height: 100vh;
            border-top: 1px solid rgba(35, 32, 29, 0.07);
            border-top-left-radius: 2rem;
            border-top-right-radius: 2rem;
            box-shadow: 0 -18px 45px rgba(35, 32, 29, 0.05);
            transform-origin: center top;
            will-change: transform, filter;
        }
        /* Di layar kecil, konten bisa lebih tinggi dari viewport:
           sticky dimatikan agar tidak ada bagian yang terpotong. */
        @media (max-width: 1023px) {
            .paper {
                position: relative;
                min-height: auto;
                border-radius: 1.5rem;
                margin-top: 1rem;
            }
        }

        body {
            -webkit-font-smoothing: antialiased;
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        /* Fokus keyboard tetap terlihat jelas */
        :focus-visible {
            outline: 2px solid #1F6E5C;
            outline-offset: 3px;
            border-radius: 4px;
        }

        /* Scrollbar ringan, senada palet hangat */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track { background: #F2EFE9; }
        ::-webkit-scrollbar-thumb { background: #CEC9BE; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #B8B2A6; }

        /* Stroke aksen pada nama belakang showcase anggota */
        .text-stroke-ink {
            -webkit-text-stroke: 1.5px #1F201D;
            color: transparent;
        }

        /* Outline untuk nama belakang di halaman profil (ukuran besar) */
        .name-outline {
            color: transparent;
            -webkit-text-stroke: 2px #1F6E5C;
            paint-order: stroke fill;
        }
        html.dark .name-outline {
            -webkit-text-stroke-color: #4FD1C5;
        }

        /* Jarak aman saat melompat ke bagian tertentu (navbar fixed) */
        #jobdesk, #github, #project, #skill, #sertifikasi {
            scroll-margin-top: 9rem;
        }

        /* Area scroll khusus daftar sertifikasi */
        .scroll-area {
            scrollbar-width: thin;
            scrollbar-color: #C9C3B6 transparent;
            overscroll-behavior: contain;
        }
        .scroll-area::-webkit-scrollbar { width: 6px; }
        .scroll-area::-webkit-scrollbar-track { background: transparent; }
        .scroll-area::-webkit-scrollbar-thumb { background: #C9C3B6; border-radius: 9999px; }
        .scroll-area::-webkit-scrollbar-thumb:hover { background: #1F6E5C; }

        /* Cursor-tracking spotlight pada kartu */
        .spotlight-card {
            position: relative;
        }
        .spotlight-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            pointer-events: none;
            opacity: 0;
            transition: opacity 0.35s ease;
            background: radial-gradient(
                420px circle at var(--mx, 50%) var(--my, 50%),
                rgba(43, 102, 88, 0.08),
                transparent 48%
            );
        }
        .spotlight-card:hover::before {
            opacity: 1;
        }

        /* Marquee editorial berjalan halus dengan fade di tepi */
        @keyframes marquee-scroll {
            0%   { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(-50%, 0, 0); }
        }
        .marquee-wrap {
            -webkit-mask-image: linear-gradient(to right, transparent 0%, #000 7%, #000 93%, transparent 100%);
            mask-image: linear-gradient(to right, transparent 0%, #000 7%, #000 93%, transparent 100%);
        }
        .marquee-track {
            display: flex;
            width: max-content;
            will-change: transform;
            animation: marquee-scroll 22s linear infinite;
        }
        .marquee-wrap:hover .marquee-track {
            animation-play-state: paused;
        }

        /* ==========================================================
           PALET HANGAT NETRAL (SIANG WARM STONE / MALAM ESPRESSO)
           ========================================================== */
        .sky-day-hero    { background: linear-gradient(170deg, #EBE7DD 0%, #F2EFE9 55%, #F6F4EE 100%); }
        .sky-day-white   { background: linear-gradient(175deg, #F5F2EC 0%, #ECE8DF 100%); }
        .sky-day-sand    { background: linear-gradient(170deg, #E5E0D5 0%, #EEEAE1 55%, #EBE7DD 100%); }

        /* Kartu & permukaan putih di mode siang: warm paper bersih (tanpa silau & tanpa rona pink) */
        html:not(.dark) .bg-white {
            background-color: #F8F6F1 !important;
        }
        html:not(.dark) .bg-white\/95 {
            background-color: rgba(248, 246, 241, 0.95) !important;
        }
        html:not(.dark) .bg-white\/85 {
            background-color: rgba(248, 246, 241, 0.86) !important;
        }
        html:not(.dark) .bg-white\/80 {
            background-color: rgba(248, 246, 241, 0.82) !important;
        }
        html:not(.dark) .bg-white\/70 {
            background-color: rgba(248, 246, 241, 0.72) !important;
        }

        html.dark body {
            background-color: #141210;
            color: #F5F0E8;
        }
        html.dark .sky-day-hero {
            background: linear-gradient(180deg, #141210 0%, #1B1815 58%, #221E1A 100%);
        }
        html.dark .sky-day-white {
            background: linear-gradient(180deg, #191613 0%, #201C18 100%);
        }
        html.dark .sky-day-sand {
            background: linear-gradient(180deg, #1E1A16 0%, #26211C 100%);
        }

        /* Lapisan cahaya matahari hangat lembut (natural editorial, bukan glow neon) */
        @keyframes sky-drift {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            50%      { transform: translate3d(24px, -8px, 0) scale(1.03); }
        }
        .sky-cloud-puff {
            position: absolute;
            border-radius: 9999px;
            background: radial-gradient(circle at 35% 40%, rgba(250, 248, 242, 0.55), rgba(232, 228, 218, 0.18) 55%, transparent 75%);
            filter: blur(32px);
            animation: sky-drift 22s ease-in-out infinite;
        }
        html.dark .sky-cloud-puff {
            background: radial-gradient(circle at 35% 40%, rgba(245, 194, 130, 0.10), rgba(168, 145, 120, 0.05) 55%, transparent 75%);
        }

        /* Bintang hangat halus (hanya tampil di Mode Malam) */
        .sky-stars {
            display: none;
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(1.5px 1.5px at 12% 18%, rgba(255, 243, 224, 0.65), transparent),
                radial-gradient(1px 1px at 28% 42%, rgba(255, 243, 224, 0.45), transparent),
                radial-gradient(1.5px 1.5px at 46% 14%, rgba(253, 224, 171, 0.6), transparent),
                radial-gradient(1px 1px at 64% 35%, rgba(255, 243, 224, 0.55), transparent),
                radial-gradient(1.5px 1.5px at 82% 22%, rgba(255, 243, 224, 0.7), transparent),
                radial-gradient(1px 1px at 91% 58%, rgba(255, 243, 224, 0.4), transparent),
                radial-gradient(1.5px 1.5px at 20% 72%, rgba(255, 243, 224, 0.5), transparent),
                radial-gradient(1px 1px at 73% 78%, rgba(253, 224, 171, 0.5), transparent);
        }
        html.dark .sky-stars {
            display: block;
        }

        /* Penyesuaian warna kartu & teks di Mode Malam Hangat */
        html.dark .paper {
            border-top-color: rgba(255, 245, 232, 0.09);
            box-shadow: 0 -18px 45px rgba(0, 0, 0, 0.42);
        }
        html.dark .bg-white,
        html.dark .bg-white\/95,
        html.dark .bg-white\/90,
        html.dark .bg-white\/85,
        html.dark .bg-white\/80,
        html.dark .bg-white\/70,
        html.dark .bg-alabaster,
        html.dark .bg-alabaster\/95,
        html.dark .bg-alabaster\/90,
        html.dark .bg-alabaster\/85,
        html.dark .bg-alabaster\/60,
        html.dark .bg-alabaster\/30 {
            background-color: rgba(34, 30, 26, 0.92) !important;
        }
        html.dark .bg-sand,
        html.dark .bg-sand\/70 {
            background-color: rgba(44, 39, 34, 0.92) !important;
        }
        html.dark .bg-gradient-to-br {
            background-image: linear-gradient(to bottom right, rgba(34, 30, 26, 0.96), rgba(34, 30, 26, 0.96), rgba(21, 122, 110, 0.16)) !important;
        }
        html.dark .text-ink,
        html.dark .text-ink\/80 {
            color: #F5F0E8 !important;
        }
        html.dark .text-muted,
        html.dark .text-zinc-600 {
            color: #A89F94 !important;
        }
        html.dark .text-emerald {
            color: #4FD1C5 !important;
        }
        html.dark .text-teal-800,
        html.dark .text-emerald-800 {
            color: #81E6D9 !important;
        }
        html.dark .text-amber-800 {
            color: #F6AD55 !important;
        }
        html.dark .text-zinc-800,
        html.dark .text-zinc-700 {
            color: #E5DEC9 !important;
        }
        html.dark .border-line,
        html.dark .border-ink\/15,
        html.dark .border-ink\/12,
        html.dark .border-ink\/10 {
            border-color: rgba(255, 245, 232, 0.12) !important;
        }
        html.dark .bg-ink {
            background-color: #157A6E !important;
            color: #FFFFFF !important;
        }
        html.dark .text-stroke-ink {
            -webkit-text-stroke: 1.5px #F5F0E8;
        }
        html.dark #site-preloader {
            background-color: #141210 !important;
        }
        html.skip-preloader #site-preloader {
            display: none !important;
        }

        @media (prefers-reduced-motion: reduce) {
            .sky-cloud-puff {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="bg-alabaster font-body text-ink antialiased">
