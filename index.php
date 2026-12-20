<?php
/**
 * index.php
 * ---------------------------------------------------------------
 * Halaman publik tunggal (Single-Page Experience) dengan efek
 * Sticky Paper Stacking ("lembaran kertas yang diseret ke atas").
 *
 * Urutan Lembar Kertas:
 *   1. #hero     (Alabaster) — Pengenalan tim + Spline 3D (fallback CSS 3D)
 *   2. #team     (Pure White)— Bento Grid 4 anggota → halaman member.php
 *   3. #projects (Soft Sand) — Showcase project tim & individual + filter
 *   4. #journey  (Alabaster) — Timeline perjalanan tim (milestones)
 *   5. #tools    (Pure White)— Tools & software tim per kategori
 *
 * Catatan: Profil anggota ada di halaman terpisah (member.php), galeri di gallery.php.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

$pageTitle  = 'Confused man — Portofolio Web Pemrograman';
$activePage = 'hero';

require_once __DIR__ . '/includes/header.php';

$pdo = db();

// 1. Data anggota (4 anggota)
$members = $pdo->query(
    'SELECT id, name, role, bio, photo, status, github_username
       FROM members
      ORDER BY sort_order ASC, id ASC'
)->fetchAll();

// Nama ditampilkan dengan kapitalisasi konsisten (awal kata kapital, sisanya non-kapital)
foreach ($members as &$memberRow) {
    $memberRow['display_name'] = person_name($memberRow['name']);
    $memberRow['first_name']   = person_first_name($memberRow['name']);
}
unset($memberRow);

// 2. Data project (tim + individual) beserta nama pemiliknya
$projects = $pdo->query(
    'SELECT p.id, p.member_id, p.title, p.description, p.tech_stack,
            p.link_type, p.project_url, p.thumbnail,
            m.name AS owner_name
       FROM projects p
       LEFT JOIN members m ON m.id = p.member_id
      ORDER BY (p.member_id IS NULL) DESC, p.sort_order ASC, p.id ASC'
)->fetchAll();

// 3. Data perjalanan tim (kronologis)
$milestones = $pdo->query(
    'SELECT id, milestone_date, title, description
       FROM milestones
      ORDER BY milestone_date ASC, id ASC'
)->fetchAll();

// 4. Data tools tim, dikelompokkan berdasarkan kategori
$toolsRaw = $pdo->query(
    'SELECT id, name, category, note
       FROM team_tools
      ORDER BY category ASC, name ASC'
)->fetchAll();

$toolsByCategory = [];
foreach ($toolsRaw as $tool) {
    $toolsByCategory[$tool['category']][] = $tool;
}

// 5. Filter awal project dari tautan halaman anggota (index.php?member=ID#projects)
$initialFilter = 'all';
if (isset($_GET['member']) && filter_var($_GET['member'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false) {
    $requested = 'member-' . (int) $_GET['member'];
    $validFilters = array_map(static fn(array $m): string => 'member-' . (int) $m['id'], $members);
    if (in_array($requested, $validFilters, true)) {
        $initialFilter = $requested;
    }
}

require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Preloader / Memuat Aset Halaman -->
<div id="site-preloader"
     class="fixed inset-0 z-[300] flex items-center justify-center bg-alabaster px-6 transition-all duration-500 ease-out"
     role="status"
     aria-live="polite"
     aria-label="Memuat aset halaman">
    <div class="w-full max-w-md rounded-3xl border-2 border-ink/15 bg-white p-7 shadow-xl">
        <div class="flex items-center justify-between border-b border-line pb-4">
            <span class="font-display text-lg font-bold tracking-tight text-ink">
                Confused&nbsp;man<span class="text-emerald">.</span>
            </span>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald/25 bg-emerald/10 px-3 py-1 font-mono text-[10px] font-medium uppercase tracking-widest text-emerald">
                <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald"></span>
                Memuat Aset
            </span>
        </div>

        <div class="mt-5 space-y-2.5 font-mono text-xs text-muted">
            <div data-preload-step="1" class="flex items-center justify-between rounded-xl bg-alabaster px-3.5 py-2 transition-colors">
                <span>Menyiapkan koneksi &amp; data</span>
                <span class="preload-status text-emerald">Proses&hellip;</span>
            </div>
            <div data-preload-step="2" class="flex items-center justify-between rounded-xl border border-dashed border-line bg-alabaster px-3.5 py-2 transition-all">
                <span>Memuat font &amp; antarmuka</span>
                <span class="preload-status text-muted">Menunggu</span>
            </div>
            <div data-preload-step="3" class="flex items-center justify-between rounded-xl border border-dashed border-line bg-alabaster px-3.5 py-2 transition-all">
                <span>Menyiapkan <?= count($members) ?> profil &amp; <?= count($projects) ?> project</span>
                <span class="preload-status text-muted">Menunggu</span>
            </div>
        </div>

        <div class="mt-6">
            <div class="flex items-center justify-between font-mono text-[11px]">
                <span class="text-muted">Memuat aset halaman</span>
                <span id="preloader-percent" class="font-semibold text-ink">0%</span>
            </div>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-sand">
                <div id="preloader-bar" class="h-full w-0 rounded-full bg-emerald transition-[width] duration-150 ease-out"></div>
            </div>
        </div>
    </div>
</div>

<!-- Progress bar scroll tipis di paling atas -->
<div class="pointer-events-none fixed inset-x-0 top-0 z-[150] h-[3px] bg-transparent">
    <div id="scroll-progress" class="h-full w-0 bg-emerald transition-[width] duration-75"></div>
</div>

<main class="relative">

    <!-- ===========================================================
         LEMBAR 1 — HERO 3D (Langit Siang / Malam)
         =========================================================== -->
    <section id="hero" class="paper sky-day-hero z-10 flex flex-col justify-between overflow-hidden px-6 pb-8 pt-28 sm:pt-32">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff -left-16 top-16 h-48 w-96"></div>
            <div class="sky-cloud-puff right-10 top-10 h-56 w-[28rem]" style="animation-delay:-6s;"></div>
            <div class="sky-cloud-puff bottom-20 left-1/3 h-44 w-80" style="animation-delay:-11s;"></div>
        </div>
        <div class="relative z-10 mx-auto my-auto grid w-full max-w-6xl items-center gap-12 pb-10 lg:grid-cols-12">
            <div id="hero-copy" class="lg:col-span-7">
                <h1 class="font-display text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-6xl">
                    <span class="hero-line block">Empat pria bingung,</span>
                    <span class="hero-line block">satu <span class="text-emerald">ruang kerja</span> digital.</span>
                </h1>

                <p class="hero-line mt-5 max-w-xl font-body text-base leading-relaxed text-muted sm:text-lg">
                    Portofolio kolaboratif yang merangkum karya tim maupun proyek individual kami—dibangun
                    dengan PHP native, MySQL (PDO), dan integrasi GitHub API.
                </p>

                <div class="hero-line mt-8 flex flex-wrap items-center gap-3">
                    <a href="#team" data-scroll
                       class="inline-flex items-center gap-2 rounded-full bg-ink px-6 py-3 font-body text-sm font-medium text-alabaster transition-colors hover:bg-emerald">
                        Kenali Tim Kami
                        <span aria-hidden="true">&darr;</span>
                    </a>
                    <a href="#projects" data-scroll
                       class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-6 py-3 font-body text-sm font-medium text-ink transition-colors hover:border-emerald hover:text-emerald">
                        Lihat Katalog Project
                    </a>
                </div>

                <dl class="hero-line mt-8 grid max-w-lg grid-cols-3 gap-3 sm:gap-4">
                    <div class="rounded-2xl border-2 border-ink/15 bg-white px-4 py-3 shadow-sm">
                        <dt class="font-mono text-[10px] uppercase tracking-wider text-muted">Anggota</dt>
                        <dd class="mt-1 font-display text-2xl font-bold text-ink"><?= count($members) ?></dd>
                    </div>
                    <div class="rounded-2xl border-2 border-ink/15 bg-white px-4 py-3 shadow-sm">
                        <dt class="font-mono text-[10px] uppercase tracking-wider text-muted">Project</dt>
                        <dd class="mt-1 font-display text-2xl font-bold text-ink"><?= count($projects) ?></dd>
                    </div>
                    <div class="rounded-2xl border-2 border-ink/15 bg-white px-4 py-3 shadow-sm">
                        <dt class="font-mono text-[10px] uppercase tracking-wider text-muted">Stack</dt>
                        <dd class="mt-1 font-display text-2xl font-bold text-emerald">PHP 8</dd>
                    </div>
                </dl>
            </div>

            <!-- Widget Spotlight Tim Interaktif (Hero Kanan) -->
            <div class="lg:col-span-5" data-aos="fade-up" data-aos-delay="120">
                <div class="relative flex min-h-[340px] w-full items-center justify-center overflow-hidden rounded-3xl border-2 border-ink/15 bg-gradient-to-br from-alabaster via-sand/90 to-[#E5D7C3] p-5 shadow-sm sm:min-h-[420px] sm:p-7">

                    <?php if (!empty($members)): ?>
                        <?php
                        $firstMember = $members[0];
                        $firstHasPhoto = !empty($firstMember['photo']) && is_file(__DIR__ . '/uploads/members/' . $firstMember['photo']);
                        ?>
                        <div id="hero-spotlight-widget"
                             data-tilt
                             data-tilt-max="8"
                             data-tilt-speed="400"
                             data-tilt-glare="true"
                             data-tilt-max-glare="0.15"
                             style="transform-style: preserve-3d;"
                             class="relative z-10 w-full rounded-2xl border-2 border-ink/15 bg-white/95 p-5 shadow-xl backdrop-blur-md">
                            <!-- Pemilih Anggota -->
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-3">
                                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih anggota spotlight">
                                    <?php foreach ($members as $mIdx => $m): ?>
                                        <?php
                                        $mPhoto = !empty($m['photo']) && is_file(__DIR__ . '/uploads/members/' . $m['photo'])
                                            ? base_url('uploads/members/' . $m['photo'])
                                            : '';
                                        ?>
                                        <button type="button"
                                                role="tab"
                                                aria-selected="<?= $mIdx === 0 ? 'true' : 'false' ?>"
                                                data-spotlight-tab
                                                data-id="<?= (int) $m['id'] ?>"
                                                data-name="<?= e($m['display_name']) ?>"
                                                data-role="<?= e($m['role']) ?>"
                                                data-bio="<?= e($m['bio']) ?>"
                                                data-status="<?= e($m['status']) ?>"
                                                data-initials="<?= e(initials($m['name'])) ?>"
                                                data-photo="<?= e($mPhoto) ?>"
                                                data-github="<?= e($m['github_username'] ?? '') ?>"
                                                class="rounded-full border px-3 py-1 font-mono text-[11px] transition-colors <?= $mIdx === 0 ? 'border-ink bg-ink text-alabaster' : 'border-line bg-alabaster text-muted' ?> aria-[selected=false]:hover:border-ink/40 aria-[selected=false]:hover:text-ink">
                                            <?= e($m['first_name']) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                                <span id="spotlight-status" class="rounded-full border px-2.5 py-0.5 font-mono text-[10px] uppercase <?= e(status_class($firstMember['status'])) ?>">
                                    <?= e($firstMember['status']) ?>
                                </span>
                            </div>

                            <!-- Foto Pose / Karakter 3D Anggota (siap untuk PNG transparan pop-out 3D maupun JPG/WEBP) -->
                            <?php $firstIsPng = $firstHasPhoto && str_ends_with(strtolower($firstMember['photo']), '.png'); ?>
                            <div id="spotlight-avatar"
                                 style="transform-style: preserve-3d; transform: translateZ(34px);"
                                 class="relative mt-4 flex h-52 w-full items-end justify-center sm:h-56">
                                <!-- Latar panggung 3D -->
                                <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl border-2 border-ink/10 bg-gradient-to-br from-sand via-alabaster to-emerald/15 shadow-inner"></div>

                                <?php if ($firstHasPhoto): ?>
                                    <?php if ($firstIsPng): ?>
                                        <img src="<?= e(base_url('uploads/members/' . $firstMember['photo'])) ?>"
                                             alt="Foto 3D <?= e($firstMember['display_name']) ?>"
                                             style="transform: translateZ(26px);"
                                             class="relative z-10 h-[108%] w-auto object-contain object-bottom drop-shadow-[0_18px_28px_rgba(24,24,27,0.28)]">
                                    <?php else: ?>
                                        <div class="relative z-10 h-full w-full overflow-hidden rounded-2xl border-2 border-ink/10">
                                            <img src="<?= e(base_url('uploads/members/' . $firstMember['photo'])) ?>"
                                                 alt="Foto <?= e($firstMember['display_name']) ?>"
                                                 class="h-full w-full object-cover object-top">
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="relative z-10 flex h-full w-full flex-col items-center justify-center rounded-2xl border-2 border-ink/10 text-center">
                                        <span class="font-display text-5xl font-bold tracking-tight text-emerald">
                                            <?= e(initials($firstMember['name'])) ?>
                                        </span>
                                        <span class="mt-2 rounded-full border border-ink/10 bg-white/90 px-3 py-0.5 font-mono text-[10px] uppercase tracking-widest text-muted">
                                            @<?= e($firstMember['github_username'] ?: 'member') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Info Singkat -->
                            <div class="mt-4" style="transform: translateZ(14px);">
                                <h2 id="spotlight-name" class="font-display text-lg font-bold text-ink">
                                    <?= e($firstMember['display_name']) ?>
                                </h2>
                                <p id="spotlight-role" class="font-mono text-[11px] text-emerald">
                                    <?= e($firstMember['role']) ?>
                                </p>
                                <p id="spotlight-bio" class="mt-2 line-clamp-2 font-body text-xs leading-relaxed text-muted">
                                    <?= e($firstMember['bio']) ?>
                                </p>
                            </div>

                            <!-- Tombol Aksi Nyata -->
                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-line pt-3.5">
                                <a href="member.php?id=<?= (int) $firstMember['id'] ?>"
                                   id="spotlight-open-profile"
                                   class="flex-1 rounded-full bg-ink px-4 py-2 text-center font-mono text-[11px] font-medium text-alabaster transition-colors hover:bg-emerald">
                                    Buka Profil &amp; GitHub &rarr;
                                </a>
                                <button type="button"
                                        id="spotlight-filter-projects"
                                        data-target-owner="member-<?= (int) $firstMember['id'] ?>"
                                        class="rounded-full border-2 border-ink/15 bg-alabaster px-4 py-2 font-mono text-[11px] font-medium text-ink transition-colors hover:border-emerald hover:text-emerald">
                                    Lihat Project
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Marquee Strip Editorial -->
        <div class="marquee-wrap mx-auto w-full max-w-6xl overflow-hidden rounded-2xl border-2 border-ink/10 bg-white/85 py-3 shadow-sm backdrop-blur-sm">
            <div class="marquee-track font-mono text-xs uppercase tracking-widest text-muted">
                <?php
                $tickerItems = [
                    'PHP 8 Native',
                    'MySQL & PDO Prepared Statements',
                    'GitHub REST API + Cache',
                    'Tailwind CSS',
                    'Lenis Smooth Scroll',
                    'Interactive 3D Tilt',
                    'Warm Editorial Studio',
                ];
                for ($rep = 0; $rep < 2; $rep++):
                    foreach ($tickerItems as $item):
                ?>
                        <span class="mx-5 inline-flex items-center gap-3 whitespace-nowrap">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald"></span>
                            <span class="text-ink"><?= e($item) ?></span>
                        </span>
                <?php
                    endforeach;
                endfor;
                ?>
            </div>
        </div>
    </section>

    <!-- ===========================================================
         LEMBAR 2 — TIM KAMI
         =========================================================== -->
    <section id="team" class="paper sky-day-white z-20 overflow-hidden px-6 pb-28 pt-28">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff -right-20 top-12 h-52 w-96" style="animation-delay:-4s;"></div>
            <div class="sky-cloud-puff bottom-12 left-10 h-44 w-80" style="animation-delay:-9s;"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-6xl">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Tim Kami</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        Empat Peran, Satu Tujuan
                    </h2>
                </div>
                <p class="max-w-md font-body text-sm leading-relaxed text-muted">
                    Klik kartu anggota untuk membuka halaman profil lengkapnya: aktivitas GitHub real-time, skill, sertifikasi, serta project yang terhubung dengan beranda.
                </p>
            </div>

            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($members as $idx => $m): ?>
                    <?php
                    $photoPath = !empty($m['photo']) ? __DIR__ . '/uploads/members/' . $m['photo'] : '';
                    $hasPhoto  = $photoPath && is_file($photoPath);
                    ?>
                    <a href="member.php?id=<?= (int) $m['id'] ?>"
                       data-tilt
                       data-member-id="<?= (int) $m['id'] ?>"
                       data-aos="fade-up"
                       data-aos-delay="<?= $idx * 80 ?>"
                       aria-label="Buka halaman profil <?= e($m['display_name']) ?>"
                       class="spotlight-card group flex cursor-pointer flex-col justify-between rounded-3xl border-2 border-ink/15 bg-alabaster p-5 shadow-sm transition-all hover:-translate-y-1 hover:border-emerald hover:bg-white hover:shadow-md">

                        <div>
                            <div class="relative aspect-[4/4.3] w-full overflow-hidden rounded-2xl border-2 border-ink/15 bg-sand">
                                <?php if ($hasPhoto): ?>
                                    <img src="<?= e(base_url('uploads/members/' . $m['photo'])) ?>"
                                         alt="Foto <?= e($m['display_name']) ?>"
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-sand to-alabaster">
                                        <span class="font-display text-4xl font-bold tracking-tight text-emerald">
                                            <?= e(initials($m['name'])) ?>
                                        </span>
                                        <span class="mt-2 font-mono text-[10px] uppercase tracking-widest text-muted">
                                            @<?= e($m['github_username'] ?: 'member') ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <span class="absolute left-3 top-3 rounded-full border bg-white/90 px-2.5 py-0.5 font-mono text-[10px] uppercase tracking-wider backdrop-blur-sm <?= e(status_class($m['status'])) ?>">
                                    <?= e($m['status']) ?>
                                </span>
                            </div>

                            <h3 class="mt-4 font-display text-lg font-semibold text-ink group-hover:text-emerald">
                                <?= e($m['display_name']) ?>
                            </h3>
                            <p class="mt-1 font-body text-sm text-muted">
                                <?= e($m['role']) ?>
                            </p>
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-line pt-3 font-mono text-[11px] text-muted">
                            <span>Lihat Profil &amp; GitHub</span>
                            <span class="transition-transform group-hover:translate-x-1 group-hover:text-emerald">&rarr;</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ===========================================================
         LEMBAR 3 — SHOWCASE PROJECT
         =========================================================== -->
    <section id="projects" class="paper sky-day-sand z-30 overflow-hidden px-6 pb-28 pt-28">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff left-12 top-14 h-48 w-96" style="animation-delay:-7s;"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-6xl">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between" data-aos="fade-up">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Showcase Project</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        Karya Tim &amp; Individual
                    </h2>
                </div>

                <!-- Filter interaktif -->
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter project">
                    <button type="button"
                            data-filter-btn="all"
                            aria-pressed="<?= $initialFilter === 'all' ? 'true' : 'false' ?>"
                            class="rounded-full border border-ink bg-ink px-4 py-1.5 font-mono text-xs text-alabaster transition-colors">
                        Semua
                    </button>
                    <button type="button"
                            data-filter-btn="team"
                            aria-pressed="false"
                            class="rounded-full border border-line bg-white/70 px-4 py-1.5 font-mono text-xs text-muted transition-colors aria-[pressed=false]:hover:border-ink aria-[pressed=false]:hover:text-ink">
                        Project Tim
                    </button>
                    <?php foreach ($members as $m): ?>
                        <?php $memberFilter = 'member-' . (int) $m['id']; ?>
                        <button type="button"
                                data-filter-btn="<?= e($memberFilter) ?>"
                                aria-pressed="<?= $initialFilter === $memberFilter ? 'true' : 'false' ?>"
                                class="rounded-full border border-line bg-white/70 px-4 py-1.5 font-mono text-xs text-muted transition-colors aria-[pressed=false]:hover:border-ink aria-[pressed=false]:hover:text-ink">
                            <?= e($m['first_name']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($projects)): ?>
                <div class="mt-10 rounded-3xl border-2 border-dashed border-ink/15 bg-white/80 p-10 text-center shadow-sm" data-aos="fade-up">
                    <p class="font-display text-lg font-semibold text-ink">Belum ada project yang ditampilkan</p>
                    <p class="mt-2 font-body text-sm text-muted">
                        Tambahkan project tim atau individual melalui panel admin untuk menampilkannya di sini.
                    </p>
                </div>
            <?php else: ?>
            <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($projects as $idx => $p): ?>
                    <?php
                    $ownerKey   = $p['member_id'] === null ? 'team' : 'member-' . (int) $p['member_id'];
                    $ownerLabel = $p['member_id'] === null ? 'Project Tim' : person_name($p['owner_name'] ?? 'Anggota');
                    $href       = valid_url($p['project_url']) ? $p['project_url'] : '#';
                    $thumbPath  = !empty($p['thumbnail']) ? __DIR__ . '/uploads/projects/' . $p['thumbnail'] : '';
                    $hasThumb   = $thumbPath && is_file($thumbPath);
                    $isFeatured = ($idx === 0);
                    ?>
                    <a href="<?= e($href) ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       data-project-card
                       data-owner="<?= e($ownerKey) ?>"
                       data-aos="fade-up"
                       data-aos-delay="<?= ($idx % 3) * 70 ?>"
                       class="spotlight-card group flex flex-col justify-between overflow-hidden rounded-3xl border-2 border-ink/15 bg-white p-6 shadow-sm transition-all hover:-translate-y-1 hover:border-emerald hover:shadow-md <?= $isFeatured ? 'md:col-span-2 bg-gradient-to-br from-white via-white to-emerald/5' : '' ?>">

                        <div>
                            <?php if ($hasThumb): ?>
                                <div class="mb-4 aspect-video w-full overflow-hidden rounded-2xl border border-line bg-alabaster">
                                    <img src="<?= e(base_url('uploads/projects/' . $p['thumbnail'])) ?>"
                                         alt="Thumbnail <?= e($p['title']) ?>"
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                         loading="lazy">
                                </div>
                            <?php endif; ?>

                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-[11px] text-muted">
                                    <?= e($ownerLabel) ?>
                                </span>
                                <span class="rounded-full border px-2.5 py-0.5 font-mono text-[10px] uppercase tracking-wider <?= e(badge_class($p['link_type'])) ?>">
                                    <?= e($p['link_type']) ?>
                                </span>
                            </div>

                            <h3 class="mt-3 font-display text-lg font-semibold leading-snug text-ink group-hover:text-emerald">
                                <?= e($p['title']) ?>
                            </h3>

                            <p class="mt-2 line-clamp-3 font-body text-sm leading-relaxed text-muted">
                                <?= e($p['description']) ?>
                            </p>
                        </div>

                        <div class="mt-5 flex items-center justify-between gap-3 border-t border-line pt-4">
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach (array_slice(array_map('trim', explode(',', $p['tech_stack'])), 0, 3) as $tech): ?>
                                    <?php if ($tech !== ''): ?>
                                        <span class="rounded-md border border-line bg-alabaster px-2 py-0.5 font-mono text-[10px] text-ink/80">
                                            <?= e($tech) ?>
                                        </span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                            <span class="shrink-0 font-mono text-xs font-medium text-emerald transition-transform group-hover:translate-x-0.5">
                                Buka &nearr;
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===========================================================
         LEMBAR 4 — PERJALANAN TIM
         =========================================================== -->
    <section id="journey" class="paper sky-day-hero z-40 overflow-hidden px-6 pb-28 pt-28">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff right-8 top-24 h-52 w-96" style="animation-delay:-5s;"></div>
            <div class="sky-cloud-puff bottom-20 -left-10 h-44 w-80" style="animation-delay:-12s;"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-5xl">
            <div data-aos="fade-up">
                <p class="font-mono text-xs uppercase tracking-widest text-emerald">Perjalanan Tim</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                    Dari Ide Awal Hingga Presentasi
                </h2>
            </div>

            <div class="relative mt-12 border-l-2 border-emerald/25 pl-6 sm:pl-10">
                <?php foreach ($milestones as $idx => $ms): ?>
                    <div class="relative pb-7 last:pb-0" data-aos="fade-up" data-aos-delay="<?= $idx * 70 ?>">
                        <span class="absolute -left-[31px] top-6 flex h-3.5 w-3.5 items-center justify-center rounded-full border-2 border-emerald bg-white shadow-sm sm:-left-[47px]"></span>

                        <div class="rounded-2xl border-2 border-ink/15 bg-white p-5 shadow-sm transition-colors hover:border-emerald sm:p-6">
                            <time class="inline-block rounded-full border border-emerald/20 bg-emerald/10 px-3 py-0.5 font-mono text-[11px] font-medium text-emerald">
                                <?= e(format_tanggal($ms['milestone_date'])) ?>
                            </time>
                            <h3 class="mt-3 font-display text-xl font-semibold text-ink">
                                <?= e($ms['title']) ?>
                            </h3>
                            <p class="mt-2 max-w-2xl font-body text-sm leading-relaxed text-zinc-600">
                                <?= e($ms['description']) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ===========================================================
         LEMBAR 5 — TOOLS & SOFTWARE TIM
         =========================================================== -->
    <section id="tools" class="paper sky-day-white z-50 overflow-hidden px-6 pb-28 pt-28">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff -left-10 top-16 h-48 w-96" style="animation-delay:-3s;"></div>
            <div class="sky-cloud-puff bottom-12 right-12 h-44 w-80" style="animation-delay:-10s;"></div>
        </div>
        <div class="relative z-10 mx-auto max-w-6xl">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Tools &amp; Stack</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        Perangkat Kerja Sehari-hari
                    </h2>
                </div>
                <p class="max-w-md font-body text-sm leading-relaxed text-muted">
                    Bahasa pemrograman, basis data, dan aplikasi kolaborasi yang kami gunakan selama pengerjaan proyek.
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                <?php $catIdx = 0; foreach ($toolsByCategory as $category => $items): ?>
                    <div class="rounded-3xl border-2 border-ink/15 bg-alabaster p-6 shadow-sm"
                         data-aos="fade-up"
                         data-aos-delay="<?= ($catIdx++ % 3) * 80 ?>">
                        <div class="flex items-center justify-between border-b-2 border-ink/10 pb-3">
                            <h3 class="font-mono text-xs font-medium uppercase tracking-widest text-emerald">
                                <?= e($category) ?>
                            </h3>
                            <span class="font-mono text-[10px] text-muted"><?= count($items) ?> item</span>
                        </div>
                        <ul class="mt-4 space-y-3">
                            <?php foreach ($items as $tool): ?>
                                <?php $iconUrl = tool_icon_url($tool['name']); ?>
                                <li class="flex items-center gap-3.5 rounded-2xl border-2 border-ink/12 bg-white px-4 py-3 transition-colors hover:border-emerald">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border-2 border-ink/12 bg-alabaster">
                                        <?php if ($iconUrl): ?>
                                            <img src="<?= e($iconUrl) ?>"
                                                 alt="Logo <?= e($tool['name']) ?>"
                                                 class="h-5 w-5 object-contain"
                                                 loading="lazy"
                                                 onerror="this.style.display='none'; this.nextElementSibling.classList.remove('hidden');">
                                            <span class="hidden font-mono text-xs font-semibold text-emerald">
                                                <?= e(initials($tool['name'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="font-mono text-xs font-semibold text-emerald">
                                                <?= e(initials($tool['name'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-display text-sm font-semibold text-ink">
                                            <?= e($tool['name']) ?>
                                        </p>
                                        <?php if (!empty($tool['note'])): ?>
                                            <p class="mt-0.5 font-body text-xs text-muted">
                                                <?= e($tool['note']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
