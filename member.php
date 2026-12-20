<?php
/**
 * member.php
 * ---------------------------------------------------------------
 * Halaman profil anggota (halaman terpisah, bukan modal).
 * Diakses dari kartu anggota di index.php#team.
 *
 * Isi halaman:
 *   1. Hero editorial: nama, role, bio, sosial media, kesan & pesan
 *   2. Job Desk (poin tanggung jawab dari kolom job_desc)
 *   3. GitHub Activity (fetch api/get_github.php)
 *   4. Project individual + project tim (data yang sama dengan beranda)
 *   5. Skill & Sertifikasi (sertifikasi bisa di-scroll)
 *   6. Navigasi ke anggota lain
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = db();

// ---------- Validasi parameter id ----------
$idRaw = $_GET['id'] ?? null;
if ($idRaw === null || !filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
    http_response_code(404);
    $pageTitle  = 'Anggota tidak ditemukan — Confused man';
    $activePage = 'member';
    require_once __DIR__ . '/includes/header.php';
    require_once __DIR__ . '/includes/navbar.php';
    ?>
    <main class="sky-day-hero flex min-h-screen items-center justify-center px-6 py-32">
        <div class="w-full max-w-md rounded-3xl border-2 border-ink/12 bg-white p-8 text-center shadow-sm">
            <p class="font-mono text-xs uppercase tracking-widest text-emerald">404</p>
            <h1 class="mt-2 font-display text-2xl font-bold text-ink">Anggota tidak ditemukan</h1>
            <p class="mt-2 font-body text-sm leading-relaxed text-muted">
                Tautan profil yang kamu buka tidak valid atau anggota sudah dihapus.
            </p>
            <a href="index.php#team"
               class="mt-6 inline-flex items-center gap-2 rounded-full bg-ink px-5 py-2.5 font-mono text-xs font-medium text-alabaster transition-colors hover:bg-emerald">
                &larr; Kembali ke daftar tim
            </a>
        </div>
    </main>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}
$memberId = (int) $idRaw;

// ---------- Data anggota ----------
$stmt = $pdo->prepare(
    'SELECT id, name, role, bio, job_desc, kesan_pesan, photo, status,
            github_username, github_url, linkedin_url, email
       FROM members
      WHERE id = :id
      LIMIT 1'
);
$stmt->execute([':id' => $memberId]);
$member = $stmt->fetch();

if (!$member) {
    header('Location: index.php#team');
    exit;
}

// ---------- Project individual anggota ini ----------
$stmt = $pdo->prepare(
    'SELECT id, title, description, tech_stack, link_type, project_url, thumbnail
       FROM projects
      WHERE member_id = :id
      ORDER BY sort_order ASC, id ASC'
);
$stmt->execute([':id' => $memberId]);
$memberProjects = $stmt->fetchAll();

// ---------- Project tim (member_id NULL) sebagai konteks kolaborasi ----------
$teamProjects = $pdo->query(
    'SELECT id, title, description, tech_stack, link_type, project_url, thumbnail
       FROM projects
      WHERE member_id IS NULL
      ORDER BY sort_order ASC, id ASC
      LIMIT 3'
)->fetchAll();

// ---------- Skill ----------
$stmt = $pdo->prepare(
    'SELECT name, level, category
       FROM skills
      WHERE member_id = :id
      ORDER BY category ASC, name ASC'
);
$stmt->execute([':id' => $memberId]);
$skills = $stmt->fetchAll();

$skillsByCategory = [];
foreach ($skills as $skill) {
    $skillsByCategory[$skill['category']][] = $skill;
}

// ---------- Sertifikasi ----------
$stmt = $pdo->prepare(
    'SELECT name, issuer, year, credential_url
       FROM certifications
      WHERE member_id = :id
      ORDER BY year DESC, id ASC'
);
$stmt->execute([':id' => $memberId]);
$certs = $stmt->fetchAll();

// ---------- Urutan anggota untuk navigasi prev/next ----------
$memberIds = array_map('intval', $pdo->query(
    'SELECT id FROM members ORDER BY sort_order ASC, id ASC'
)->fetchAll(PDO::FETCH_COLUMN));

$total      = count($memberIds);
$position   = (int) array_search($memberId, $memberIds, true);
$prevId     = $total > 1 ? $memberIds[($position - 1 + $total) % $total] : null;
$nextId     = $total > 1 ? $memberIds[($position + 1) % $total] : null;

$prevName = $nextName = '';
if ($prevId !== null) {
    $stmt = $pdo->prepare('SELECT name FROM members WHERE id = :id');
    $stmt->execute([':id' => $prevId]);
    $prevName = (string) $stmt->fetchColumn();
}
if ($nextId !== null) {
    $stmt = $pdo->prepare('SELECT name FROM members WHERE id = :id');
    $stmt->execute([':id' => $nextId]);
    $nextName = (string) $stmt->fetchColumn();
}

// Anggota lain untuk blok navigasi bawah
$otherMembers = array_values(array_filter(
    $pdo->query('SELECT id, name, role, photo, status FROM members ORDER BY sort_order ASC, id ASC')->fetchAll(),
    static fn(array $m): bool => (int) $m['id'] !== $memberId
));
foreach ($otherMembers as &$otherRow) {
    $otherRow['display_name'] = person_name($otherRow['name']);
}
unset($otherRow);

// ---------- Turunan tampilan ----------
// Nama dinormalkan: awal kata kapital, sisanya non-kapital (bukan kapital semua)
$displayName = person_name($member['name']);
$nameParts   = $displayName === '' ? [] : explode(' ', $displayName);
$firstName   = $nameParts[0] ?? $displayName;
$lastName    = count($nameParts) > 1 ? implode(' ', array_slice($nameParts, 1)) : '';
$initials    = initials($member['name']);
$jobPoints   = job_desc_points($member['job_desc'] ?? null);

$photoFile = !empty($member['photo']) ? __DIR__ . '/uploads/members/' . $member['photo'] : '';
$hasPhoto  = $photoFile !== '' && is_file($photoFile);
$photoUrl  = $hasPhoto ? base_url('uploads/members/' . $member['photo']) : '';

$githubUrl = valid_url($member['github_url'])
    ? $member['github_url']
    : ($member['github_username'] ? 'https://github.com/' . rawurlencode($member['github_username']) : '');

$pageTitle  = $displayName . ' — Profil Anggota';
$activePage = 'member';
$extraScripts = ['assets/member.js'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="relative">

    <!-- ===========================================================
         HERO PROFIL
         =========================================================== -->
    <section class="sky-day-hero relative overflow-hidden px-6 pb-24 pt-28 sm:pt-32">
        <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff -left-16 top-20 h-48 w-96"></div>
            <div class="sky-cloud-puff right-6 top-10 h-56 w-[26rem]" style="animation-delay:-7s;"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-6xl">

            <!-- Toolbar ringkas: kembali, counter anggota, navigasi -->
            <div class="flex flex-wrap items-center justify-between gap-3" data-aos="fade-up">
                <a href="index.php#team"
                   class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white/80 px-4 py-2 font-mono text-[11px] text-ink backdrop-blur transition-colors hover:border-emerald hover:text-emerald">
                    <span aria-hidden="true">&larr;</span>
                    Kembali ke Tim
                </a>

                <div class="flex items-center gap-2">
                    <div class="inline-flex items-center gap-2 rounded-full border border-line bg-white/85 px-3 py-1 shadow-sm backdrop-blur">
                        <span class="font-mono text-[9px] uppercase tracking-[0.18em] text-muted">Anggota</span>
                        <span class="font-display text-[12px] font-bold leading-none text-ink">
                            <?= e(str_pad((string) ($position + 1), 2, '0', STR_PAD_LEFT)) ?>
                            <span class="font-mono text-[10px] font-normal text-muted">/ <?= e(str_pad((string) $total, 2, '0', STR_PAD_LEFT)) ?></span>
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <?php if ($prevId !== null): ?>
                            <a href="member.php?id=<?= (int) $prevId ?>"
                               title="Sebelumnya: <?= e(person_name($prevName)) ?>"
                               aria-label="Anggota sebelumnya: <?= e(person_name($prevName)) ?>"
                               class="flex h-9 w-9 items-center justify-center rounded-full border border-line bg-white text-ink transition-colors hover:border-emerald hover:bg-emerald hover:text-white">&larr;</a>
                        <?php endif; ?>
                        <?php if ($nextId !== null): ?>
                            <a href="member.php?id=<?= (int) $nextId ?>"
                               title="Berikutnya: <?= e(person_name($nextName)) ?>"
                               aria-label="Anggota berikutnya: <?= e(person_name($nextName)) ?>"
                               class="flex h-9 w-9 items-center justify-center rounded-full border border-emerald bg-emerald text-white transition-colors hover:bg-ink">&rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Nama besar -->
            <div class="mt-10" data-aos="fade-up" data-aos-delay="60">
                <p class="font-mono text-[10px] uppercase tracking-[0.3em] text-emerald">
                    Profil Anggota &mdash; Confused man
                </p>
                <h1 class="mt-3 font-display text-[clamp(2.7rem,9vw,6.5rem)] font-bold leading-[0.9] tracking-tighter text-emerald">
                    <?= e($firstName) ?><?php if ($lastName !== ''): ?>
                        <span class="name-outline"><?= e($lastName) ?></span>
                    <?php endif; ?>
                </h1>
            </div>

            <!-- Grid editorial -->
            <div class="mt-10 grid gap-10 lg:grid-cols-12 lg:items-end">

                <!-- Kiri: role, ringkasan, bio, sosial -->
                <div class="space-y-5 lg:col-span-5" data-aos="fade-up" data-aos-delay="120">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border px-3 py-1 font-mono text-[10px] uppercase tracking-wider <?= e(status_class($member['status'])) ?>">
                            <?= e($member['status']) ?>
                        </span>
                        <?php if ($member['github_username']): ?>
                            <span class="font-mono text-[10px] text-muted">@<?= e($member['github_username']) ?></span>
                        <?php endif; ?>
                    </div>

                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.2em] text-emerald">
                            <?= e($member['role']) ?>
                        </p>
                        <h2 class="mt-2 font-display text-2xl font-semibold leading-snug tracking-tight text-ink">
                            Anggota Confused man &mdash; <?= e($displayName) ?>.
                        </h2>
                    </div>

                    <div class="h-px w-12 bg-emerald/40"></div>

                    <p class="font-body text-sm leading-relaxed text-muted">
                        <?= e($member['bio']) ?>
                    </p>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <?php if ($githubUrl): ?>
                            <a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener noreferrer"
                               class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">GitHub</a>
                        <?php endif; ?>
                        <?php if (valid_url($member['linkedin_url'])): ?>
                            <a href="<?= e($member['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer"
                               class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">LinkedIn</a>
                        <?php endif; ?>
                        <?php if (!empty($member['email'])): ?>
                            <a href="mailto:<?= e($member['email']) ?>"
                               class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">Email</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tengah: foto -->
                <div class="lg:col-span-4" data-aos="fade-up" data-aos-delay="180">
                    <figure class="relative mx-auto w-full max-w-xs lg:max-w-none">
                        <div class="overflow-hidden rounded-[2rem] border-2 border-ink/12 bg-sand shadow-xl">
                            <?php if ($hasPhoto): ?>
                                <img src="<?= e($photoUrl) ?>"
                                     alt="Foto <?= e($displayName) ?>"
                                     class="aspect-[4/5] w-full object-cover object-top">
                            <?php else: ?>
                                <div class="flex aspect-[4/5] w-full flex-col items-center justify-center bg-gradient-to-br from-sand via-alabaster to-white">
                                    <span class="font-display text-6xl font-bold tracking-tight text-emerald"><?= e($initials) ?></span>
                                    <span class="mt-2 font-mono text-[10px] uppercase tracking-widest text-muted">@<?= e($member['github_username'] ?: 'member') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($member['github_username']): ?>
                            <figcaption class="absolute bottom-3 left-3 rounded-full border border-ink/10 bg-white/90 px-2.5 py-1 font-mono text-[9px] uppercase tracking-[0.16em] text-ink backdrop-blur">
                                @<?= e($member['github_username']) ?>
                            </figcaption>
                        <?php endif; ?>
                    </figure>
                </div>

                <!-- Kanan: kesan & pesan -->
                <div class="lg:col-span-3" data-aos="fade-up" data-aos-delay="240">
                    <div class="relative rounded-2xl border border-line bg-white p-5 shadow-sm">
                        <div class="absolute right-4 top-4 flex h-10 w-10 rotate-12 items-center justify-center rounded-full border border-dashed border-emerald/40 font-mono text-[7px] font-medium uppercase tracking-widest text-emerald" aria-hidden="true">
                            STAMP
                        </div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Kesan &amp; Pesan</p>
                        <p class="mt-3 pr-9 font-mono text-[11px] leading-relaxed text-ink">
                            &ldquo;<?= e($member['kesan_pesan'] ?: 'Berkolaborasi membangun proyek Web Pemrograman ini dari perancangan database hingga presentasi.') ?>&rdquo;
                        </p>
                        <p class="mt-3 font-mono text-[10px] text-emerald">&mdash; <?= e($firstName) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Navigasi bagian (ringkas, menempel saat scroll) -->
    <nav class="sticky top-[72px] z-[90] border-y border-ink/10 bg-alabaster/85 backdrop-blur-md"
         aria-label="Navigasi profil">
        <div class="mx-auto flex max-w-6xl items-center gap-2 overflow-x-auto px-6 py-2.5 sm:justify-center">
            <?php
            $sectionLinks = [
                ['#jobdesk', 'Job Desk'],
                ['#github',  'GitHub'],
                ['#project', 'Project'],
                ['#skill',   'Skill'],
                ['#sertifikasi', 'Sertifikasi'],
            ];
            foreach ($sectionLinks as [$href, $label]):
            ?>
                <a href="<?= e($href) ?>"
                   class="shrink-0 rounded-full border border-line bg-white/70 px-3.5 py-1 font-mono text-[10px] uppercase tracking-wider text-muted transition-colors hover:border-emerald hover:text-emerald">
                    <?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>

    <!-- ===========================================================
         JOB DESK
         =========================================================== -->
    <?php if (!empty($jobPoints)): ?>
        <section id="jobdesk" class="sky-day-sand relative overflow-hidden px-6 py-16">
            <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
                <div class="sky-stars"></div>
                <div class="sky-cloud-puff right-10 top-10 h-48 w-96" style="animation-delay:-6s;"></div>
            </div>

            <div class="relative z-10 mx-auto max-w-6xl">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                    <div>
                        <p class="font-mono text-xs uppercase tracking-widest text-emerald">Job Desk</p>
                        <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                            Tanggung Jawab <?= e($firstName) ?>
                        </h2>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border border-emerald/25 bg-emerald/10 px-3.5 py-1.5 font-mono text-[10px] uppercase tracking-[0.16em] text-emerald sm:self-auto">
                        <?= e($member['role']) ?>
                    </span>
                </div>

                <ol class="mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3" data-aos="fade-up" data-aos-delay="60">
                    <?php foreach ($jobPoints as $idx => $point): ?>
                        <li class="flex gap-3.5 rounded-2xl border-2 border-ink/12 bg-white p-5 shadow-sm transition-colors hover:border-emerald">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald/10 font-mono text-[11px] font-semibold text-emerald" aria-hidden="true">
                                <?= e((string) ($idx + 1)) ?>
                            </span>
                            <p class="font-body text-sm leading-relaxed text-ink"><?= e($point) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===========================================================
         GITHUB ACTIVITY
         =========================================================== -->
    <section id="github" class="sky-day-white relative overflow-hidden px-6 py-20">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff -right-16 top-16 h-52 w-96" style="animation-delay:-5s;"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-6xl">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald">GitHub Activity</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        Jejak Kode di GitHub
                    </h2>
                </div>

                <?php if ($githubUrl): ?>
                    <a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border-2 border-ink/15 bg-white px-4 py-2 font-mono text-[11px] font-medium text-ink transition-colors hover:border-emerald hover:text-emerald sm:self-auto">
                        Buka Profil GitHub &nearr;
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($member['github_username']): ?>
                <div class="mt-8" data-member-github data-username="<?= e($member['github_username']) ?>" data-aos="fade-up">
                    <div class="rounded-3xl border-2 border-ink/12 bg-white p-5 shadow-sm sm:p-7">
                        <div class="flex items-center gap-2 font-body text-sm text-muted">
                            <span class="h-2 w-2 animate-pulse rounded-full bg-emerald"></span>
                            Memuat aktivitas GitHub @<?= e($member['github_username']) ?>&hellip;
                        </div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <div class="h-20 animate-pulse rounded-2xl bg-sand"></div>
                            <?php endfor; ?>
                        </div>
                        <div class="mt-4 h-36 animate-pulse rounded-2xl bg-sand"></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="mt-8 rounded-3xl border-2 border-dashed border-ink/15 bg-white/80 p-8 text-center" data-aos="fade-up">
                    <p class="font-display text-base font-semibold text-ink">Username GitHub belum diisi</p>
                    <p class="mt-1.5 font-body text-sm text-muted">
                        Tambahkan username GitHub lewat panel admin agar aktivitas koding tampil di halaman ini.
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===========================================================
         PROJECT
         =========================================================== -->
    <section id="project" class="sky-day-sand relative overflow-hidden px-6 py-20">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff left-10 top-12 h-48 w-96" style="animation-delay:-8s;"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-6xl">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                <div>
                    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Project</p>
                    <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                        Karya <?= e($firstName) ?>
                    </h2>
                </div>

                <a href="index.php?member=<?= (int) $member['id'] ?>#projects"
                   class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border-2 border-ink/15 bg-white px-4 py-2 font-mono text-[11px] font-medium text-ink transition-colors hover:border-emerald hover:text-emerald sm:self-auto">
                    Semua project di beranda &rarr;
                </a>
            </div>

            <p class="mt-3 max-w-2xl font-body text-sm leading-relaxed text-muted">
                Project yang dikerjakan secara individual. Klik kartu untuk membuka hasil karya, atau lihat
                keseluruhan katalog tim di beranda.
            </p>

            <?php if (empty($memberProjects)): ?>
                <div class="mt-8 rounded-3xl border-2 border-dashed border-ink/15 bg-white/80 p-8 text-center" data-aos="fade-up">
                    <p class="font-display text-base font-semibold text-ink">Belum ada project individual</p>
                    <p class="mt-1.5 font-body text-sm text-muted">
                        Project anggota dapat ditambahkan lewat panel admin dan otomatis muncul di sini.
                    </p>
                </div>
            <?php else: ?>
                <div class="mt-8 grid gap-5 md:grid-cols-2">
                    <?php foreach ($memberProjects as $idx => $p): ?>
                        <?php
                        $thumbPath = !empty($p['thumbnail']) ? __DIR__ . '/uploads/projects/' . $p['thumbnail'] : '';
                        $hasThumb  = $thumbPath !== '' && is_file($thumbPath);
                        $href      = valid_url($p['project_url']) ? $p['project_url'] : '#';
                        ?>
                        <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer"
                           data-aos="fade-up" data-aos-delay="<?= $idx * 70 ?>"
                           class="spotlight-card group flex flex-col justify-between overflow-hidden rounded-3xl border-2 border-ink/12 bg-white p-5 shadow-sm transition-all hover:-translate-y-1 hover:border-emerald hover:shadow-md">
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
                                    <span class="font-mono text-[10px] uppercase tracking-wider text-muted">Project Individual</span>
                                    <span class="rounded-full border px-2.5 py-0.5 font-mono text-[10px] uppercase tracking-wider <?= e(badge_class($p['link_type'])) ?>">
                                        <?= e($p['link_type']) ?>
                                    </span>
                                </div>

                                <h3 class="mt-2.5 font-display text-lg font-semibold leading-snug text-ink group-hover:text-emerald">
                                    <?= e($p['title']) ?>
                                </h3>
                                <p class="mt-1.5 line-clamp-3 font-body text-sm leading-relaxed text-muted">
                                    <?= e($p['description']) ?>
                                </p>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-3.5">
                                <div class="flex flex-wrap gap-1.5">
                                    <?php foreach (array_slice(array_map('trim', explode(',', $p['tech_stack'])), 0, 3) as $tech): ?>
                                        <?php if ($tech !== ''): ?>
                                            <span class="rounded-md border border-line bg-alabaster px-2 py-0.5 font-mono text-[10px] text-ink/80"><?= e($tech) ?></span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                                <span class="shrink-0 font-mono text-xs font-medium text-emerald transition-transform group-hover:translate-x-0.5">Buka &nearr;</span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($teamProjects)): ?>
                <div class="mt-12" data-aos="fade-up">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-ink/10 pt-6">
                        <h3 class="font-mono text-[11px] uppercase tracking-[0.18em] text-emerald">Dikerjakan Bersama Tim</h3>
                        <span class="font-mono text-[10px] text-muted"><?= count($teamProjects) ?> project</span>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <?php foreach ($teamProjects as $tp): ?>
                            <?php $tpHref = valid_url($tp['project_url']) ? $tp['project_url'] : '#'; ?>
                            <a href="<?= e($tpHref) ?>" target="_blank" rel="noopener noreferrer"
                               class="group flex items-start justify-between gap-3 rounded-2xl border border-line bg-white/80 p-4 transition-colors hover:border-emerald hover:bg-white">
                                <div class="min-w-0">
                                    <p class="truncate font-display text-sm font-semibold text-ink group-hover:text-emerald"><?= e($tp['title']) ?></p>
                                    <p class="mt-1 line-clamp-2 font-body text-xs leading-relaxed text-muted"><?= e($tp['description']) ?></p>
                                </div>
                                <span class="font-mono text-xs text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-emerald">&rarr;</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===========================================================
         SKILL & SERTIFIKASI
         =========================================================== -->
    <section id="skill" class="sky-day-hero relative overflow-hidden px-6 py-20">
        <div class="pointer-events-none absolute inset-0 z-0" aria-hidden="true">
            <div class="sky-stars"></div>
            <div class="sky-cloud-puff bottom-10 left-1/4 h-44 w-80" style="animation-delay:-10s;"></div>
        </div>

        <div class="relative z-10 mx-auto max-w-6xl">
            <div data-aos="fade-up">
                <p class="font-mono text-xs uppercase tracking-widest text-emerald">Kompetensi</p>
                <h2 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-4xl">
                    Skill &amp; Sertifikasi
                </h2>
            </div>

            <div class="mt-8 grid gap-6 lg:grid-cols-12">
                <!-- Skill -->
                <div class="rounded-3xl border-2 border-ink/12 bg-white p-6 shadow-sm lg:col-span-5" data-aos="fade-up">
                    <div class="flex items-center justify-between border-b-2 border-ink/10 pb-3">
                        <h3 class="font-mono text-[11px] uppercase tracking-[0.18em] text-emerald">Skill</h3>
                        <span class="font-mono text-[10px] text-muted"><?= count($skills) ?> item</span>
                    </div>

                    <?php if (empty($skills)): ?>
                        <p class="mt-4 font-body text-sm text-muted">Belum ada data skill.</p>
                    <?php else: ?>
                        <div class="mt-5 space-y-5">
                            <?php foreach ($skillsByCategory as $category => $items): ?>
                                <div>
                                    <p class="font-mono text-[9px] uppercase tracking-[0.18em] text-muted"><?= e($category) ?></p>
                                    <ul class="mt-2.5 space-y-3">
                                        <?php foreach ($items as $s): ?>
                                            <?php
                                            $levelWidth = ['Pemula' => 'w-1/3', 'Menengah' => 'w-2/3', 'Mahir' => 'w-full'][$s['level']] ?? 'w-1/2';
                                            ?>
                                            <li>
                                                <div class="flex items-center justify-between gap-3">
                                                    <span class="font-body text-sm text-ink"><?= e($s['name']) ?></span>
                                                    <span class="font-mono text-[9px] uppercase tracking-wider text-muted"><?= e($s['level']) ?></span>
                                                </div>
                                                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-line">
                                                    <div class="h-full rounded-full bg-emerald <?= $levelWidth ?>"></div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sertifikasi (area scroll) -->
                <div id="sertifikasi" class="rounded-3xl border-2 border-ink/12 bg-white p-6 shadow-sm lg:col-span-7" data-aos="fade-up" data-aos-delay="80">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b-2 border-ink/10 pb-3">
                        <h3 class="font-mono text-[11px] uppercase tracking-[0.18em] text-emerald">Sertifikasi</h3>
                        <span class="inline-flex items-center gap-1.5 font-mono text-[10px] text-muted">
                            <?= count($certs) ?> sertifikat
                            <?php if (count($certs) > 2): ?>
                                <span class="rounded-full border border-line bg-alabaster px-2 py-0.5 text-[9px]">scroll &darr;</span>
                            <?php endif; ?>
                        </span>
                    </div>

                    <?php if (empty($certs)): ?>
                        <p class="mt-4 font-body text-sm text-muted">Belum ada sertifikasi.</p>
                    <?php else: ?>
                        <div class="scroll-area mt-4 max-h-[23rem] space-y-2.5 overflow-y-auto pr-2"
                             tabindex="0" role="region" aria-label="Daftar sertifikasi (bisa di-scroll)">
                            <?php foreach ($certs as $c): ?>
                                <div class="flex items-start gap-3.5 rounded-2xl border border-line bg-alabaster/60 p-3.5 transition-colors hover:border-emerald/40 hover:bg-white">
                                    <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border border-emerald/20 bg-emerald/10">
                                        <span class="font-mono text-[7px] uppercase tracking-wider text-emerald">Tahun</span>
                                        <span class="font-display text-xs font-bold leading-tight text-emerald"><?= e((string) $c['year']) ?></span>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="font-body text-sm font-medium leading-snug text-ink"><?= e($c['name']) ?></p>
                                        <p class="mt-0.5 font-mono text-[10px] text-muted"><?= e($c['issuer']) ?></p>
                                    </div>

                                    <?php if (valid_url($c['credential_url'])): ?>
                                        <a href="<?= e($c['credential_url']) ?>" target="_blank" rel="noopener noreferrer"
                                           class="shrink-0 rounded-full border border-emerald/25 bg-emerald/10 px-2.5 py-1 font-mono text-[9px] uppercase tracking-wider text-emerald transition-colors hover:bg-emerald hover:text-white">
                                            Lihat
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ===========================================================
         ANGGOTA LAIN
         =========================================================== -->
    <?php if (!empty($otherMembers)): ?>
        <section class="sky-day-white relative overflow-hidden px-6 py-20">
            <div class="relative z-10 mx-auto max-w-6xl">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
                    <div>
                        <p class="font-mono text-xs uppercase tracking-widest text-emerald">Tim Kami</p>
                        <h2 class="mt-2 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">
                            Kenali Anggota Lain
                        </h2>
                    </div>
                    <a href="index.php#team"
                       class="inline-flex min-h-[24px] items-center font-mono text-[11px] text-muted transition-colors hover:text-emerald">
                        Lihat semua di beranda &rarr;
                    </a>
                </div>

                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <?php foreach ($otherMembers as $idx => $om): ?>
                        <?php
                        $omPhotoPath = !empty($om['photo']) ? __DIR__ . '/uploads/members/' . $om['photo'] : '';
                        $omHasPhoto  = $omPhotoPath !== '' && is_file($omPhotoPath);
                        ?>
                        <a href="member.php?id=<?= (int) $om['id'] ?>"
                           data-aos="fade-up" data-aos-delay="<?= $idx * 70 ?>"
                           class="group flex items-center gap-4 rounded-3xl border-2 border-ink/12 bg-alabaster p-3.5 transition-all hover:-translate-y-0.5 hover:border-emerald hover:bg-white hover:shadow-sm">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl border border-ink/10 bg-sand">
                                <?php if ($omHasPhoto): ?>
                                    <img src="<?= e(base_url('uploads/members/' . $om['photo'])) ?>"
                                         alt="Foto <?= e($om['display_name']) ?>"
                                         class="h-full w-full object-cover object-top"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="flex h-full w-full items-center justify-center font-display text-lg font-bold text-emerald">
                                        <?= e(initials($om['name'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-sm font-semibold text-ink group-hover:text-emerald"><?= e($om['display_name']) ?></p>
                                <p class="mt-0.5 truncate font-body text-xs text-muted"><?= e($om['role']) ?></p>
                            </div>

                            <span class="shrink-0 font-mono text-xs text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-emerald">&rarr;</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
