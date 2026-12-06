/**
 * assets/app.js
 * ---------------------------------------------------------------
 * Interaksi halaman publik:
 *   1. Lenis smooth scroll + anchor + menu mobile
 *   2. AOS (animasi muncul)
 *   3. VanillaTilt (kartu anggota)
 *   4. Modal profil (fetch api/get_member.php + api/get_github.php)
 *   5. Filter project
 *   6. Lightbox galeri
 *   7. Penanda menu aktif
 *   8. Fallback Spline 3D
 * ---------------------------------------------------------------
 */

/* Helper ---------------------------------------------------- */
const qs = (sel, root = document) => root.querySelector(sel);
const qsa = (sel, root = document) => Array.from(root.querySelectorAll(sel));

/** Escape teks sebelum masuk innerHTML */
function esc(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

/** Pastikan URL hanya http/https sebelum dipasang ke href */
function safeUrl(url) {
  if (!url) return '#';
  try {
    const parsed = new URL(url, window.location.origin);
    return parsed.protocol === 'http:' || parsed.protocol === 'https:' ? parsed.href : '#';
  } catch {
    return '#';
  }
}

/** ISO date -> "Aktif 2 hari lalu" */
function relativeDays(isoDate) {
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
}

/* 1. LENIS & NAVIGASI -------------------------------------- */
const lenis = window.Lenis
  ? new Lenis({
      duration: 1.25,
      easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
      smoothWheel: true,
      wheelMultiplier: 0.95,
    })
  : null;

if (lenis) {
  function raf(time) {
    lenis.raf(time);
    requestAnimationFrame(raf);
  }
  requestAnimationFrame(raf);
}

const navToggle = qs('#nav-toggle');
const navMobile = qs('#nav-mobile');

if (navToggle && navMobile) {
  navToggle.addEventListener('click', () => {
    const isHidden = navMobile.classList.toggle('hidden');
    navToggle.setAttribute('aria-expanded', String(!isHidden));
  });
}

function getSectionDocumentTop(target) {
  if (!target || target.id === 'hero') return 0;
  const sectionsList = qsa('main section.paper');
  if (!sectionsList.includes(target)) {
    return target.getBoundingClientRect().top + window.scrollY;
  }
  let y = 0;
  for (const sec of sectionsList) {
    if (sec === target) break;
    y += sec.offsetHeight;
  }
  return y;
}

qsa('[data-scroll]').forEach((link) => {
  link.addEventListener('click', (e) => {
    const href = link.getAttribute('href') || '';
    if (!href.startsWith('#')) return;
    const target = qs(href);
    if (!target) return;

    e.preventDefault();
    if (navMobile && !navMobile.classList.contains('hidden')) {
      navMobile.classList.add('hidden');
      navToggle?.setAttribute('aria-expanded', 'false');
    }

    const targetTop = getSectionDocumentTop(target);

    if (lenis) {
      lenis.scrollTo(targetTop);
    } else {
      window.scrollTo({ top: targetTop, behavior: 'smooth' });
    }
  });
});

/* 2. SCROLL REVEAL ANIMATION (Web Animations API + IntersectionObserver) */
function initScrollReveals() {
  const revealEls = qsa('[data-aos]');
  if (!revealEls.length || !('IntersectionObserver' in window)) return;

  const revealedSet = new WeakSet();
  const revealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        const el = entry.target;
        if (entry.isIntersecting) {
          if (revealedSet.has(el)) return;
          revealedSet.add(el);
          const delay = Math.min(360, Number(el.dataset.aosDelay || 0));
          // Gunakan fill: 'backwards' agar transform dilepas setelah selesai (tidak memblokir VanillaTilt)
          el.animate?.(
            [
              { opacity: 0, transform: 'translateY(24px) scale(0.985)' },
              { opacity: 1, transform: 'translateY(0) scale(1)' },
            ],
            {
              duration: 720,
              delay,
              easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
              fill: 'backwards',
            }
          );
        } else {
          revealedSet.delete(el);
        }
      });
    },
    { threshold: 0.1 }
  );

  revealEls.forEach((el) => revealObserver.observe(el));
}

// Jika halaman bukan index.php (tidak ada preloader), langsung aktifkan scroll reveal
if (!qs('#site-preloader')) {
  initScrollReveals();
}

/* 3. VANILLA TILT ------------------------------------------ */
if (window.VanillaTilt) {
  VanillaTilt.init(document.querySelectorAll('[data-tilt]'), {
    max: 6,
    speed: 500,
    glare: true,
    'max-glare': 0.12,
    scale: 1.015,
  });
}

/* ============================================================
   4. MODAL PROFIL (Full-Screen Editorial Showcase)
   ============================================================ */
const profileModal = qs('#profile-modal');
const profilePanel = qs('#profile-panel');
const profileBody  = qs('#profile-body');

let memberIdList = [];
let currentMemberId = null;

function openModal() {
  if (!profileModal) return;
  profileModal.classList.remove('hidden');
  document.body.style.overflow = 'hidden';
  lenis?.stop();
  requestAnimationFrame(() => profileModal.classList.add('opacity-100'));
}

function closeModal() {
  if (!profileModal) return;
  profileModal.classList.remove('opacity-100');
  document.body.style.overflow = '';
  lenis?.start();
  setTimeout(() => profileModal.classList.add('hidden'), 300);
}

qs('#profile-backdrop')?.addEventListener('click', closeModal);

function renderSkeleton() {
  profileBody.innerHTML = `
    <div class="mx-auto max-w-6xl animate-pulse space-y-6 pt-4">
      <div class="flex items-center justify-between">
        <div class="h-8 w-36 rounded-full bg-sand"></div>
        <div class="h-16 w-56 rounded-2xl bg-sand"></div>
      </div>
      <div class="h-72 rounded-3xl bg-sand"></div>
      <div class="grid gap-6 md:grid-cols-2">
        <div class="h-28 rounded-2xl bg-sand"></div>
        <div class="h-28 rounded-2xl bg-sand"></div>
      </div>
    </div>`;
}

/** Muat data GitHub dari api/get_github.php?username=... */
async function loadGithubCard(username) {
  const container = qs('[data-github-card]', profileBody);
  if (!container) return;

  try {
    const res = await fetch(`api/get_github.php?username=${encodeURIComponent(username)}`, {
      headers: { Accept: 'application/json' },
    });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.error || 'GitHub tidak tersedia');

    const p = data.profile || {};
    const activityLabel = relativeDays(data.last_activity_at) || 'Aktif di GitHub';
    const repos = Array.isArray(data.repos) ? data.repos : [];
    const chartUrl = data.chart_url || `https://ghchart.rshah.org/0F766E/${encodeURIComponent(username)}`;

    const reposHtml = repos.length
      ? `<div class="mt-4 grid gap-2 sm:grid-cols-3">
          ${repos
            .map(
              (r) => `
            <a href="${esc(safeUrl(r.html_url))}" target="_blank" rel="noopener noreferrer"
               class="rounded-xl border border-line bg-alabaster/70 p-2.5 transition-colors hover:border-emerald/40 hover:bg-white">
              <p class="truncate font-mono text-xs font-medium text-ink">${esc(r.name)}</p>
              <div class="mt-1 flex items-center justify-between font-mono text-[10px] text-muted">
                <span>${esc(r.language || 'Code')}</span>
                <span>&#9733; ${esc(String(r.stars ?? 0))}</span>
              </div>
            </a>`
            )
            .join('')}
        </div>`
      : '';

    container.innerHTML = `
      <div class="rounded-2xl border border-line bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            ${p.avatar_url ? `<img src="${esc(safeUrl(p.avatar_url))}" alt="Avatar ${esc(p.login)}" class="h-10 w-10 rounded-full border border-line object-cover">` : ''}
            <div>
              <p class="font-mono text-xs font-medium text-ink">@${esc(p.login || username)}</p>
              <p class="font-mono text-[11px] text-emerald">${esc(activityLabel)}</p>
            </div>
          </div>
          <div class="flex items-center gap-3">
            <div class="text-right font-mono text-[11px] text-muted">
              <span class="font-medium text-ink">${esc(String(p.public_repos ?? 0))}</span> repo &middot;
              <span class="font-medium text-ink">${esc(String(p.followers ?? 0))}</span> followers
            </div>
            <a href="${esc(safeUrl(p.html_url))}" target="_blank" rel="noopener noreferrer"
               class="rounded-full border border-emerald/30 bg-emerald/10 px-3 py-1 font-mono text-[11px] font-medium text-emerald transition-colors hover:bg-emerald hover:text-white">
              Profil GitHub
            </a>
          </div>
        </div>

        <div class="mt-4 overflow-x-auto rounded-xl border border-line/70 bg-alabaster/60 p-3">
          <img src="${esc(chartUrl)}"
               alt="Grafik kontribusi GitHub ${esc(username)}"
               class="min-w-[460px] w-full"
               loading="lazy"
               onerror="this.parentElement.style.display='none'">
        </div>

        ${reposHtml}
      </div>`;
  } catch (err) {
    container.innerHTML = `
      <div class="rounded-2xl border border-line bg-white/70 p-4 font-body text-xs text-muted">
        Aktivitas GitHub untuk <span class="font-mono text-ink">@${esc(username)}</span> sedang tidak dapat dimuat (${esc(err.message)}).
      </div>`;
  }
}

/** Animasi masuk kinetik menggunakan Web Animations API (WAAPI) */
function animateMemberStage(direction = 'next') {
  const stage = qs('#profile-stage', profileBody);
  if (!stage || typeof stage.animate !== 'function') return;

  const dir = direction === 'prev' ? -1 : 1;
  const leftEl = qs('.member-enter-left', stage);
  const rightEl = qs('.member-enter-right', stage);
  const portraitEl = qs('.member-enter-up', stage);
  const cards = qsa('.member-enter-card', stage);

  if (leftEl) {
    leftEl.animate(
      [
        { opacity: 0, transform: `translateX(${-160 * dir}px)`, letterSpacing: '0.18em', filter: 'blur(8px)' },
        { opacity: 1, transform: 'translateX(0)', letterSpacing: '-0.025em', filter: 'blur(0)' },
      ],
      { duration: 780, delay: 40, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'both' }
    );
  }

  if (rightEl) {
    rightEl.animate(
      [
        { opacity: 0, transform: `translateX(${160 * dir}px)`, letterSpacing: '0.18em', filter: 'blur(8px)' },
        { opacity: 1, transform: 'translateX(0)', letterSpacing: '-0.025em', filter: 'blur(0)' },
      ],
      { duration: 820, delay: 110, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'both' }
    );
  }

  if (portraitEl) {
    portraitEl.animate(
      [
        { opacity: 0, transform: 'translateY(110px) scale(0.84) rotate(-3deg)' },
        { opacity: 1, transform: 'translateY(0) scale(1) rotate(0deg)' },
      ],
      { duration: 850, delay: 60, easing: 'cubic-bezier(0.22, 1.28, 0.36, 1)', fill: 'both' }
    );
  }

  cards.forEach((card, i) => {
    card.animate(
      [
        { opacity: 0, transform: 'translateY(36px) scale(0.97)' },
        { opacity: 1, transform: 'translateY(0) scale(1)' },
      ],
      { duration: 680, delay: 180 + i * 90, easing: 'cubic-bezier(0.16, 1, 0.3, 1)', fill: 'both' }
    );
  });
}

/** Render isi lengkap modal profil (Editorial Showcase + Detail) */
function renderProfile(data, direction = 'next') {
  const m = data.member;
  if (Array.isArray(data.member_ids) && data.member_ids.length) {
    memberIdList = data.member_ids.map(Number);
  }
  currentMemberId = Number(m.id);

  const totalMembers = memberIdList.length || 4;
  const currentIdx = Math.max(0, memberIdList.indexOf(currentMemberId));
  const numStr = String(currentIdx + 1).padStart(2, '0');
  const totStr = String(totalMembers).padStart(2, '0');
  const progressPct = Math.round(((currentIdx + 1) / totalMembers) * 100);

  const prevId = memberIdList.length > 1
    ? memberIdList[(currentIdx - 1 + memberIdList.length) % memberIdList.length]
    : null;
  const nextId = memberIdList.length > 1
    ? memberIdList[(currentIdx + 1) % memberIdList.length]
    : null;

  // Pecah nama untuk tipografi besar atas & bawah
  const nameParts = (m.name || '').trim().split(/\s+/);
  const firstName = (nameParts[0] || '').toUpperCase();
  const restNameRaw = (nameParts.slice(1).join(' ') || firstName).toUpperCase();
  const splitIdx = Math.max(1, restNameRaw.length - 2);
  const restSolid = restNameRaw.slice(0, splitIdx);
  const restOutline = restNameRaw.slice(splitIdx);

  const mono = nameParts.map((w) => w[0]).slice(0, 2).join('').toUpperCase();

  const portrait = m.photo_url
    ? `<img src="${esc(m.photo_url)}"
            alt="Foto ${esc(m.name)}"
            class="h-72 w-56 rounded-3xl border-4 border-white object-cover shadow-2xl sm:h-80 sm:w-64">`
    : `<div class="flex h-72 w-56 flex-col items-center justify-center rounded-3xl border-4 border-white bg-gradient-to-br from-sand via-alabaster to-white shadow-2xl sm:h-80 sm:w-64">
         <span class="font-display text-6xl font-bold tracking-tight text-emerald">${esc(mono)}</span>
         <span class="mt-2 font-mono text-[11px] uppercase tracking-widest text-muted">@${esc(m.github_username || 'member')}</span>
       </div>`;

  const statusMap = {
    Mahasiswa: 'bg-teal-700/10 text-teal-800 border-teal-700/20',
    Bekerja:   'bg-emerald-700/10 text-emerald-800 border-emerald-700/20',
    Freelance: 'bg-amber-700/10 text-amber-800 border-amber-700/20',
  };
  const statusCls = statusMap[m.status] || 'bg-zinc-900/5 text-zinc-700 border-zinc-300';

  const socials = [
    m.github_url
      ? `<a href="${esc(safeUrl(m.github_url))}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">GitHub</a>`
      : '',
    m.linkedin_url
      ? `<a href="${esc(safeUrl(m.linkedin_url))}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">LinkedIn</a>`
      : '',
    m.email
      ? `<a href="mailto:${esc(m.email)}" class="rounded-full border border-line bg-white px-3.5 py-1.5 font-mono text-[11px] text-muted transition-colors hover:border-emerald hover:text-emerald">Email</a>`
      : '',
  ]
    .filter(Boolean)
    .join(' ');

  const impression = m.kesan_pesan
    ? esc(m.kesan_pesan)
    : 'Berkolaborasi membangun proyek Web Pemrograman ini dari perancangan database hingga presentasi.';

  const typeBadge = {
    Web:    'bg-teal-700/10 text-teal-800 border-teal-700/20',
    GitHub: 'bg-zinc-900/5 text-zinc-800 border-zinc-900/15',
    Tools:  'bg-amber-700/10 text-amber-800 border-amber-700/20',
  };

  const projectsHtml =
    Array.isArray(data.projects) && data.projects.length
      ? data.projects
          .map(
            (p) => `
        <a href="${esc(safeUrl(p.project_url))}" target="_blank" rel="noopener noreferrer"
           class="group flex items-start gap-3 rounded-2xl border border-line bg-white p-4 transition-colors hover:border-emerald/40 hover:shadow-sm">
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <h4 class="font-display text-sm font-semibold text-ink group-hover:text-emerald">${esc(p.title)}</h4>
              <span class="rounded-full border px-2 py-0.5 font-mono text-[10px] uppercase tracking-wider ${typeBadge[p.link_type] || ''}">${esc(p.link_type)}</span>
            </div>
            <p class="mt-1 line-clamp-2 font-body text-xs leading-relaxed text-muted">${esc(p.description)}</p>
            <p class="mt-2 font-mono text-[10px] uppercase tracking-wider text-muted/80">${esc(p.tech_stack)}</p>
          </div>
          <span class="font-mono text-xs text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-emerald">&rarr;</span>
        </a>`
          )
          .join('')
      : `<p class="font-body text-sm text-muted">Belum ada project individual.</p>`;

  const levelWidth = { Pemula: 'w-1/3', Menengah: 'w-2/3', Mahir: 'w-full' };

  const skillsHtml =
    Array.isArray(data.skills) && data.skills.length
      ? data.skills
          .map(
            (s) => `
        <li>
          <div class="flex items-center justify-between gap-3">
            <span class="font-body text-sm text-ink">${esc(s.name)}</span>
            <span class="font-mono text-[10px] uppercase tracking-wider text-muted">${esc(s.level)}</span>
          </div>
          <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-line">
            <div class="h-full rounded-full bg-emerald ${levelWidth[s.level] || 'w-1/2'}"></div>
          </div>
          <p class="mt-1 font-mono text-[10px] uppercase tracking-wider text-muted/70">${esc(s.category)}</p>
        </li>`
          )
          .join('')
      : `<li class="font-body text-sm text-muted">Belum ada data skill.</li>`;

  const certsHtml =
    Array.isArray(data.certs) && data.certs.length
      ? data.certs
          .map((c) => {
            const inner = `<div class="min-w-0">
                <p class="font-body text-sm font-medium text-ink">${esc(c.name)}</p>
                <p class="font-mono text-[11px] text-muted">${esc(c.issuer)} &middot; ${esc(String(c.year))}</p>
              </div>`;
            return c.credential_url
              ? `<a href="${esc(safeUrl(c.credential_url))}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-between gap-3 rounded-xl border border-line bg-white px-3.5 py-2.5 transition-colors hover:border-emerald/40">${inner}<span class="font-mono text-[10px] text-emerald">Lihat &rarr;</span></a>`
              : `<div class="flex items-center gap-3 rounded-xl border border-line bg-white px-3.5 py-2.5">${inner}</div>`;
          })
          .join('')
      : `<p class="font-body text-sm text-muted">Belum ada sertifikasi.</p>`;

  profileBody.innerHTML = `
    <h2 id="profile-modal-title" class="sr-only">${esc(m.name)}</h2>
    <p id="profile-modal-role" class="sr-only">${esc(m.role)}</p>

    <!-- TOP BAR: Identitas Studio & Counter Anggota + Navigasi -->
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div class="flex items-center gap-3">
        <span class="inline-flex items-center gap-2 rounded-full border border-line bg-white px-3.5 py-1.5 font-display text-xs font-semibold tracking-tight text-ink">
          <span class="h-2 w-2 rounded-full bg-emerald"></span>
          CONFUSED MAN
        </span>
        <span class="inline-flex items-center rounded-full border px-3 py-1 font-mono text-[10px] uppercase tracking-wider ${statusCls}">
          ${esc(m.status)}
        </span>
      </div>

      <div class="flex items-start gap-3">
        <div class="flex flex-col items-end gap-2">
          <div class="w-44 rounded-2xl border border-line bg-white px-4 py-3 shadow-sm sm:w-52">
            <p class="font-mono text-[10px] uppercase tracking-widest text-muted">Anggota</p>
            <div class="mt-0.5 flex items-baseline gap-1">
              <span class="font-display text-2xl font-bold text-ink">${numStr}</span>
              <span class="font-mono text-xs text-muted">/ ${totStr}</span>
            </div>
            <div class="mt-2 h-1 w-full overflow-hidden rounded-full bg-sand">
              <div class="h-full rounded-full bg-emerald transition-all duration-500" style="width: ${progressPct}%"></div>
            </div>
            <p class="mt-1.5 truncate font-mono text-[10px] uppercase tracking-wider text-muted">${esc(m.role)}</p>
          </div>

          <div class="flex items-center gap-2">
            <span class="hidden font-mono text-[11px] text-muted sm:inline">Geser untuk anggota lain</span>
            <button type="button" id="profile-prev" ${prevId ? '' : 'disabled'}
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-line bg-white text-ink transition-colors hover:border-emerald hover:bg-emerald hover:text-white disabled:opacity-40"
                    aria-label="Anggota sebelumnya">&larr;</button>
            <button type="button" id="profile-next" ${nextId ? '' : 'disabled'}
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald text-white transition-colors hover:bg-ink disabled:opacity-40"
                    aria-label="Anggota berikutnya">&rarr;</button>
          </div>
        </div>

        <button type="button" id="profile-close"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-line bg-white text-muted shadow-sm transition-colors hover:border-ink hover:text-ink"
                aria-label="Tutup profil">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
            <path d="M2 2l10 10M12 2L2 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- EDITORIAL STAGE: Nama Split Animasi + Foto Tengah + Role Kiri + Postcard Kesan & Pesan -->
    <div id="profile-stage" class="relative mt-6 overflow-hidden rounded-[2rem] border border-line bg-gradient-to-br from-white via-alabaster to-sand/70 p-6 sm:p-10">
      <!-- Tipografi Nama Raksasa di Latar -->
      <div class="pointer-events-none select-none">
        <p class="member-enter-left font-display text-5xl font-bold leading-none tracking-tight text-emerald/85 sm:text-7xl lg:text-[5.5rem]">
          ${esc(firstName)}
        </p>
      </div>

      <div class="relative mt-4 grid items-center gap-8 lg:grid-cols-12">
        <!-- Kolom Kiri: Role di Tim & Bio -->
        <div class="member-enter-card order-2 space-y-4 lg:order-1 lg:col-span-4">
          <div>
            <p class="font-mono text-[11px] uppercase tracking-widest text-emerald">${esc(m.role)}</p>
            <h3 class="mt-2 font-display text-xl font-bold leading-snug text-ink">
              Anggota Confused man &mdash; ${esc(m.name)}.
            </h3>
          </div>
          <div class="h-px w-10 bg-emerald/40"></div>
          <p class="font-body text-sm leading-relaxed text-muted">
            ${esc(m.bio)}
          </p>
          <div class="flex flex-wrap gap-2 pt-1">${socials}</div>
        </div>

        <!-- Kolom Tengah: Foto Anggota + Nama Belakang Melintas -->
        <div class="relative order-1 flex flex-col items-center justify-center py-2 lg:order-2 lg:col-span-4">
          <div class="member-enter-up relative z-10">
            ${portrait}
          </div>
          <p class="member-enter-right pointer-events-none relative z-20 -mt-8 select-none text-center font-display text-4xl font-bold leading-none tracking-tight text-ink sm:text-5xl lg:text-6xl">
            <span>${esc(restSolid)}</span><span class="text-stroke-ink">${esc(restOutline)}</span>
          </p>
        </div>

        <!-- Kolom Kanan Bawah: Kartu Postcard KESAN & PESAN -->
        <div class="member-enter-card order-3 lg:col-span-4 lg:self-end">
          <div class="relative rounded-2xl border border-line bg-white p-5 shadow-sm">
            <!-- Stempel / Postmark -->
            <div class="absolute right-4 top-4 flex h-11 w-11 rotate-12 items-center justify-center rounded-full border border-dashed border-emerald/40 font-mono text-[8px] font-medium uppercase tracking-widest text-emerald/70">
              STAMP
            </div>
            <p class="font-mono text-[10px] uppercase tracking-widest text-muted">Kesan &amp; Pesan</p>
            <p class="mt-3 pr-8 font-mono text-xs leading-relaxed text-ink">
              &ldquo;${impression}&rdquo;
            </p>
            <p class="mt-3 font-mono text-[10px] text-emerald">&mdash; ${esc(firstName)}</p>
          </div>
        </div>
      </div>
    </div>

    <!-- BAGIAN LANJUTAN: GitHub Activity, Project Individual, Skill & Sertifikasi -->
    <div class="mt-8 space-y-8 pb-8">
      <section>
        <h3 class="font-display text-sm font-semibold uppercase tracking-wider text-ink">GitHub Activity</h3>
        ${
          m.github_username
            ? `<div data-github-card class="mt-3"><div class="flex items-center gap-2 font-body text-sm text-muted"><span class="h-2 w-2 animate-pulse rounded-full bg-emerald"></span> Memuat aktivitas GitHub...</div></div>`
            : `<p class="mt-2 font-body text-sm text-muted">Username GitHub belum diisi.</p>`
        }
      </section>

      <section>
        <h3 class="font-display text-sm font-semibold uppercase tracking-wider text-ink">Project Individual</h3>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">${projectsHtml}</div>
      </section>

      <div class="grid gap-8 lg:grid-cols-2">
        <section>
          <h3 class="font-display text-sm font-semibold uppercase tracking-wider text-ink">Skill</h3>
          <ul class="mt-3 grid gap-4 sm:grid-cols-2">${skillsHtml}</ul>
        </section>

        <section>
          <h3 class="font-display text-sm font-semibold uppercase tracking-wider text-ink">Sertifikasi</h3>
          <div class="mt-3 space-y-2.5">${certsHtml}</div>
        </section>
      </div>
    </div>`;

  // Picu animasi masuk kinetik
  animateMemberStage(direction);

  // Pasang event listener untuk tombol Close, Prev, dan Next
  qs('#profile-close')?.addEventListener('click', closeModal);
  if (prevId) {
    qs('#profile-prev')?.addEventListener('click', () => openProfile(prevId, true, 'prev'));
  }
  if (nextId) {
    qs('#profile-next')?.addEventListener('click', () => openProfile(nextId, true, 'next'));
  }
}

/** Buka profil anggota: fetch api/get_member.php?id=... */
async function openProfile(memberId, isSwitch = false, direction = 'next') {
  if (!isSwitch) {
    openModal();
  }
  renderSkeleton();
  if (profilePanel) profilePanel.scrollTop = 0;

  try {
    const res = await fetch(`api/get_member.php?id=${encodeURIComponent(memberId)}`, {
      headers: { Accept: 'application/json' },
    });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.error || 'Gagal memuat');

    renderProfile(data, direction);
    if (data.member?.github_username) {
      loadGithubCard(data.member.github_username);
    }
  } catch (err) {
    profileBody.innerHTML = `<div class="rounded-2xl border border-red-200 bg-white p-6"><p class="font-body text-sm text-red-700">Gagal memuat data anggota. ${esc(err.message)}</p></div>`;
  }
}

/* Klik kartu anggota -> buka modal */
qsa('[data-member-id]').forEach((card) => {
  const trigger = () => openProfile(card.dataset.memberId);
  card.addEventListener('click', trigger);
  card.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      trigger();
    }
  });
});

/* ============================================================
   5. FILTER PROJECT
   ============================================================ */
const filterButtons = qsa('[data-filter-btn]');
const projectCards  = qsa('[data-project-card]');

filterButtons.forEach((btn) => {
  btn.addEventListener('click', () => {
    const filter = btn.dataset.filterBtn;

    filterButtons.forEach((b) => {
      const active = b === btn;
      b.classList.toggle('bg-ink', active);
      b.classList.toggle('text-alabaster', active);
      b.classList.toggle('border-ink', active);
      b.classList.toggle('bg-white/70', !active);
      b.classList.toggle('text-muted', !active);
      b.classList.toggle('border-line', !active);
      b.setAttribute('aria-pressed', String(active));
    });

    projectCards.forEach((card) => {
      const owner = card.dataset.owner || '';
      const visible = filter === 'all' || owner === filter;
      card.classList.toggle('hidden', !visible);
    });

    updatePaperStickyTop();
  });
});

/* ============================================================
   6. LIGHTBOX GALERI
   ============================================================ */
const lightbox      = qs('#lightbox');
const lightboxImg   = qs('#lightbox-img');
const lightboxDate  = qs('#lightbox-date');
const lightboxTitle = qs('#lightbox-title');
const lightboxDesc  = qs('#lightbox-desc');

function openLightbox(card) {
  if (!lightbox) return;
  lightboxImg.src = card.dataset.image || '';
  lightboxImg.alt = card.dataset.title || 'Foto kegiatan tim';
  lightboxDate.textContent = card.dataset.date || '';
  lightboxTitle.textContent = card.dataset.title || '';
  lightboxDesc.textContent = card.dataset.desc || '';

  lightbox.classList.remove('hidden');
  lightbox.classList.add('flex');
  document.body.style.overflow = 'hidden';
  lenis?.stop();
}

function closeLightbox() {
  if (!lightbox) return;
  lightbox.classList.add('hidden');
  lightbox.classList.remove('flex');
  lightboxImg.src = '';
  document.body.style.overflow = '';
  lenis?.start();
}

qsa('[data-activity-card]').forEach((card) => {
  const trigger = () => openLightbox(card);
  card.addEventListener('click', trigger);
  card.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') {
      e.preventDefault();
      trigger();
    }
  });
});

qs('#lightbox-close')?.addEventListener('click', closeLightbox);
lightbox?.addEventListener('click', (e) => {
  if (e.target === lightbox) closeLightbox();
});

document.addEventListener('keydown', (e) => {
  const modalOpen = profileModal && !profileModal.classList.contains('hidden');
  if (e.key === 'Escape') {
    if (modalOpen) closeModal();
    if (lightbox && !lightbox.classList.contains('hidden')) closeLightbox();
    return;
  }
  if (modalOpen && memberIdList.length > 1 && currentMemberId !== null) {
    const idx = memberIdList.indexOf(currentMemberId);
    if (e.key === 'ArrowLeft') {
      openProfile(memberIdList[(idx - 1 + memberIdList.length) % memberIdList.length], true, 'prev');
    } else if (e.key === 'ArrowRight') {
      openProfile(memberIdList[(idx + 1) % memberIdList.length], true, 'next');
    }
  }
});

/* ============================================================
   7. PENANDA MENU AKTIF + PROGRESS BAR
   ============================================================ */
const navLinks = qsa('[data-nav-link]');
const sections = qsa('main section[id]');
const scrollProgressEl = qs('#scroll-progress');

function updateActiveNav() {
  if (scrollProgressEl) {
    const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
    const pct = maxScroll > 0 ? Math.min(100, Math.max(0, (window.scrollY / maxScroll) * 100)) : 0;
    scrollProgressEl.style.width = `${pct.toFixed(2)}%`;
  }

  if (!sections.length || !navLinks.length) return;
  let currentId = sections[0].id;
  for (const sec of sections) {
    if (sec.getBoundingClientRect().top <= 140) {
      currentId = sec.id;
    }
  }

  navLinks.forEach((link) => {
    const isActive = link.dataset.navLink === currentId;
    link.classList.toggle('bg-sand', isActive);
    link.classList.toggle('text-ink', isActive);
    link.classList.toggle('font-medium', isActive);
    link.classList.toggle('text-muted', !isActive);
  });
}

if (sections.length || scrollProgressEl) {
  updateActiveNav();
  window.addEventListener('scroll', updateActiveNav, { passive: true });
}

/* Cursor-tracking spotlight pada .spotlight-card */
qsa('.spotlight-card').forEach((card) => {
  card.addEventListener('mousemove', (e) => {
    const rect = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${e.clientX - rect.left}px`);
    card.style.setProperty('--my', `${e.clientY - rect.top}px`);
  });
});

/* ============================================================
   0. PRELOADER VERIFIKASI TRAFIK & MEMUAT ASET
   ============================================================ */
const preloader      = qs('#site-preloader');
const preloaderBar   = qs('#preloader-bar');
const preloaderPct   = qs('#preloader-percent');

function finishPreloader(onDone) {
  if (!preloader) {
    onDone?.();
    return;
  }
  preloader.style.opacity = '0';
  preloader.style.transform = 'translateY(-16px)';
  document.body.style.overflow = '';
  lenis?.start();
  setTimeout(() => {
    preloader.classList.add('hidden');
    onDone?.();
  }, 450);
}

function runPreloader(onDone) {
  if (!preloader) {
    onDone?.();
    return;
  }

  // Jika sudah ditandai skip-preloader di <head> (berpindah dari gallery.php), langsung lewati
  if (document.documentElement.classList.contains('skip-preloader')) {
    preloader.classList.add('hidden');
    onDone?.();
    return;
  }

  document.body.style.overflow = 'hidden';
  lenis?.stop();

  const step1 = qs('[data-preload-step="1"]', preloader);
  const step2 = qs('[data-preload-step="2"]', preloader);
  const step3 = qs('[data-preload-step="3"]', preloader);

  const markDone = (stepEl) => {
    if (!stepEl) return;
    stepEl.classList.remove('opacity-50');
    const st = qs('.preload-status', stepEl);
    if (st) {
      st.textContent = 'Selesai';
      st.className = 'preload-status font-semibold text-emerald';
    }
  };

  const markActive = (stepEl) => {
    if (!stepEl) return;
    stepEl.classList.remove('opacity-50');
    const st = qs('.preload-status', stepEl);
    if (st) {
      st.textContent = 'Proses...';
      st.className = 'preload-status text-emerald';
    }
  };

  let pct = 0;
  let pageLoaded = document.readyState === 'complete';
  window.addEventListener('load', () => { pageLoaded = true; }, { once: true });

  const timer = setInterval(() => {
    pct = Math.min(pageLoaded ? 100 : 96, pct + 1);
    if (preloaderBar) preloaderBar.style.width = `${pct}%`;
    if (preloaderPct) preloaderPct.textContent = `${pct}%`;

    if (pct >= 33) {
      markDone(step1);
      markActive(step2);
    }
    if (pct >= 67) {
      markDone(step2);
      markActive(step3);
    }
    if (pct >= 100) {
      markDone(step3);
      clearInterval(timer);
      setTimeout(() => finishPreloader(onDone), 450);
    }
  }, 95);

  // Pengaman maksimal 12 detik agar tidak pernah macet
  setTimeout(() => {
    if (!preloader.classList.contains('hidden')) {
      clearInterval(timer);
      if (preloaderBar) preloaderBar.style.width = '100%';
      if (preloaderPct) preloaderPct.textContent = '100%';
      markDone(step1);
      markDone(step2);
      markDone(step3);
      finishPreloader(onDone);
    }
  }, 12000);
}

/* ============================================================
   8. HERO ENTRANCE ANIMATION + SPLINE 3D + PAPER STACKING DEPTH
   ============================================================ */
const heroCopy = qs('#hero-copy');
const heroLines = qsa('.hero-line', heroCopy || document);

function animateHero() {
  if (!heroLines.length || typeof heroLines[0].animate !== 'function') return;
  heroLines.forEach((el, idx) => {
    el.animate(
      [
        { opacity: 0, transform: 'translateY(40px)', filter: 'blur(6px)' },
        { opacity: 1, transform: 'translateY(0)', filter: 'blur(0)' },
      ],
      {
        duration: 780,
        delay: idx * 110,
        easing: 'cubic-bezier(0.16, 1, 0.3, 1)',
        fill: 'both',
      }
    );
  });
}

if (heroCopy && heroLines.length) {
  let heroCovered = false;
  runPreloader(() => {
    initScrollReveals();
    if (window.scrollY < 100) animateHero();
  });

  const teamSection = qs('#team');
  if (teamSection) {
    const checkHeroReentry = () => {
      const teamTop = teamSection.getBoundingClientRect().top;
      const vh = window.innerHeight;
      if (teamTop < vh * 0.45) {
        heroCovered = true;
      } else if (heroCovered && teamTop > vh * 0.8) {
        heroCovered = false;
        animateHero();
      }
    };
    window.addEventListener('scroll', checkHeroReentry, { passive: true });
  }

  qsa('a[href="#hero"]').forEach((link) => {
    link.addEventListener('click', () => {
      heroCovered = false;
      setTimeout(animateHero, 180);
    });
  });
}

// Tandai skip_preloader_once saat klik tautan dari gallery.php kembali ke index.php
if (window.location.pathname.endsWith('gallery.php')) {
  qsa('a[href^="index.php"]').forEach((link) => {
    link.addEventListener('click', () => {
      try {
        sessionStorage.setItem('skip_preloader_once', '1');
      } catch {}
    });
  });
}

/* ============================================================
   9. HERO SPOTLIGHT TIM INTERAKTIF
   ============================================================ */
const spotlightWidget   = qs('#hero-spotlight-widget');
const spotlightTabs     = qsa('[data-spotlight-tab]');
const spotlightAvatar   = qs('#spotlight-avatar');
const spotlightName     = qs('#spotlight-name');
const spotlightStatus   = qs('#spotlight-status');
const spotlightRole     = qs('#spotlight-role');
const spotlightBio      = qs('#spotlight-bio');
const spotlightOpenBtn  = qs('#spotlight-open-profile');
const spotlightProjBtn  = qs('#spotlight-filter-projects');

if (spotlightTabs.length && spotlightOpenBtn && spotlightProjBtn) {
  const statusStyles = {
    Mahasiswa: 'bg-teal-700/10 text-teal-800 border-teal-700/20',
    Bekerja:   'bg-emerald-700/10 text-emerald-800 border-emerald-700/20',
    Freelance: 'bg-amber-700/10 text-amber-800 border-amber-700/20',
  };

  let currentSpotlightIdx = 0;
  let spotlightPaused = false;

  const activateSpotlightTab = (idx, animateSlide = true) => {
    const tab = spotlightTabs[idx];
    if (!tab) return;
    currentSpotlightIdx = idx;

    spotlightTabs.forEach((t, tIdx) => {
      const active = tIdx === idx;
      t.setAttribute('aria-selected', String(active));
      t.classList.toggle('border-ink', active);
      t.classList.toggle('bg-ink', active);
      t.classList.toggle('text-alabaster', active);
      t.classList.toggle('border-line', !active);
      t.classList.toggle('bg-alabaster', !active);
      t.classList.toggle('text-muted', !active);
    });

    const { id, name, role, bio, status, initials, photo, github } = tab.dataset;
    if (spotlightName) spotlightName.textContent = name || '';
    if (spotlightRole) spotlightRole.textContent = role || '';
    if (spotlightBio) spotlightBio.textContent = bio || '';
    if (spotlightStatus) {
      spotlightStatus.textContent = status || '';
      spotlightStatus.className = `rounded-full border px-2.5 py-0.5 font-mono text-[10px] uppercase ${statusStyles[status] || 'bg-zinc-900/5 text-zinc-700 border-zinc-300'}`;
    }
    if (spotlightAvatar) {
      const isPng = (photo || '').toLowerCase().endsWith('.png');
      const backdrop = '<div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl border-2 border-ink/10 bg-gradient-to-br from-sand via-alabaster to-emerald/15 shadow-inner"></div>';

      let innerHtml = '';
      if (photo && isPng) {
        innerHtml = `${backdrop}<img src="${esc(photo)}" alt="Foto 3D ${esc(name)}" style="transform: translateZ(26px);" class="relative z-10 h-[108%] w-auto object-contain object-bottom drop-shadow-[0_18px_28px_rgba(24,24,27,0.28)]">`;
      } else if (photo) {
        innerHtml = `${backdrop}<div class="relative z-10 h-full w-full overflow-hidden rounded-2xl border-2 border-ink/10"><img src="${esc(photo)}" alt="Foto ${esc(name)}" class="h-full w-full object-cover object-top"></div>`;
      } else {
        innerHtml = `${backdrop}<div class="relative z-10 flex h-full w-full flex-col items-center justify-center rounded-2xl border-2 border-ink/10 text-center">
             <span class="font-display text-5xl font-bold tracking-tight text-emerald">${esc(initials || '')}</span>
             <span class="mt-2 rounded-full border border-ink/10 bg-white/90 px-3 py-0.5 font-mono text-[10px] uppercase tracking-widest text-muted">@${esc(github || 'member')}</span>
           </div>`;
      }

      spotlightAvatar.innerHTML = innerHtml;

      if (animateSlide) {
        spotlightAvatar.animate?.(
          [
            { opacity: 0, transform: 'translateZ(34px) translateX(36px) scale(0.96)' },
            { opacity: 1, transform: 'translateZ(34px) translateX(0) scale(1)' },
          ],
          { duration: 420, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' }
        );
      }
    }

    spotlightOpenBtn.dataset.targetId = id || '';
    spotlightProjBtn.dataset.targetOwner = `member-${id || ''}`;
  };

  let autoLoopTimer = setInterval(() => {
    if (!spotlightPaused) {
      activateSpotlightTab((currentSpotlightIdx + 1) % spotlightTabs.length, true);
    }
  }, 5000);

  const resetAutoLoop = () => {
    clearInterval(autoLoopTimer);
    autoLoopTimer = setInterval(() => {
      if (!spotlightPaused) {
        activateSpotlightTab((currentSpotlightIdx + 1) % spotlightTabs.length, true);
      }
    }, 5000);
  };

  spotlightTabs.forEach((tab, idx) => {
    tab.addEventListener('click', () => {
      activateSpotlightTab(idx, true);
      resetAutoLoop();
    });
  });

  if (spotlightWidget) {
    spotlightWidget.addEventListener('mouseenter', () => { spotlightPaused = true; });
    spotlightWidget.addEventListener('mouseleave', () => { spotlightPaused = false; });
  }

  spotlightOpenBtn.addEventListener('click', () => {
    const targetId = spotlightOpenBtn.dataset.targetId;
    if (targetId) openProfile(targetId);
  });

  spotlightProjBtn.addEventListener('click', () => {
    const owner = spotlightProjBtn.dataset.targetOwner;
    const filterBtn = qs(`[data-filter-btn="${owner}"]`);
    filterBtn?.click();

    const projectsSec = qs('#projects');
    if (projectsSec) {
      const targetTop = getSectionDocumentTop(projectsSec);
      if (lenis) {
        lenis.scrollTo(targetTop, { onComplete: () => window.AOS?.refresh() });
      } else {
        window.scrollTo({ top: targetTop, behavior: 'smooth' });
      }
    }
  });
}

/* ============================================================
   11. THEME TOGGLE (MODE LANGIT SIANG / MALAM)
   ============================================================ */
const themeToggleBtn = qs('#theme-toggle');
if (themeToggleBtn) {
  themeToggleBtn.addEventListener('click', () => {
    const isDark = document.documentElement.classList.toggle('dark');
    try {
      localStorage.setItem('cm_theme', isDark ? 'dark' : 'light');
    } catch {}
  });
}

/* ============================================================
   10. WIDGET LIVE CHAT CS + STATUS ONLINE LANYARD
   ============================================================ */
const csToggle       = qs('#cs-toggle');
const csPanel        = qs('#cs-panel');
const csClose        = qs('#cs-close');
const csForm         = qs('#cs-form');
const csSubmit       = qs('#cs-submit');
const csFeedback     = qs('#cs-feedback');
const csChatView     = qs('#cs-chat-view');
const csMessagesList = qs('#cs-messages-list');
const csChatMeta     = qs('#cs-chat-meta');
const csNewChatBtn   = qs('#cs-new-chat');
const csReplyForm    = qs('#cs-reply-form');
const csReplyInput   = qs('#cs-reply-input');
const csReplySubmit  = qs('#cs-reply-submit');
const csChatError    = qs('#cs-chat-error');
const csPresenceText = qs('#cs-presence-text');
const csPresenceDot  = qs('#cs-presence-dot');

let csPollTimer = null;

function getCsSession() {
  try {
    return JSON.parse(localStorage.getItem('cm_cs_session') || 'null');
  } catch {
    return null;
  }
}

function setCsSession(session) {
  if (!session) {
    localStorage.removeItem('cm_cs_session');
  } else {
    localStorage.setItem('cm_cs_session', JSON.stringify(session));
  }
}

async function refreshPresence() {
  if (!csPresenceText) return;
  try {
    const res = await fetch('api/get_presence.php', { headers: { Accept: 'application/json' } });
    const data = await res.json();
    if (!res.ok || !data.success) return;

    csPresenceText.textContent = data.label || '4 Anggota Siap Membantu';
    if (csPresenceDot) {
      const offline = data.configured && data.online_count === 0;
      csPresenceDot.classList.toggle('bg-emerald', !offline);
      csPresenceDot.classList.toggle('bg-zinc-400', offline);
    }
  } catch {
    csPresenceText.textContent = '4 Anggota Siap Membantu';
  }
}

function renderChatMessages(messages) {
  if (!csMessagesList) return;
  if (!Array.isArray(messages) || !messages.length) {
    csMessagesList.innerHTML = `<p class="text-center font-body text-xs text-muted">Belum ada pesan.</p>`;
    return;
  }

  csMessagesList.innerHTML = messages
    .map((m) => {
      const isVisitor = m.sender === 'visitor';
      return `
        <div class="flex flex-col ${isVisitor ? 'items-end' : 'items-start'}">
          <span class="mb-1 font-mono text-[10px] text-muted">${esc(m.sender_name)}</span>
          <div class="max-w-[85%] rounded-2xl px-3.5 py-2 font-body text-xs leading-relaxed ${
            isVisitor
              ? 'bg-ink text-alabaster'
              : 'border border-line bg-white text-ink shadow-sm'
          }">${esc(m.message)}</div>
        </div>`;
    })
    .join('');

  csMessagesList.scrollTop = csMessagesList.scrollHeight;
}

async function fetchChatHistory() {
  const sess = getCsSession();
  if (!sess?.token) return;
  try {
    const res = await fetch(`api/cs_chat.php?token=${encodeURIComponent(sess.token)}`, {
      headers: { Accept: 'application/json' },
    });
    const data = await res.json();
    if (res.ok && data.success) {
      renderChatMessages(data.messages);
    }
  } catch {
    // abaikan error polling sementara
  }
}

function showChatRoom(sess) {
  if (!csForm || !csChatView) return;
  csForm.classList.add('hidden');
  csChatView.classList.remove('hidden');
  csChatView.classList.add('flex');
  if (csChatMeta) csChatMeta.textContent = `${sess.name} · ${sess.topic}`;
  fetchChatHistory();
  clearInterval(csPollTimer);
  csPollTimer = setInterval(fetchChatHistory, 4000);
}

function showStartForm() {
  if (!csForm || !csChatView) return;
  clearInterval(csPollTimer);
  csChatView.classList.add('hidden');
  csChatView.classList.remove('flex');
  csForm.classList.remove('hidden');
}

function toggleCsPanel(forceOpen = null) {
  if (!csPanel || !csToggle) return;
  const shouldOpen = forceOpen !== null ? forceOpen : csPanel.classList.contains('hidden');
  csPanel.classList.toggle('hidden', !shouldOpen);
  csToggle.setAttribute('aria-expanded', String(shouldOpen));

  if (shouldOpen) {
    refreshPresence();
    const sess = getCsSession();
    if (sess?.token) {
      showChatRoom(sess);
    } else {
      showStartForm();
    }
  } else {
    clearInterval(csPollTimer);
  }
}

csToggle?.addEventListener('click', () => toggleCsPanel());
csClose?.addEventListener('click', () => toggleCsPanel(false));

csNewChatBtn?.addEventListener('click', () => {
  setCsSession(null);
  showStartForm();
});

csForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  if (!csSubmit || !csFeedback) return;

  const formData = new FormData(csForm);
  const name = String(formData.get('name') || '').trim();
  const contact = String(formData.get('contact') || '').trim();
  const topic = String(formData.get('topic') || 'Pertanyaan Umum');
  const message = String(formData.get('message') || '').trim();

  csSubmit.disabled = true;
  csSubmit.textContent = 'Menghubungkan...';
  csFeedback.classList.add('hidden');

  try {
    const res = await fetch('api/cs_chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ name, contact, topic, message }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.error || 'Gagal memulai chat.');

    const sess = { token: data.token, name, contact, topic };
    setCsSession(sess);
    csForm.reset();
    showChatRoom(sess);
    renderChatMessages(data.messages);
  } catch (err) {
    csFeedback.textContent = err.message || 'Terjadi kesalahan saat memulai chat.';
    csFeedback.className = 'rounded-xl border border-red-300 bg-red-50 px-3 py-2 font-body text-xs text-red-700';
  } finally {
    csSubmit.disabled = false;
    csSubmit.textContent = 'Mulai Live Chat →';
  }
});

csReplyForm?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const sess = getCsSession();
  const message = csReplyInput?.value.trim() || '';
  if (!sess?.token || !message || !csReplySubmit) return;

  csReplySubmit.disabled = true;
  csChatError?.classList.add('hidden');

  try {
    const res = await fetch('api/cs_chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        token: sess.token,
        name: sess.name,
        contact: sess.contact,
        topic: sess.topic,
        message,
      }),
    });
    const data = await res.json();
    if (!res.ok || !data.success) throw new Error(data.error || 'Gagal mengirim pesan.');

    if (csReplyInput) csReplyInput.value = '';
    renderChatMessages(data.messages);
  } catch (err) {
    if (csChatError) {
      csChatError.textContent = err.message || 'Gagal mengirim pesan.';
      csChatError.classList.remove('hidden');
    }
  } finally {
    csReplySubmit.disabled = false;
  }
});

// Efek kedalaman "kertas diseret" pada desktop + sticky top dinamis untuk section yang lebih tinggi dari layar
const paperSections = qsa('main section.paper');

function updatePaperStickyTop() {
  if (window.innerWidth < 1024) {
    paperSections.forEach((sec) => {
      sec.style.top = '';
    });
    return;
  }

  const vh = window.innerHeight;
  paperSections.forEach((sec) => {
    const overflow = sec.offsetHeight - vh;
    sec.style.top = overflow > 0 ? `${-overflow}px` : '0px';
  });
}

function updatePaperStack() {
  if (window.innerWidth < 1024 || paperSections.length < 2) {
    paperSections.forEach((sec) => {
      sec.style.transform = '';
      sec.style.filter = '';
    });
    return;
  }

  const vh = window.innerHeight;
  for (let i = 0; i < paperSections.length - 1; i++) {
    const current = paperSections[i];
    const nextTop = paperSections[i + 1].getBoundingClientRect().top;
    // Saat nextTop bergerak dari vh -> 0, progres = 0 -> 1
    const progress = Math.min(1, Math.max(0, 1 - nextTop / vh));
    const scale = 1 - progress * 0.02;
    const brightness = 1 - progress * 0.03;
    current.style.transform = `scale(${scale.toFixed(4)})`;
    current.style.filter = `brightness(${brightness.toFixed(4)})`;
  }
}

let paperStackRaf = 0;
function schedulePaperStack() {
  if (paperStackRaf) return;
  paperStackRaf = requestAnimationFrame(() => {
    paperStackRaf = 0;
    updatePaperStack();
  });
}

if (paperSections.length > 0) {
  updatePaperStickyTop();
  window.addEventListener('resize', updatePaperStickyTop, { passive: true });
  window.addEventListener('load', updatePaperStickyTop);
}

if (paperSections.length > 1) {
  window.addEventListener('scroll', schedulePaperStack, { passive: true });
  window.addEventListener('resize', schedulePaperStack, { passive: true });
  updatePaperStack();
}
