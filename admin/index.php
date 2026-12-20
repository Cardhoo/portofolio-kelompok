<?php
/**
 * admin/index.php
 * ---------------------------------------------------------------
 * Dashboard ringkasan Admin Panel.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();

$counts = [
    'members'        => (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn(),
    'projects'       => (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn(),
    'skills'         => (int) $pdo->query('SELECT COUNT(*) FROM skills')->fetchColumn(),
    'certifications' => (int) $pdo->query('SELECT COUNT(*) FROM certifications')->fetchColumn(),
    'activities'     => (int) $pdo->query('SELECT COUNT(*) FROM activities')->fetchColumn(),
    'milestones'     => (int) $pdo->query('SELECT COUNT(*) FROM milestones')->fetchColumn(),
    'team_tools'     => (int) $pdo->query('SELECT COUNT(*) FROM team_tools')->fetchColumn(),
];

$cards = [
    ['title' => 'Anggota Tim',        'count' => $counts['members'],        'href' => 'manage_members.php',       'desc' => 'Edit profil, foto, status, dan GitHub username.'],
    ['title' => 'Showcase Project',   'count' => $counts['projects'],       'href' => 'manage_projects.php',      'desc' => 'Tambah, ubah, atau hapus project tim & individual.'],
    ['title' => 'Skill Anggota',      'count' => $counts['skills'],         'href' => 'manage_skills.php',        'desc' => 'Kelola skill bahasa, framework, dan tools per anggota.'],
    ['title' => 'Sertifikasi',        'count' => $counts['certifications'], 'href' => 'manage_certs.php',         'desc' => 'Catat sertifikat dan tautan kredensial anggota.'],
    ['title' => 'Galeri Kegiatan',    'count' => $counts['activities'],     'href' => 'manage_activities.php',    'desc' => 'Unggah atau hapus foto dokumentasi kelompok.'],
    ['title' => 'Perjalanan & Tools', 'count' => $counts['milestones'] + $counts['team_tools'], 'href' => 'manage_journey_tools.php', 'desc' => 'Kelola milestone timeline dan tools kerja tim.'],
];

admin_header('Dashboard', 'dashboard');
?>

<div class="mb-8">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Ringkasan Data</p>
    <h1 class="mt-1 font-display text-3xl font-bold tracking-tight">Dashboard Admin</h1>
    <p class="mt-1 font-body text-sm text-muted">
        Pilih modul di bawah ini untuk mengelola konten website portofolio tim.
    </p>
</div>

<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($cards as $card): ?>
        <a href="<?= e($card['href']) ?>"
           class="group flex flex-col justify-between rounded-3xl border border-line bg-white p-6 transition-all hover:-translate-y-0.5 hover:border-emerald/40 hover:shadow-md">
            <div>
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-lg font-semibold text-ink group-hover:text-emerald">
                        <?= e($card['title']) ?>
                    </h2>
                    <span class="rounded-full bg-sand px-3 py-1 font-mono text-xs font-medium text-ink">
                        <?= $card['count'] ?>
                    </span>
                </div>
                <p class="mt-2 font-body text-sm text-muted">
                    <?= e($card['desc']) ?>
                </p>
            </div>
            <p class="mt-5 font-mono text-xs text-emerald">
                Kelola &rarr;
            </p>
        </a>
    <?php endforeach; ?>
</div>

<?php admin_footer(); ?>
