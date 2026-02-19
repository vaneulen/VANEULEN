'use strict';
/* ============================================================
   VANEULEN – Gallery JavaScript
   ============================================================ */

(function () {

  // ── Custom Cursor ──────────────────────────────────────────
  const cursor   = document.getElementById('cursor');
  const follower = document.getElementById('cursorFollower');
  let mx = 0, my = 0, fx = 0, fy = 0;

  if (cursor && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    document.addEventListener('mousemove', e => {
      mx = e.clientX; my = e.clientY;
      cursor.style.left = mx + 'px';
      cursor.style.top  = my + 'px';
    });
    const animCursor = () => {
      fx += (mx - fx) * .12;
      fy += (my - fy) * .12;
      follower.style.left = fx + 'px';
      follower.style.top  = fy + 'px';
      requestAnimationFrame(animCursor);
    };
    animCursor();

    document.querySelectorAll('a, button, .gallery-item, .filter-btn').forEach(el => {
      el.addEventListener('mouseenter', () => { cursor.classList.add('active'); follower.classList.add('active'); });
      el.addEventListener('mouseleave', () => { cursor.classList.remove('active'); follower.classList.remove('active'); });
    });
  }

  // ── Nav scroll ────────────────────────────────────────────
  const nav = document.getElementById('nav');
  if (nav) {
    window.addEventListener('scroll', () => {
      nav.classList.toggle('scrolled', window.scrollY > 40);
    }, { passive: true });
  }

  // ── Filter ────────────────────────────────────────────────
  const filterBtns = document.querySelectorAll('.filter-btn');
  const items      = document.querySelectorAll('.gallery-item');

  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      filterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.dataset.category;

      items.forEach((item, i) => {
        const show = cat === 'Alle' || item.dataset.category === cat;
        item.classList.toggle('hidden', !show);
        if (show) item.style.setProperty('--i', i);
      });
    });
  });

  // ── Lightbox ──────────────────────────────────────────────
  const lb        = document.getElementById('lightbox');
  const lbImg     = document.getElementById('lbImg');
  const lbLoader  = document.getElementById('lbLoader');
  const lbTitle   = document.getElementById('lbTitle');
  const lbCat     = document.getElementById('lbCat');
  const lbDate    = document.getElementById('lbDate');
  const lbDesc    = document.getElementById('lbDesc');
  const lbClose   = document.getElementById('lbClose');
  const lbPrev    = document.getElementById('lbPrev');
  const lbNext    = document.getElementById('lbNext');
  const lbBackdrop = document.getElementById('lbBackdrop');
  const lbCurrent = document.getElementById('lbCurrent');
  const lbTotal   = document.getElementById('lbTotal');

  let currentIndex = 0;
  let activeItems  = [];

  function getActiveItems() {
    return [...document.querySelectorAll('.gallery-item:not(.hidden)')];
  }

  function openLightbox(index) {
    activeItems = getActiveItems();
    if (!activeItems.length) return;
    currentIndex = Math.max(0, Math.min(index, activeItems.length - 1));
    loadSlide(currentIndex);
    lb.classList.add('open');
    lb.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    lb.classList.remove('open');
    lb.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
    setTimeout(() => { lbImg.src = ''; }, 400);
  }

  function loadSlide(index) {
    const item = activeItems[index];
    if (!item) return;
    const imgEl = item.querySelector('img');
    const full  = imgEl.dataset.full || imgEl.src;
    const data  = window.GALLERY_DATA?.[+item.dataset.index] || {};

    lbImg.style.opacity = '0';
    lbLoader.classList.add('visible');

    const tmp = new Image();
    tmp.onload = () => {
      lbImg.src = full;
      lbImg.style.opacity = '1';
      lbLoader.classList.remove('visible');
    };
    tmp.onerror = () => {
      lbImg.src = imgEl.src;
      lbImg.style.opacity = '1';
      lbLoader.classList.remove('visible');
    };
    tmp.src = full;

    lbImg.alt  = data.title || '';
    lbTitle.textContent = data.title || '';
    lbCat.textContent   = data.category || '';
    lbDesc.textContent  = data.description || '';
    lbDate.textContent  = data.uploaded_at
      ? new Date(data.uploaded_at).toLocaleDateString('de-DE')
      : '';

    lbCurrent.textContent = index + 1;
    lbTotal.textContent   = activeItems.length;

    lbPrev.disabled = index <= 0;
    lbNext.disabled = index >= activeItems.length - 1;
  }

  function navigate(dir) {
    const next = currentIndex + dir;
    if (next < 0 || next >= activeItems.length) return;
    currentIndex = next;
    loadSlide(currentIndex);
  }

  // Click on gallery items
  items.forEach((item) => {
    item.addEventListener('click', () => {
      activeItems = getActiveItems();
      const visibleIndex = activeItems.indexOf(item);
      openLightbox(visibleIndex);
    });
  });

  if (lbClose)   lbClose.addEventListener('click',   closeLightbox);
  if (lbBackdrop) lbBackdrop.addEventListener('click', closeLightbox);
  if (lbPrev)    lbPrev.addEventListener('click', () => navigate(-1));
  if (lbNext)    lbNext.addEventListener('click', () => navigate(+1));

  // Keyboard navigation
  document.addEventListener('keydown', e => {
    if (!lb.classList.contains('open')) return;
    if (e.key === 'Escape')     closeLightbox();
    if (e.key === 'ArrowLeft')  navigate(-1);
    if (e.key === 'ArrowRight') navigate(+1);
  });

  // Touch / swipe support
  let touchStartX = 0;
  lb.addEventListener('touchstart', e => { touchStartX = e.changedTouches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend',   e => {
    const dx = e.changedTouches[0].clientX - touchStartX;
    if (Math.abs(dx) > 50) navigate(dx < 0 ? 1 : -1);
  }, { passive: true });

  // ── Intersection Observer (lazy reveal) ───────────────────
  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.animationPlayState = 'running';
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.gallery-item').forEach(el => {
    el.style.animationPlayState = 'paused';
    io.observe(el);
  });

})();
