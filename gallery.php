<?php
/**
 * gallery.php
 * ---------------------------------------------------------------
 * Halaman khusus Galeri Kegiatan Tim (terpisah dari index.php).
 * Diakses melalui menu "Galeri" pada navbar.
 * Mendukung Lightbox untuk melihat foto ukuran penuh.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

$pageTitle  = 'Galeri Kegiatan — Confused man';
$activePage = 'gallery';

require_once __DIR__ . '/includes/header.php';

$activities = db()->query(
    'SELECT id, title, activity_date, description, image
       FROM activities
      ORDER BY activity_date DESC, id DESC'
)->fetchAll();

require_once __DIR__ . '/includes/navbar.php';
?>

<main class="sky-day-hero relative min-h-screen overflow-hidden px-6 pb-24 pt-28 sm:pt-32">
    <div class="pointer-events-none absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
        <div class="sky-stars"></div>
        <div class="sky-cloud-puff -left-16 top-16 h-48 w-96"></div>
        <div class="sky-cloud-puff right-10 top-24 h-52 w-96" style="animation-delay:-6s;"></div>
    </div>
    <div class="relative z-10 mx-auto max-w-6xl">
        <div class="flex flex-col gap-4 border-b-2 border-ink/10 pb-8 sm:flex-row sm:items-end sm:justify-between" data-aos="fade-up">
            <div>
                <p class="font-mono text-xs uppercase tracking-widest text-emerald">Galeri Kegiatan</p>
                <h1 class="mt-2 font-display text-3xl font-bold tracking-tight text-ink sm:text-5xl">
                    Dokumentasi Kerja Kelompok
                </h1>
                <p class="mt-3 max-w-xl font-body text-sm leading-relaxed text-muted sm:text-base">
                    Kumpulan momen diskusi, perancangan database, dan sesi pengembangan bersama. Klik foto untuk memperbesar dokumentasi.
                </p>
            </div>

            <a href="index.php"
               class="inline-flex shrink-0 items-center gap-2 self-start rounded-full border-2 border-ink/15 bg-white px-5 py-2.5 font-mono text-xs font-medium text-ink transition-colors hover:border-emerald hover:text-emerald sm:self-auto">
                &larr; Kembali ke Beranda
            </a>
        </div>

        <?php if (empty($activities)): ?>
            <div class="mt-12 rounded-3xl border-2 border-dashed border-ink/20 bg-white p-12 text-center shadow-sm" data-aos="fade-up">
                <p class="font-display text-lg font-semibold text-ink">Belum ada foto kegiatan yang diunggah.</p>
                <p class="mt-2 font-body text-sm text-muted">
                    Foto dokumentasi dapat ditambahkan melalui panel admin dan akan otomatis tampil di halaman ini.
                </p>
            </div>
        <?php else: ?>
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($activities as $idx => $act): ?>
                    <?php $imgUrl = base_url('uploads/activities/' . $act['image']); ?>
                    <article
                        data-activity-card
                        data-image="<?= e($imgUrl) ?>"
                        data-title="<?= e($act['title']) ?>"
                        data-date="<?= e(format_tanggal($act['activity_date'])) ?>"
                        data-desc="<?= e($act['description']) ?>"
                        data-aos="fade-up"
                        data-aos-delay="<?= ($idx % 3) * 80 ?>"
                        tabindex="0"
                        role="button"
                        aria-label="Lihat foto <?= e($act['title']) ?>"
                        class="group cursor-pointer overflow-hidden rounded-3xl border-2 border-ink/15 bg-white shadow-sm transition-all hover:-translate-y-1 hover:border-emerald hover:shadow-md">

                        <div class="aspect-[4/3] w-full overflow-hidden border-b-2 border-ink/10 bg-sand">
                            <img src="<?= e($imgUrl) ?>"
                                 alt="<?= e($act['title']) ?>"
                                 class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                 loading="lazy">
                        </div>

                        <div class="p-5">
                            <p class="font-mono text-[11px] font-medium text-emerald">
                                <?= e(format_tanggal($act['activity_date'])) ?>
                            </p>
                            <h2 class="mt-1 font-display text-base font-semibold text-ink group-hover:text-emerald">
                                <?= e($act['title']) ?>
                            </h2>
                            <p class="mt-1.5 line-clamp-2 font-body text-xs leading-relaxed text-muted">
                                <?= e($act['description']) ?>
                            </p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
