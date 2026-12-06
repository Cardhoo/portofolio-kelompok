<?php
/**
 * admin/includes/layout.php
 * ---------------------------------------------------------------
 * Template header & footer khusus Admin Panel agar seluruh
 * halaman CRUD konsisten memakai gaya "Warm Editorial Studio".
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

function admin_header(string $title, string $activeMenu = 'dashboard'): void
{
    $navItems = [
        'dashboard'     => ['label' => 'Dashboard',         'href' => 'index.php'],
        'members'       => ['label' => 'Anggota',           'href' => 'manage_members.php'],
        'projects'      => ['label' => 'Project',           'href' => 'manage_projects.php'],
        'skills'        => ['label' => 'Skill',             'href' => 'manage_skills.php'],
        'certs'         => ['label' => 'Sertifikasi',       'href' => 'manage_certs.php'],
        'activities'    => ['label' => 'Galeri Kegiatan',   'href' => 'manage_activities.php'],
        'journey_tools' => ['label' => 'Perjalanan & Tools','href' => 'manage_journey_tools.php'],
        'discord'       => ['label' => 'Live Chat & Lanyard', 'href' => 'manage_discord.php'],
    ];

    $flash = flash_get();
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> &mdash; Admin Confused man</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        alabaster: '#F8F7F4',
                        sand:      '#EFECE6',
                        ink:       '#18181B',
                        muted:     '#52525B',
                        line:      '#E4E4E7',
                        emerald:   '#0F766E',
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
</head>
<body class="min-h-screen bg-alabaster font-body text-ink antialiased">
    <header class="sticky top-0 z-40 border-b border-line bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <div class="flex items-center gap-3">
                <a href="index.php" class="font-display text-base font-bold tracking-tight text-ink">
                    Confused man<span class="text-emerald">.</span>
                </a>
                <span class="rounded-full border border-emerald/25 bg-emerald/10 px-2.5 py-0.5 font-mono text-[10px] uppercase tracking-widest text-emerald">
                    Admin Panel
                </span>
            </div>

            <div class="flex items-center gap-3 font-mono text-xs">
                <span class="hidden text-muted sm:inline">
                    Login: <strong class="text-ink"><?= e($_SESSION['admin_username'] ?? 'admin') ?></strong>
                </span>
                <a href="../index.php" target="_blank" rel="noopener noreferrer"
                   class="rounded-full border border-line px-3 py-1.5 text-muted transition-colors hover:border-emerald hover:text-emerald">
                    Lihat Web &nearr;
                </a>
                <a href="logout.php"
                   class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-red-700 transition-colors hover:bg-red-100">
                    Keluar
                </a>
            </div>
        </div>

        <nav class="border-t border-line/70 bg-alabaster/70" aria-label="Menu Admin">
            <div class="mx-auto flex max-w-7xl gap-1 overflow-x-auto px-4 py-2 sm:px-6">
                <?php foreach ($navItems as $key => $item): ?>
                    <?php $isActive = ($key === $activeMenu); ?>
                    <a href="<?= e($item['href']) ?>"
                       class="shrink-0 rounded-full px-3.5 py-1.5 font-body text-xs font-medium transition-colors <?= $isActive ? 'bg-ink text-alabaster' : 'text-muted hover:bg-sand hover:text-ink' ?>">
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </nav>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        <?php if ($flash): ?>
            <?php
            $isSuccess = ($flash['type'] ?? '') === 'success';
            $boxClass  = $isSuccess
                ? 'border-emerald/30 bg-emerald/10 text-emerald'
                : 'border-red-300 bg-red-50 text-red-800';
            ?>
            <div class="mb-6 rounded-2xl border px-4 py-3 font-body text-sm <?= $boxClass ?>">
                <?= e($flash['message'] ?? '') ?>
            </div>
        <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
</body>
</html>
    <?php
}
