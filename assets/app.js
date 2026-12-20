/**
 * assets/app.js
 * ---------------------------------------------------------------
 * Interaksi halaman publik:
 *   1. Lenis smooth scroll + anchor + menu mobile
 *   2. AOS (animasi muncul)
 *   3. VanillaTilt (kartu anggota)
 *   4. Navigasi profil anggota (member.php)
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
  // Hormati preferensi pengguna yang membatasi gerakan
  if (!revealEls.length || !('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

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
   4. NAVIGASI PROFIL ANGGOTA (halaman member.php)
   ============================================================ */
/**
 * Profil anggota sekarang berupa halaman terpisah (member.php),
 * bukan modal. Fungsi ini dipakai widget spotlight pada hero.
 */
function openProfile(memberId) {
  if (!memberId) return;
  window.location.href = `member.php?id=${encodeURIComponent(memberId)}`;
}

/* ============================================================
   5. FILTER PROJECT
   ============================================================ */
const filterButtons = qsa('[data-filter-btn]');
const projectCards  = qsa('[data-project-card]');

function applyProjectFilter(filter) {
  filterButtons.forEach((b) => {
    const active = b.dataset.filterBtn === filter;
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
}

filterButtons.forEach((btn) => {
  btn.addEventListener('click', () => applyProjectFilter(btn.dataset.filterBtn || 'all'));
});

// Filter awal dari tautan halaman anggota (index.php?member=ID#projects)
const presetFilter = filterButtons.find((b) => b.getAttribute('aria-pressed') === 'true');
if (presetFilter && presetFilter.dataset.filterBtn !== 'all') {
  applyProjectFilter(presetFilter.dataset.filterBtn);
}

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
  if (e.key === 'Escape' && lightbox && !lightbox.classList.contains('hidden')) {
    closeLightbox();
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

  // Jika sudah ditandai skip-preloader di <head> (bukan pembukaan pertama / bukan reload), langsung lewati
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
    stepEl.classList.remove('opacity-50', 'border-dashed');
    stepEl.classList.add('border-transparent');
    const st = qs('.preload-status', stepEl);
    if (st) {
      st.textContent = 'Selesai';
      st.className = 'preload-status font-semibold text-emerald';
    }
  };

  const markActive = (stepEl) => {
    if (!stepEl) return;
    stepEl.classList.remove('opacity-50', 'border-dashed');
    stepEl.classList.add('border-transparent');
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
    if (spotlightOpenBtn.tagName === 'A') {
      spotlightOpenBtn.setAttribute('href', `member.php?id=${encodeURIComponent(id || '')}`);
    }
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

  spotlightOpenBtn.addEventListener('click', (e) => {
    const targetId = spotlightOpenBtn.dataset.targetId;
    if (!targetId) return;
    // Tautan <a> sudah punya href sendiri; biarkan navigasi bawaan berjalan.
    if (spotlightOpenBtn.tagName !== 'A') {
      e.preventDefault();
      openProfile(targetId);
    }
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
