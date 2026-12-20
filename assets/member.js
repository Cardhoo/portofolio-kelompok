/**
 * assets/member.js
 * ---------------------------------------------------------------
 * Interaksi khusus halaman anggota (member.php):
 *   1. Ambil data GitHub dari api/get_github.php lalu render kartu
 *      statistik, grafik kontribusi, dan repo populer.
 *   2. Label "aktivitas terakhir" versi ramah bahasa Indonesia.
 *   3. Penanda bagian aktif pada navigasi lengket.
 * ---------------------------------------------------------------
 */

(function () {
  'use strict';

  const qs = (sel, root = document) => root.querySelector(sel);

  /** Escape teks sebelum masuk innerHTML */
  const esc = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');

  /** Pastikan URL hanya http/https sebelum dipasang ke href */
  const safeUrl = (url) => {
    if (!url) return '#';
    try {
      const parsed = new URL(url, window.location.origin);
      return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed.href : '#';
    } catch {
      return '#';
    }
  };

  /** ISO date -> "Aktif 2 hari lalu" */
  const relativeDays = (isoDate) => {
    if (!isoDate) return null;
    const then = new Date(isoDate);
    if (Number.isNaN(then.getTime())) return null;
    const days = Math.floor((Date.now() - then.getTime()) / 86400000);
    if (days <= 0) return 'Aktif hari ini';
    if (days === 1) return 'Aktif 1 hari lalu';
    if (days < 30) return `Aktif ${days} hari lalu`;
    const months = Math.floor(days / 30);
    if (months < 12) return `Aktif ${months} bulan lalu`;
    return `Aktif ${Math.floor(months / 12)} tahun lalu`;
  };

  const formatNumber = (n) => new Intl.NumberFormat('id-ID').format(Number(n) || 0);

  /** Kartu statistik kecil */
  const statCard = (label, value, hint) => `
    <div class="rounded-2xl border border-line bg-alabaster/70 px-4 py-3">
      <p class="font-mono text-[9px] uppercase tracking-[0.16em] text-muted">${esc(label)}</p>
      <p class="mt-1 font-display text-xl font-bold leading-none text-ink">${esc(value)}</p>
      ${hint ? `<p class="mt-1 font-mono text-[9px] text-emerald">${esc(hint)}</p>` : ''}
    </div>`;

  /** Render seluruh blok GitHub */
  function renderGithub(container, data) {
    const p = data.profile || {};
    const username = p.login || container.dataset.username || '';
    const repos = Array.isArray(data.repos) ? data.repos : [];
    const chartUrl = data.chart_url || `https://ghchart.rshah.org/0F766E/${encodeURIComponent(username)}`;
    const activity = relativeDays(data.last_activity_at) || 'Belum ada aktivitas publik';

    const totalStars = repos.reduce((sum, r) => sum + (Number(r.stars) || 0), 0);

    const reposHtml = repos.length
      ? repos
          .map(
            (r) => `
        <a href="${esc(safeUrl(r.html_url))}" target="_blank" rel="noopener noreferrer"
           class="group flex flex-col justify-between gap-3 rounded-2xl border border-line bg-white p-4 transition-colors hover:border-emerald/45 hover:shadow-sm">
          <div class="min-w-0">
            <p class="truncate font-mono text-xs font-medium text-ink group-hover:text-emerald">${esc(r.name)}</p>
            <p class="mt-1 line-clamp-2 font-body text-[11px] leading-relaxed text-muted">${esc(r.description || 'Tanpa deskripsi')}</p>
          </div>
          <div class="flex items-center justify-between font-mono text-[10px] text-muted">
            <span>${esc(r.language || 'Code')}</span>
            <span>&#9733; ${esc(String(r.stars ?? 0))}</span>
          </div>
        </a>`
          )
          .join('')
      : `<p class="font-body text-sm text-muted">Belum ada repository publik.</p>`;

    container.innerHTML = `
      <div class="overflow-hidden rounded-3xl border-2 border-ink/12 bg-white shadow-sm" data-github-card>
        <!-- Identitas -->
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-line px-5 py-4 sm:px-7">
          <div class="flex items-center gap-3.5">
            ${
              p.avatar_url
                ? `<img src="${esc(safeUrl(p.avatar_url))}" alt="Avatar ${esc(p.login)}" class="h-12 w-12 rounded-full border-2 border-line object-cover">`
                : `<div class="flex h-12 w-12 items-center justify-center rounded-full border-2 border-line bg-alabaster font-display text-sm font-bold text-emerald">${esc((username[0] || '?').toUpperCase())}</div>`
            }
            <div class="min-w-0">
              <p class="truncate font-display text-base font-semibold text-ink">${esc(p.name || username)}</p>
              <p class="flex flex-wrap items-center gap-x-2 font-mono text-[11px] text-muted">
                <span class="text-emerald">@${esc(username)}</span>
                <span class="h-1 w-1 rounded-full bg-line"></span>
                <span>${esc(activity)}</span>
              </p>
            </div>
          </div>

          <a href="${esc(safeUrl(p.html_url))}" target="_blank" rel="noopener noreferrer"
             class="rounded-full border border-emerald/30 bg-emerald/10 px-3.5 py-1.5 font-mono text-[11px] font-medium text-emerald transition-colors hover:bg-emerald hover:text-white">
            Profil GitHub &nearr;
          </a>
        </div>

        <!-- Statistik -->
        <div class="grid grid-cols-2 gap-3 px-5 py-5 sm:grid-cols-4 sm:px-7">
          ${statCard('Public Repo', formatNumber(p.public_repos))}
          ${statCard('Followers', formatNumber(p.followers))}
          ${statCard('Following', formatNumber(p.following))}
          ${statCard('Bintang Repo', formatNumber(totalStars), repos.length ? 'dari repo populer' : '')}
        </div>

        <!-- Grafik kontribusi -->
        <div class="px-5 pb-5 sm:px-7">
          <div class="flex items-center justify-between pb-2">
            <p class="font-mono text-[9px] uppercase tracking-[0.16em] text-muted">Kontribusi Setahun Terakhir</p>
            <span class="font-mono text-[9px] text-muted">${esc(activity)}</span>
          </div>
          <div class="overflow-x-auto rounded-2xl border border-line bg-alabaster/60 p-3">
            <img src="${esc(safeUrl(chartUrl))}"
                 alt="Grafik kontribusi GitHub ${esc(username)}"
                 class="min-w-[480px] w-full"
                 loading="lazy"
                 onerror="this.parentElement.style.display='none'">
          </div>
        </div>

        <!-- Repo populer -->
        <div class="border-t border-line bg-alabaster/40 px-5 py-5 sm:px-7">
          <p class="font-mono text-[9px] uppercase tracking-[0.16em] text-muted">Repository Populer</p>
          <div class="mt-3 grid gap-3 sm:grid-cols-3">${reposHtml}</div>
        </div>

        ${
          p.bio
            ? `<div class="border-t border-line px-5 py-3.5 font-body text-[11px] leading-relaxed text-muted sm:px-7">${esc(p.bio)}</div>`
            : ''
        }
      </div>`;
  }

  function renderGithubError(container, username, message) {
    container.innerHTML = `
      <div class="rounded-3xl border-2 border-dashed border-ink/15 bg-white/80 p-7 text-center">
        <p class="font-display text-base font-semibold text-ink">Aktivitas GitHub belum bisa dimuat</p>
        <p class="mx-auto mt-1.5 max-w-md font-body text-sm leading-relaxed text-muted">
          Data untuk <span class="font-mono text-ink">@${esc(username)}</span> tidak tersedia saat ini
          (${esc(message)}). Coba muat ulang halaman atau buka profil GitHub langsung.
        </p>
      </div>`;
  }

  async function loadGithub() {
    const container = qs('[data-member-github]');
    if (!container) return;

    const username = container.dataset.username || '';
    if (!username) return;

    try {
      const res = await fetch(`api/get_github.php?username=${encodeURIComponent(username)}`, {
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();
      if (!res.ok || !data.success) throw new Error(data.error || 'GitHub tidak tersedia');
      renderGithub(container, data);
    } catch (err) {
      renderGithubError(container, username, err.message || 'gagal memuat');
    }
  }

  /* Penanda bagian aktif pada navigasi lengket */
  function initSectionNav() {
    const links = Array.from(document.querySelectorAll('a[href^="#"]')).filter((a) =>
      document.querySelector(a.getAttribute('href'))
    );
    if (!links.length) return;

    const targets = links
      .map((link) => ({ link, section: document.querySelector(link.getAttribute('href')) }))
      .filter((item) => item.section);

    const setActive = (active) => {
      targets.forEach(({ link }) => {
        const on = link === active;
        link.classList.toggle('border-emerald', on);
        link.classList.toggle('bg-emerald/10', on);
        link.classList.toggle('text-emerald', on);
        link.classList.toggle('border-line', !on);
        link.classList.toggle('bg-white/70', !on);
        link.classList.toggle('text-muted', !on);
        if (on) link.setAttribute('aria-current', 'true');
        else link.removeAttribute('aria-current');
      });
    };

    const observer = new IntersectionObserver(
      () => {
        const top = innerHeight * 0.3;
        const bottom = innerHeight * 0.4;
        const hit = targets.filter(({ section }) => {
          const r = section.getBoundingClientRect();
          return r.top <= bottom && r.bottom >= top;
        });
        // Sertifikasi bersarang di dalam Skill: pakai bagian terdalam yang kena pita baca
        const deepest = hit.find((t) => !hit.some((o) => o !== t && t.section.contains(o.section)));
        if (deepest) setActive(deepest.link);
      },
      { rootMargin: '-30% 0px -60% 0px', threshold: 0 }
    );

    targets.forEach(({ section }) => observer.observe(section));
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
      loadGithub();
      initSectionNav();
    });
  } else {
    loadGithub();
    initSectionNav();
  }
})();
