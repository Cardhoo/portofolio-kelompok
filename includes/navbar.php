<?php
/**
 * includes/navbar.php
 * ---------------------------------------------------------------
 * Navigasi utama:
 *   - Section beranda (#hero, #team, #projects, #journey, #tools)
 *     ditangani Lenis saat berada di index.php, atau mengarah ke
 *     index.php#... saat berada di halaman terpisah (gallery.php).
 *   - Galeri berada di halaman terpisah (gallery.php).
 *
 * CATATAN PENTING:
 * Tidak ada satu pun link, tombol, atau petunjuk menuju /admin
 * di sini — akses admin hanya lewat URL langsung /admin/login.php.
 * ---------------------------------------------------------------
 */

$isGalleryPage = ($activePage ?? 'hero') === 'gallery';
$isMemberPage  = ($activePage ?? 'hero') === 'member';
$isSeparatePage = $isGalleryPage || $isMemberPage;
$prefix        = $isSeparatePage ? 'index.php' : '';

$menu = [
    ['id' => 'hero',     'label' => 'Beranda',    'href' => $prefix . '#hero',     'scroll' => !$isSeparatePage],
    ['id' => 'team',     'label' => 'Tim',        'href' => $prefix . '#team',     'scroll' => !$isSeparatePage],
    ['id' => 'projects', 'label' => 'Project',    'href' => $prefix . '#projects', 'scroll' => !$isSeparatePage],
    ['id' => 'journey',  'label' => 'Perjalanan', 'href' => $prefix . '#journey',  'scroll' => !$isSeparatePage],
    ['id' => 'tools',    'label' => 'Tools',      'href' => $prefix . '#tools',    'scroll' => !$isSeparatePage],
    ['id' => 'gallery',  'label' => 'Galeri',     'href' => 'gallery.php',         'scroll' => false],
];
?>
<header class="fixed inset-x-0 top-0 z-[100] px-4 pt-4 sm:px-6">
    <nav class="mx-auto flex max-w-6xl items-center justify-between rounded-full border-2 border-ink/15 bg-alabaster/90 px-4 py-2.5 shadow-sm backdrop-blur-md sm:px-6"
         aria-label="Navigasi utama">

        <!-- Logotype -->
        <a href="<?= e($prefix . '#hero') ?>" <?= $isSeparatePage ? '' : 'data-scroll' ?>
           class="font-display text-sm font-semibold tracking-tight text-ink sm:text-base">
            Confused&nbsp;man<span class="text-emerald">.</span>
        </a>

        <!-- Menu desktop + tombol tema Siang/Malam di kanan -->
        <div class="flex items-center gap-3">
            <ul class="hidden items-center gap-1 md:flex">
                <?php foreach ($menu as $item): ?>
                    <?php
                    $isActive = ($item['id'] === 'gallery' && $isGalleryPage)
                        || ($item['id'] === 'team' && $isMemberPage);
                    $linkCls  = $isActive
                        ? 'bg-sand text-ink font-medium'
                        : 'text-muted hover:text-ink';
                    ?>
                    <li>
                        <a href="<?= e($item['href']) ?>"
                           <?= $item['scroll'] ? 'data-scroll data-nav-link="' . e($item['id']) . '"' : '' ?>
                           class="nav-link rounded-full px-3 py-1.5 font-body text-sm transition-colors <?= $linkCls ?>">
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <button type="button"
                    id="theme-toggle"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-ink/20 bg-white/80 text-ink transition-colors hover:border-emerald hover:text-emerald dark:bg-slate-800/90 dark:text-amber-300"
                    aria-label="Ganti mode terang atau gelap"
                    title="Mode Siang / Malam">
                <!-- Ikon Bulan (tampil di mode terang) -->
                <svg class="block h-4 w-4 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
                <!-- Ikon Matahari (tampil di mode gelap) -->
                <svg class="hidden h-4 w-4 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                </svg>
            </button>

            <button type="button"
                    id="nav-toggle"
                    class="flex h-9 w-9 items-center justify-center rounded-full border border-ink/20 text-ink md:hidden"
                    aria-expanded="false"
                    aria-controls="nav-mobile"
                    aria-label="Buka menu navigasi">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M2 4h12M2 8h12M2 12h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
    </nav>

    <!-- Menu mobile -->
    <div id="nav-mobile"
         class="mx-auto mt-2 hidden max-w-6xl overflow-hidden rounded-3xl border-2 border-ink/15 bg-alabaster/95 px-4 py-3 shadow-md backdrop-blur-md md:hidden">
        <ul class="flex flex-col gap-1">
            <?php foreach ($menu as $item): ?>
                <?php $isActive = ($item['id'] === 'gallery' && $isGalleryPage)
                    || ($item['id'] === 'team' && $isMemberPage); ?>
                <li>
                    <a href="<?= e($item['href']) ?>"
                       <?= $item['scroll'] ? 'data-scroll' : '' ?>
                       class="block rounded-2xl px-3 py-2 font-body text-sm transition-colors <?= $isActive ? 'bg-sand font-medium text-ink' : 'text-muted hover:bg-sand hover:text-ink' ?>">
                        <?= e($item['label']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</header>
