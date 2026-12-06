<?php
/**
 * includes/footer.php
 * ---------------------------------------------------------------
 * Penutup halaman + semua script CDN:
 *   Lenis      -> smooth scroll
 *   AOS        -> animasi muncul
 *   VanillaTilt-> efek 3D pada kartu anggota
 *   Script app -> modal profil, lightbox galeri, filter project
 *
 * Sekali lagi: tidak ada tautan menuju admin di footer.
 * ---------------------------------------------------------------
 */
?>
<footer class="border-t border-line bg-alabaster px-6 py-10">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display text-lg font-semibold tracking-tight">
                Confused&nbsp;man<span class="text-emerald">.</span>
            </p>
            <p class="mt-2 max-w-md font-body text-sm leading-relaxed text-muted">
                Portofolio kelompok mata kuliah Web Pemrograman. Dibangun dengan PHP native,
                MySQL (PDO), dan Tailwind CSS.
            </p>
        </div>
        <div class="flex flex-col gap-1 font-mono text-xs text-muted sm:text-right">
            <span>&copy; <?= date('Y') ?> Confused man</span>
            <span>Empat anggota &middot; satu ruang kerja</span>
        </div>
    </div>
</footer>

<!-- =====================================================
     Modal Profil Anggota (Full-Screen Editorial Showcase)
     ===================================================== -->
<div id="profile-modal"
     class="fixed inset-0 z-[200] hidden opacity-0 transition-opacity duration-300"
     role="dialog"
     aria-modal="true"
     aria-labelledby="profile-modal-title">

    <!-- Backdrop -->
    <div id="profile-backdrop" class="absolute inset-0 bg-alabaster/95 backdrop-blur-md"></div>

    <!-- Scrollable Showcase Container -->
    <div id="profile-panel"
         class="relative z-10 h-full w-full overflow-y-auto px-4 py-6 sm:px-8 sm:py-8">
        <div id="profile-body" class="mx-auto max-w-6xl">
            <h2 id="profile-modal-title" class="sr-only">Profil Anggota</h2>
            <p id="profile-modal-role" class="sr-only"></p>
            <div class="flex min-h-[60vh] items-center justify-center gap-3 text-muted">
                <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-emerald"></span>
                <span class="font-body text-sm">Memuat profil anggota…</span>
            </div>
        </div>
    </div>
</div>

<!-- =====================================================
     Lightbox Galeri Kegiatan
     ===================================================== -->
<div id="lightbox"
     class="fixed inset-0 z-[200] hidden items-center justify-center bg-ink/80 p-4 backdrop-blur-sm"
     role="dialog"
     aria-modal="true"
     aria-labelledby="lightbox-title">
    <div class="relative w-full max-w-4xl">
        <button type="button"
                id="lightbox-close"
                class="absolute -top-11 right-0 flex h-9 w-9 items-center justify-center rounded-full border border-white/25 text-white/80 transition-colors hover:bg-white/10 hover:text-white"
                aria-label="Tutup galeri">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                <path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </button>
        <figure class="overflow-hidden rounded-2xl bg-alabaster">
            <img id="lightbox-img" src="" alt="" class="max-h-[68vh] w-full object-contain">
            <figcaption class="px-5 py-4">
                <p class="font-mono text-[11px] uppercase tracking-widest text-emerald" id="lightbox-date"></p>
                <h3 class="mt-1 font-display text-lg font-semibold" id="lightbox-title"></h3>
                <p class="mt-1 font-body text-sm leading-relaxed text-muted" id="lightbox-desc"></p>
            </figcaption>
        </figure>
    </div>
</div>

<!-- =====================================================
     Widget Live Chat CS (Pojok Kanan Bawah)
     ===================================================== -->
<div id="cs-widget" class="fixed bottom-5 right-5 z-[120] flex flex-col items-end gap-3">
    <!-- Panel Chat CS -->
    <div id="cs-panel"
         class="hidden w-[calc(100vw-2.5rem)] max-w-sm overflow-hidden rounded-3xl border-2 border-ink/15 bg-white shadow-2xl"
         role="dialog"
         aria-modal="false"
         aria-labelledby="cs-title">

        <div class="flex items-center justify-between border-b border-line bg-alabaster px-5 py-4">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-emerald/15 text-emerald">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
                        <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="cs-title" class="font-display text-sm font-bold text-ink">Chat Tim Confused man</h3>
                    <p class="flex items-center gap-1.5 font-mono text-[10px] text-emerald">
                        <span id="cs-presence-dot" class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald"></span>
                        <span id="cs-presence-text">Memeriksa status tim&hellip;</span>
                    </p>
                </div>
            </div>
            <button type="button" id="cs-close"
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-muted transition-colors hover:bg-sand hover:text-ink"
                    aria-label="Tutup chat CS">
                <svg width="12" height="12" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                    <path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </button>
        </div>

        <!-- Form Mulai Live Chat -->
        <form id="cs-form" class="space-y-3 p-5">
            <p class="font-body text-xs leading-relaxed text-muted">
                Ingin kolaborasi atau pesan jasa pembuatan web? Mulai obrolan langsung dengan tim kami di sini.
            </p>

            <div>
                <label for="cs-name" class="block font-mono text-[10px] uppercase tracking-wider text-muted">Nama *</label>
                <input type="text" id="cs-name" name="name" required maxlength="80" placeholder="Nama Anda"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-2 text-xs text-ink focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="cs-contact" class="block font-mono text-[10px] uppercase tracking-wider text-muted">WhatsApp / Email *</label>
                <input type="text" id="cs-contact" name="contact" required maxlength="120" placeholder="0812... / email@domain.com"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-2 text-xs text-ink focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="cs-topic" class="block font-mono text-[10px] uppercase tracking-wider text-muted">Keperluan</label>
                <select id="cs-topic" name="topic"
                        class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-2 text-xs text-ink focus:border-emerald focus:bg-white focus:outline-none">
                    <option value="Kolaborasi Project">Kolaborasi Project</option>
                    <option value="Jasa Pembuatan Web">Jasa Pembuatan Web</option>
                    <option value="Pertanyaan Umum">Pertanyaan Umum</option>
                </select>
            </div>

            <div>
                <label for="cs-message" class="block font-mono text-[10px] uppercase tracking-wider text-muted">Pesan *</label>
                <textarea id="cs-message" name="message" rows="3" required maxlength="1000" placeholder="Ceritakan singkat kebutuhan atau ide kolaborasi Anda..."
                          class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-2 text-xs text-ink focus:border-emerald focus:bg-white focus:outline-none"></textarea>
            </div>

            <div id="cs-feedback" class="hidden rounded-xl border px-3 py-2 font-body text-xs"></div>

            <button type="submit" id="cs-submit"
                    class="w-full rounded-full bg-ink px-4 py-2.5 font-mono text-xs font-medium text-alabaster transition-colors hover:bg-emerald disabled:opacity-50">
                Mulai Live Chat &rarr;
            </button>
        </form>

        <!-- Tampilan Room Live Chat 2-Arah -->
        <div id="cs-chat-view" class="hidden flex-col">
            <div class="flex items-center justify-between border-b border-line bg-alabaster/60 px-4 py-2 font-mono text-[10px] text-muted">
                <span id="cs-chat-meta" class="truncate">Live Chat Aktif</span>
                <button type="button" id="cs-new-chat" class="shrink-0 text-emerald hover:underline">Chat Baru</button>
            </div>

            <div id="cs-messages-list" class="h-64 space-y-2.5 overflow-y-auto bg-alabaster/30 p-4"></div>

            <div id="cs-chat-error" class="hidden border-t border-red-200 bg-red-50 px-4 py-1.5 font-body text-[11px] text-red-700"></div>

            <form id="cs-reply-form" class="flex items-center gap-2 border-t border-line bg-white p-3">
                <input type="text" id="cs-reply-input" required maxlength="1000" placeholder="Tulis pesan balasan..."
                       class="flex-1 rounded-full border border-line bg-alabaster px-3.5 py-2 text-xs text-ink focus:border-emerald focus:bg-white focus:outline-none">
                <button type="submit" id="cs-reply-submit"
                        class="shrink-0 rounded-full bg-ink px-4 py-2 font-mono text-[11px] font-medium text-alabaster transition-colors hover:bg-emerald disabled:opacity-50">
                    Kirim
                </button>
            </form>
        </div>
    </div>

    <!-- Tombol Ikon CS -->
    <button type="button" id="cs-toggle"
            aria-expanded="false"
            aria-controls="cs-panel"
            aria-label="Chat Tim"
            class="group flex items-center gap-2.5 rounded-full border-2 border-ink/15 bg-ink px-4 py-3 text-alabaster shadow-lg transition-all hover:-translate-y-0.5 hover:bg-emerald">
        <span class="relative flex h-5 w-5 items-center justify-center">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
                <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
            </svg>
            <span class="absolute -right-0.5 -top-0.5 h-2 w-2 rounded-full bg-emerald ring-2 ring-ink group-hover:ring-emerald"></span>
        </span>
        <span class="font-mono text-xs font-medium tracking-wide">Chat Tim</span>
    </button>
</div>

<!-- =====================================================
     Script CDN
     ===================================================== -->
<script src="https://unpkg.com/lenis@1.1.18/dist/lenis.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-tilt/1.8.1/vanilla-tilt.min.js"></script>

<!-- Script aplikasi -->
<script src="<?= base_url('assets/app.js') ?>?v=<?= filemtime(__DIR__ . '/../assets/app.js') ?>"></script>
</body>
</html>
