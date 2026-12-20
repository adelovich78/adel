/* =========================================================
   XY Academy — moteur d'interactions & animations
   GSAP + ScrollTrigger + Lenis (auto-hébergés, aucun build)
   ========================================================= */
(function () {
  'use strict';

  var doc = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var hasGsap = function () { return typeof window.gsap !== 'undefined'; };

  /* ---------- Thème clair / sombre ---------- */
  function currentTheme() {
    var t = doc.getAttribute('data-theme');
    if (t) return t;
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }
  $$('[data-theme-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      var next = currentTheme() === 'dark' ? 'light' : 'dark';
      doc.setAttribute('data-theme', next);
      try { localStorage.setItem('xy-theme', next); } catch (e) {}
    });
  });

  /* ---------- Toasts ---------- */
  $$('[data-toasts] .alert').forEach(function (a, i) {
    setTimeout(function () { a.style.transition = 'opacity .6s, transform .6s'; a.style.opacity = '0'; a.style.transform = 'translateY(10px)'; setTimeout(function () { a.remove(); }, 700); }, 6500 + i * 600);
    a.addEventListener('click', function () { a.remove(); });
  });

  /* ---------- Menu mobile ---------- */
  var menuBtn = $('[data-menu-toggle]'), menu = $('[data-menu]'), nav = $('[data-navbar]');
  if (menuBtn && menu) {
    menuBtn.addEventListener('click', function () {
      var open = !menu.classList.contains('is-open');
      menu.classList.toggle('is-open', open);
      nav.classList.toggle('menu-open', open);
      menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (window.__lenis) open ? window.__lenis.stop() : window.__lenis.start();
      if (open && hasGsap() && !reduce) gsap.fromTo($$('.navbar_link', menu), { yPercent: 120, opacity: 0 }, { yPercent: 0, opacity: 1, stagger: .05, duration: .9, ease: 'expo.out', delay: .25 });
    });
  }

  /* ---------- Fenêtre de confirmation du site (remplace confirm() du navigateur) ----------
     Usage : <form data-confirm="Question ?" data-confirm-text="Détail" data-confirm-ok="Oui" data-confirm-danger> */
  var I18N = window.XY_I18N || { title: 'Are you sure?', ok: 'Yes, continue', cancel: 'Keep it' };
  function confirmDialog(opts) {
    return new Promise(function (resolve) {
      var last = document.activeElement;
      var wrap = document.createElement('div');
      wrap.className = 'modal_component';
      wrap.innerHTML =
        '<div class="modal_backdrop" data-modal-close></div>' +
        '<div class="modal_dialog" role="alertdialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-text">' +
          '<span class="modal_icon' + (opts.danger ? ' is-danger' : '') + '" aria-hidden="true">' + (opts.danger ? '!' : '?') + '</span>' +
          '<h2 class="modal_title" id="modal-title"></h2>' +
          '<p class="modal_text" id="modal-text"></p>' +
          '<div class="modal_actions">' +
            '<button type="button" class="button is-secondary" data-modal-cancel></button>' +
            '<button type="button" class="button' + (opts.danger ? ' is-danger-solid' : '') + '" data-modal-ok></button>' +
          '</div>' +
        '</div>';
      // Textes insérés en textContent (pas d'injection HTML)
      wrap.querySelector('.modal_title').textContent = opts.question || I18N.title;
      var txt = wrap.querySelector('.modal_text');
      if (opts.text) txt.textContent = opts.text; else txt.remove();
      wrap.querySelector('[data-modal-cancel]').textContent = opts.cancel || I18N.cancel;
      wrap.querySelector('[data-modal-ok]').textContent = opts.ok || I18N.ok;
      document.body.appendChild(wrap);
      if (window.__lenis) window.__lenis.stop();
      requestAnimationFrame(function () { wrap.classList.add('is-open'); });
      var okBtn = wrap.querySelector('[data-modal-ok]'), cancelBtn = wrap.querySelector('[data-modal-cancel]');
      cancelBtn.focus();
      function close(result) {
        wrap.classList.remove('is-open');
        document.removeEventListener('keydown', onKey, true);
        if (window.__lenis) window.__lenis.start();
        setTimeout(function () { wrap.remove(); if (last && last.focus) last.focus(); }, 280);
        resolve(result);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        if (e.key === 'Tab') { // focus piégé dans la fenêtre
          e.preventDefault(); (document.activeElement === okBtn ? cancelBtn : okBtn).focus();
        }
      }
      document.addEventListener('keydown', onKey, true);
      okBtn.addEventListener('click', function () { close(true); });
      cancelBtn.addEventListener('click', function () { close(false); });
      wrap.querySelector('[data-modal-close]').addEventListener('click', function () { close(false); });
    });
  }
  window.xyConfirm = confirmDialog;
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('form[data-confirm]') || f.__confirmed) return;
    e.preventDefault();
    confirmDialog({
      question: f.getAttribute('data-confirm'), text: f.getAttribute('data-confirm-text'),
      ok: f.getAttribute('data-confirm-ok'), cancel: f.getAttribute('data-confirm-cancel'),
      danger: f.hasAttribute('data-confirm-danger')
    }).then(function (yes) {
      if (!yes) return;
      f.__confirmed = true;
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  }, true);

  /* ---------- FAQ ---------- */
  $$('[data-faq]').forEach(function (item) {
    var q = $('.faq_question', item);
    q.addEventListener('click', function () {
      var open = !item.classList.contains('is-open');
      item.classList.toggle('is-open', open);
      q.setAttribute('aria-expanded', open ? 'true' : 'false');
      setTimeout(function () { if (window.ScrollTrigger) ScrollTrigger.refresh(); }, 650);
    });
  });

  /* ---------- Rotateur de mots (hero) ---------- */
  $$('[data-rotator]').forEach(function (r) {
    var items = $$('span', r), i = 0;
    if (items.length < 2) return;
    setInterval(function () {
      var cur = items[i]; i = (i + 1) % items.length; var nxt = items[i];
      if (hasGsap() && !reduce) {
        // y:0 neutralise la translation CSS initiale lue par GSAP
        gsap.to(cur, { y: 0, yPercent: -110, duration: .8, ease: 'expo.inOut', onComplete: function () { cur.classList.remove('is-active'); } });
        gsap.fromTo(nxt, { y: 0, yPercent: 110 }, { y: 0, yPercent: 0, duration: .8, ease: 'expo.inOut' });
        nxt.classList.add('is-active');
      } else { cur.classList.remove('is-active'); nxt.classList.add('is-active'); }
    }, 2600);
  });

  /* ---------- Témoignages ---------- */
  $$('[data-quotes]').forEach(function (q) {
    var slides = $$('.quotes_slider > *', q), navEl = $('[data-quotes-nav]', q), idx = 0, timer;
    var dots = slides.map(function (_, k) {
      var d = document.createElement('button'); d.type = 'button'; d.className = 'quotes_dot' + (k === 0 ? ' is-active' : ''); d.setAttribute('aria-label', 'Testimonial ' + (k + 1));
      d.addEventListener('click', function () { go(k); }); navEl.appendChild(d); return d;
    });
    function go(k) {
      slides[idx].classList.remove('is-active'); dots[idx].classList.remove('is-active');
      idx = k; slides[idx].classList.add('is-active');
      void dots[idx].offsetWidth; dots[idx].classList.add('is-active');
      clearTimeout(timer); timer = setTimeout(function () { go((idx + 1) % slides.length); }, 6000);
    }
    timer = setTimeout(function () { go(1 % slides.length); }, 6000);
  });

  /* ---------- Curseur personnalisé ---------- */
  var cursor = $('[data-cursor]');
  if (cursor && fine && !reduce) {
    var ring = $('[data-cursor-ring]'), dot = $('[data-cursor-dot]');
    var mx = innerWidth / 2, my = innerHeight / 2, rx = mx, ry = my;
    cursor.style.opacity = '0';
    window.addEventListener('mousemove', function (e) { mx = e.clientX; my = e.clientY; cursor.style.opacity = '1'; dot.style.transform = 'translate(' + mx + 'px,' + my + 'px)'; }, { passive: true });
    (function loop() { rx += (mx - rx) * .16; ry += (my - ry) * .16; ring.style.transform = 'translate(' + rx + 'px,' + ry + 'px)'; requestAnimationFrame(loop); })();
    dot.style.position = ring.style.position = 'absolute'; dot.style.left = ring.style.left = '0'; dot.style.top = ring.style.top = '0';
    document.addEventListener('mouseover', function (e) {
      var lbl = e.target.closest('[data-cursor-label]');
      var hov = e.target.closest('a, button, input, select, textarea, label, [data-faq]');
      cursor.classList.toggle('is-label', !!lbl);
      cursor.classList.toggle('is-hover', !lbl && !!hov);
      ring.textContent = lbl ? lbl.getAttribute('data-cursor-label') : '';
    });
    document.addEventListener('mouseleave', function () { cursor.style.opacity = '0'; });
    document.addEventListener('mouseenter', function () { cursor.style.opacity = '1'; });
  }

  /* ---------- Boutons magnétiques ---------- */
  if (fine && !reduce) {
    $$('[data-magnetic]').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var x = (e.clientX - r.left - r.width / 2) * .28, y = (e.clientY - r.top - r.height / 2) * .38;
        el.style.transform = 'translate(' + x + 'px,' + y + 'px)';
      });
      el.addEventListener('mouseleave', function () { el.style.transform = ''; });
    });
  }

  /* ---------- Transition de page ---------- */
  var panel = $('[data-transition]');
  if (panel && !reduce) {
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a');
      if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
      var href = a.getAttribute('href');
      if (!href || href.charAt(0) === '#' || a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition') || /^(mailto|tel):/.test(href)) return;
      if (a.origin !== location.origin || /\/library\/download\//.test(a.pathname)) return;
      if (a.pathname === location.pathname && a.search === location.search) return;
      e.preventDefault();
      if (hasGsap()) {
        gsap.fromTo(panel, { yPercent: 100 }, { yPercent: 0, duration: .65, ease: 'expo.inOut', onComplete: function () { location.href = a.href; } });
        gsap.fromTo($('svg', panel), { scale: .6, opacity: 0 }, { scale: 1, opacity: 1, duration: .6, delay: .25, ease: 'expo.out' });
      } else location.href = a.href;
    });
    // Retour arrière (bfcache) : on remet le panneau hors champ
    window.addEventListener('pageshow', function (ev) { if (ev.persisted && hasGsap()) gsap.set(panel, { yPercent: 100 }); });
  }

  /* ---------- Si GSAP indisponible : tout afficher ---------- */
  function revealAllFallback() {
    $$('[data-reveal]').forEach(function (el) { el.style.opacity = 1; el.style.transform = 'none'; });
    $$('.manifesto_text .word').forEach(function (w) { w.style.opacity = 1; });
    var pre = $('[data-preloader]'); if (pre) pre.remove();
    doc.classList.add('is-loaded');
  }

  /* ---------- Découpage de texte (mots → masques) ---------- */
  function splitWords(el) {
    if (el.dataset.splitDone) return $$('.split-inner', el);
    var walk = function (node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 3) {
          var frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(function (part) {
            if (!part) return;
            if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
            var w = document.createElement('span'); w.className = 'split-word'; w.style.overflow = 'hidden'; w.style.verticalAlign = 'top'; w.style.paddingBottom = '.2em'; w.style.marginBottom = '-.2em';
            var inner = document.createElement('span'); inner.className = 'split-inner'; inner.textContent = part;
            w.appendChild(inner); frag.appendChild(w);
          });
          n.parentNode.replaceChild(frag, n);
        } else if (n.nodeType === 1 && !n.classList.contains('split-word')) walk(n);
      });
    };
    walk(el); el.dataset.splitDone = '1';
    return $$('.split-inner', el);
  }

  /* ---------- Initialisation des animations ---------- */
  function init() {
    if (!hasGsap() || reduce) { revealAllFallback(); return; }
    gsap.registerPlugin(ScrollTrigger);

    // Défilement fluide
    if (typeof window.Lenis !== 'undefined') {
      var lenis = new Lenis({ duration: 1.15, easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); }, smoothWheel: true });
      window.__lenis = lenis;
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(function (time) { lenis.raf(time * 1000); });
      gsap.ticker.lagSmoothing(0);
      $$('a[href^="#"]').forEach(function (a) { a.addEventListener('click', function (e) { var t = $(a.getAttribute('href')); if (t) { e.preventDefault(); lenis.scrollTo(t, { offset: -80 }); } }); });
    }

    // Navbar : fond au scroll + masquage en descente
    if (nav) {
      var lastY = 0;
      ScrollTrigger.create({ start: 0, end: 'max', onUpdate: function (self) {
        var y = self.scroll();
        nav.classList.toggle('is-scrolled', y > 40);
        if (!nav.classList.contains('menu-open')) nav.classList.toggle('is-hidden', y > 400 && y > lastY);
        lastY = y;
      } });
    }

    // Panneau de transition : sortie à l'arrivée
    if (panel) gsap.set(panel, { yPercent: 100 });

    // Titres découpés
    $$('[data-split]').forEach(function (el) {
      var words = splitWords(el);
      gsap.from(words, { yPercent: 115, rotate: 4, duration: 1.2, ease: 'expo.out', stagger: .045, scrollTrigger: { trigger: el, start: 'top 88%' } });
    });

    // Révélations génériques (regroupées pour un effet en cascade)
    ScrollTrigger.batch('[data-reveal]:not(.section_page-hero [data-reveal]):not(.section_hero [data-reveal])', {
      start: 'top 90%',
      onEnter: function (batch) { gsap.to(batch, { opacity: 1, y: 0, scale: 1, duration: 1.1, ease: 'expo.out', stagger: .08, overwrite: true }); }
    });

    // Parallaxe
    $$('[data-parallax]').forEach(function (el) {
      var amt = parseFloat(el.getAttribute('data-parallax')) || -10;
      gsap.fromTo(el, { yPercent: -amt / 2 }, { yPercent: amt / 2, ease: 'none', scrollTrigger: { trigger: el.parentElement, start: 'top bottom', end: 'bottom top', scrub: true } });
    });

    // Compteurs
    $$('[data-count]').forEach(function (el) {
      var end = parseInt(el.getAttribute('data-count'), 10) || 0, o = { v: 0 };
      ScrollTrigger.create({ trigger: el, start: 'top 90%', once: true, onEnter: function () {
        gsap.to(o, { v: end, duration: 2.2, ease: 'power3.out', onUpdate: function () { el.textContent = Math.round(o.v).toLocaleString('en-US'); } });
      } });
    });

    // Manifesto : mots qui s'allument au scroll
    $$('[data-scrub-text]').forEach(function (el) {
      var walk = function (node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (n) {
          if (n.nodeType === 3) {
            var frag = document.createDocumentFragment();
            n.textContent.split(/(\s+)/).forEach(function (p) {
              if (!p) return;
              if (/^\s+$/.test(p)) { frag.appendChild(document.createTextNode(' ')); return; }
              var s = document.createElement('span'); s.className = 'word'; s.textContent = p; frag.appendChild(s);
            });
            n.parentNode.replaceChild(frag, n);
          } else if (n.nodeType === 1 && !n.classList.contains('manifesto_inline-media')) walk(n);
        });
      };
      walk(el);
      gsap.to($$('.word', el), { opacity: 1, stagger: .1, ease: 'none', scrollTrigger: { trigger: el, start: 'top 80%', end: 'bottom 45%', scrub: .6 } });
      $$('.manifesto_inline-media', el).forEach(function (m) { gsap.from(m, { width: 0, duration: 1.2, ease: 'expo.out', scrollTrigger: { trigger: m, start: 'top 75%' } }); });
    });

    // Marquee : accélère/inverse selon la vitesse de scroll
    $$('[data-marquee]').forEach(function (track) {
      var anim = track.getAnimations ? track.getAnimations()[0] : null;
      if (!anim) return;
      ScrollTrigger.create({ start: 0, end: 'max', onUpdate: function (self) {
        var v = self.getVelocity() / 300;
        anim.playbackRate = gsap.utils.clamp(-6, 6, 1 + Math.abs(v)) * (self.direction === -1 ? -1 : 1);
        clearTimeout(track.__t); track.__t = setTimeout(function () { anim.playbackRate = 1; }, 200);
      } });
    });

    // Programmes : défilement horizontal épinglé (desktop)
    ScrollTrigger.matchMedia({
      '(min-width: 992px)': function () {
        $$('[data-hscroll]').forEach(function (sec) {
          var track = $('[data-hscroll-track]', sec), pin = $('[data-hscroll-pin]', sec), bar = $('[data-hscroll-progress]', sec);
          var dist = function () { return Math.max(0, track.scrollWidth - innerWidth); };
          gsap.to(track, { x: function () { return -dist(); }, ease: 'none', scrollTrigger: {
            trigger: pin, start: 'center center', end: function () { return '+=' + dist(); }, pin: sec, scrub: .8, invalidateOnRefresh: true, anticipatePin: 1,
            onUpdate: function (self) { if (bar) bar.style.transform = 'scaleX(' + self.progress + ')'; }
          } });
          $$('.program-card_component', track).forEach(function (card, k) { gsap.from(card, { y: 80 + k * 10, rotate: 2, opacity: 0, duration: 1.2, ease: 'expo.out', delay: k * .06, scrollTrigger: { trigger: sec, start: 'top 70%' } }); });
        });
      }
    });

    // Vidéo qui s'ouvre au scroll
    $$('[data-expand]').forEach(function (wrap) {
      var media = $('[data-expand-media]', wrap), cap = $('[data-expand-caption]', wrap), title = $('[data-expand-title]', wrap), vid = $('video', wrap);
      var tl = gsap.timeline({ scrollTrigger: { trigger: wrap, start: 'top top', end: 'bottom bottom', scrub: .8 } });
      tl.fromTo(media, { clipPath: 'inset(18% 22% 18% 22% round 2rem)' }, { clipPath: 'inset(0% 0% 0% 0% round 0rem)', ease: 'none', duration: 1 }, 0)
        .fromTo(vid, { scale: 1.25 }, { scale: 1, ease: 'none', duration: 1 }, 0)
        .to(title, { scale: 1.6, opacity: 0, ease: 'none', duration: .6 }, 0)
        .to(cap, { opacity: 1, duration: .3 }, .7);
    });

    // Table de 5 : les places s'installent
    $$('[data-table-visual]').forEach(function (t) {
      gsap.from($$('[data-seat]', t), { scale: 0, opacity: 0, duration: .9, ease: 'back.out(2)', stagger: .12, scrollTrigger: { trigger: t, start: 'top 75%' } });
      gsap.from($('.table-visual_table', t), { scale: .6, rotate: -30, opacity: 0, duration: 1.4, ease: 'expo.out', scrollTrigger: { trigger: t, start: 'top 80%' } });
    });

    // Livres : arrivée en éventail
    $$('[data-books]').forEach(function (g) {
      gsap.from($$('.book_component', g), { y: 60, rotateX: -25, opacity: 0, duration: 1.1, stagger: .06, ease: 'expo.out', scrollTrigger: { trigger: g, start: 'top 85%' } });
    });

    // Footer : grand mot-symbole
    $$('[data-footer-wordmark]').forEach(function (w) {
      gsap.from(w, { yPercent: 40, opacity: 0, duration: 1.4, ease: 'expo.out', scrollTrigger: { trigger: w, start: 'top 98%' } });
    });

    // Hero d'accueil (après préchargement)
    var hero = $('[data-hero]');
    function playHero() {
      if (!hero) return;
      var tl = gsap.timeline({ defaults: { ease: 'expo.out' } });
      tl.fromTo($('[data-hero-media]', hero), { clipPath: 'inset(12% 8% 12% 8% round 2.5rem)', scale: 1.05 }, { clipPath: 'inset(0% 0% 0% 0% round 0rem)', scale: 1, duration: 1.8, ease: 'expo.inOut' })
        .from($$('[data-hero-line]', hero), { yPercent: 110, rotate: 3, duration: 1.4, stagger: .12 }, '-=.9')
        .from($$('[data-hero-fade]', hero), { y: 30, opacity: 0, duration: 1.1, stagger: .08 }, '-=1')
        .from('.hero_badge', { scale: 0, rotate: -90, duration: 1.2, ease: 'back.out(1.6)' }, '-=1')
        .fromTo(nav, { y: 0, yPercent: -100, opacity: 0 }, { y: 0, yPercent: 0, opacity: 1, duration: 1, clearProps: 'transform,opacity' }, .6);
      // Sortie du hero au scroll
      gsap.to($('[data-hero-video]', hero), { yPercent: 18, scale: 1.18, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
      gsap.to('.hero_heading', { yPercent: -30, opacity: .2, ease: 'none', scrollTrigger: { trigger: hero, start: 'top top', end: 'bottom top', scrub: true } });
    }

    // Préchargeur (1re visite de la session uniquement)
    var pre = $('[data-preloader]');
    if (pre && !doc.classList.contains('is-loaded')) {
      var count = $('[data-preloader-count]', pre), o = { v: 0 };
      if (window.__lenis) window.__lenis.stop();
      var tl = gsap.timeline({ onComplete: function () {
        pre.remove(); doc.classList.add('is-loaded');
        try { sessionStorage.setItem('xy-loaded', '1'); } catch (e) {}
        if (window.__lenis) window.__lenis.start();
      } });
      tl.to($$('.logo_steam', pre), { strokeDashoffset: 0, duration: 1.4, stagger: .2, ease: 'power2.inOut' }, 0)
        .from($('.logo_bubble', pre), { scale: 0, transformOrigin: '50% 80%', duration: .8, ease: 'back.out(2)' }, .5)
        .to(o, { v: 100, duration: 1.8, ease: 'power2.inOut', onUpdate: function () { count.textContent = Math.round(o.v); } }, 0)
        .to(pre, { yPercent: -100, duration: 1.1, ease: 'expo.inOut' }, 2)
        .add(playHero, 2.1);
    } else {
      if (pre) pre.remove();
      playHero();
    }

    // Recalcul après chargement des médias
    window.addEventListener('load', function () { ScrollTrigger.refresh(); });
  }

  // Lecture vidéo économe : pause hors écran
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        var v = en.target;
        if (en.isIntersecting) { if (v.preload === 'none') v.preload = 'auto'; var p = v.play(); if (p && p.catch) p.catch(function () {}); }
        else v.pause();
      });
    }, { rootMargin: '200px' });
    $$('video[autoplay]').forEach(function (v) { io.observe(v); });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

/* ---- Bandeau cookies : affiché une seule fois, choix mémorisé localement ---- */
(function () {
  var bar = document.querySelector('[data-cookie-bar]');
  if (!bar) return;
  var KEY = 'xy-cookie-ok';
  var seen = false;
  try { seen = localStorage.getItem(KEY) === '1'; } catch (e) {}
  if (seen) return;
  bar.hidden = false;
  bar.addEventListener('click', function (e) {
    if (!e.target.closest('[data-cookie-ok]')) return;
    try { localStorage.setItem(KEY, '1'); } catch (err) {}
    bar.hidden = true;
  });
})();

/* ---- Bouton « retour en haut » : visible après un écran de défilement ---- */
(function () {
  var btn = document.querySelector('[data-to-top]');
  if (!btn) return;
  btn.hidden = false;
  var shown = false;
  function update() {
    var should = window.scrollY > window.innerHeight * 0.9;
    if (should !== shown) { shown = should; btn.classList.toggle('is-visible', should); }
  }
  window.addEventListener('scroll', update, { passive: true });
  update();
  btn.addEventListener('click', function () {
    if (window.__lenis) window.__lenis.scrollTo(0);
    else window.scrollTo({ top: 0, behavior: 'smooth' });
  });
})();

/* ---- Fenêtre promotionnelle : une fois par visiteur, par contenu ---- */
(function () {
  var box = document.querySelector('[data-promo]');
  if (!box) return;
  var key = box.dataset.promoKey;
  // L'annonce d'un événement revient à chaque visite (data-promo-scope="session") :
  // c'est une date qui approche, pas une promotion qu'on voit une fois pour toutes.
  // Fermée, elle ne revient pas tant que l'onglet reste ouvert.
  var store;
  try { store = box.dataset.promoScope === 'session' ? sessionStorage : localStorage; } catch (e) {}
  var seen = false;
  try { seen = store && store.getItem(key) === '1'; } catch (e) {}
  if (seen) return;

  function close() {
    box.hidden = true;
    document.documentElement.style.overflow = '';
    try { if (store) store.setItem(key, '1'); } catch (e) {}
  }

  setTimeout(function () {
    box.hidden = false;
    document.documentElement.style.overflow = 'hidden';
  }, 1200);

  box.addEventListener('click', function (e) {
    var code = e.target.closest('[data-promo-code]');
    if (code) {
      var label = code.querySelector('[data-promo-copy]');
      if (navigator.clipboard) navigator.clipboard.writeText(code.dataset.promoCode).then(function () {
        if (label) { var old = label.textContent; label.textContent = '✓'; setTimeout(function () { label.textContent = old; }, 1600); }
      }).catch(function () {});
      return;
    }
    if (e.target.closest('[data-promo-close]') || e.target.closest('a')) close();
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) close(); });
})();

/* ---- Vidéo du héros : chargée seulement si l'appareil et la connexion le permettent ---- */
(function () {
  var vids = document.querySelectorAll('[data-lazy-video]');
  if (!vids.length) return;
  var conn = navigator.connection || {};
  var light = window.matchMedia('(max-width: 767px)').matches
    || conn.saveData === true
    || ['slow-2g', '2g', '3g'].indexOf(conn.effectiveType) >= 0
    || window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (light) return; // l'affiche (poster) suffit : rien n'est téléchargé

  function load(v) {
    var src = v.querySelector('source[data-src]');
    if (!src) return;
    src.src = src.dataset.src;
    src.removeAttribute('data-src');
    v.load();
    var play = v.play();
    if (play && play.catch) play.catch(function () {});
  }
  // La vidéo d'en-tête démarre tout de suite, les autres à l'approche
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (e) { if (e.isIntersecting) { load(e.target); io.unobserve(e.target); } });
  }, { rootMargin: '400px' }) : null;
  vids.forEach(function (v, i) {
    if (i === 0 && v.classList.contains('hero_video')) load(v);
    else if (io) io.observe(v); else load(v);
  });
})();

/* ---- Salle d'un événement : compte à rebours, discussion, présents ---- */
(function () {
  var room = document.querySelector('[data-room]');
  if (!room) return;

  var chat     = room.querySelector('[data-room-chat]');
  var form     = room.querySelector('[data-room-form]');
  var present  = room.querySelector('[data-room-present]');
  var compte   = room.querySelector('[data-room-countdown]');
  var main     = room.querySelector('[data-room-hand]');
  var mainTxt  = room.querySelector('[data-room-hand-label]');
  var vide     = room.querySelector('[data-room-empty]');
  var mains    = room.querySelector('[data-room-hands]');
  var mainsNb  = room.querySelector('[data-room-hands-count]');
  var mainsListe = room.querySelector('[data-room-hands-list]');
  var ecran    = room.querySelector('[data-room-screen]');
  var pages    = room.querySelectorAll('.room_slide');
  var echange  = room.querySelector('[data-room-swap]');
  var pupitre  = room.querySelector('[data-room-deck]');
  var pupitreN = room.querySelector('[data-room-deck-n]');
  var debut    = parseInt(room.dataset.starts, 10) * 1000;
  var phase    = room.dataset.phase;
  var dernier  = 0;
  var montree  = ecran ? parseInt(ecran.dataset.current, 10) || 0 : 0;

  // On repart du dernier message déjà rendu par le serveur : sans cela le
  // premier relevé les renverrait tous et la discussion s'afficherait double.
  if (chat) Array.prototype.forEach.call(chat.querySelectorAll('.room_msg[data-id]'), function (el) {
    var n = parseInt(el.dataset.id, 10);
    if (n > dernier) dernier = n;
  });

  function bas() { if (chat) chat.scrollTop = chat.scrollHeight; }
  bas();

  function ajoute(m) {
    if (!chat) return;
    if (vide) { vide.remove(); vide = null; }
    var d = document.createElement('div');
    d.className = 'room_msg' + (m.staff ? ' is-staff' : '');
    // Le meme repere que sur le rendu du serveur : sans lui un message
    // arrive par releve ne compterait pas dans le dernier identifiant lu.
    d.dataset.id = m.id;
    var b = document.createElement('b');
    b.textContent = m.name;
    var s = document.createElement('span');
    s.textContent = m.body;          // jamais innerHTML : le texte vient des participants
    d.appendChild(b); d.appendChild(s);
    // On ne recolle en bas que si la personne y était : sinon on la
    // laisserait perdre sa place dès qu'un message arrive.
    var colle = chat.scrollHeight - chat.scrollTop - chat.clientHeight < 60;
    chat.appendChild(d);
    if (colle) bas();
  }

  /* --- Pages projetées ---
     Les images sont déjà toutes dans la page : changer de page revient à
     en démasquer une seule. La vidéo n'est jamais touchée, elle se contente
     de changer de place, sinon un direct repartirait du début. */
  function montre(n) {
    if (!ecran || !pages.length) return;
    n = Math.max(0, Math.min(n, pages.length));
    var avant = montree;
    montree = n;
    ecran.dataset.current = n;
    Array.prototype.forEach.call(pages, function (img) {
      img.hidden = parseInt(img.dataset.n, 10) !== n;
    });
    if (pupitreN) pupitreN.textContent = n;
    // Une page qui s'ouvre passe devant ; la dernière refermée rend
    // l'écran à la vidéo. Entre les deux on respecte le choix du visiteur.
    if (n > 0 && avant === 0) ecran.dataset.view = 'slide';
    if (n === 0) ecran.dataset.view = 'video';
  }

  if (echange) echange.addEventListener('click', function () {
    ecran.dataset.view = ecran.dataset.view === 'slide' ? 'video' : 'slide';
  });

  // Commandes de l'académie : la page part au serveur, qui la sert ensuite
  // à tout le monde ; chez elle on l'affiche sans attendre le relevé.
  function envoiePage(n) {
    n = Math.max(0, Math.min(n, pages.length));
    montre(n);
    var corps = new FormData();
    corps.append('n', String(n));
    fetch(room.dataset.slide, { method: 'POST', body: corps, headers: { 'X-CSRF-Token': room.dataset.csrf } })
      .catch(function () {});
  }

  if (pupitre) {
    var prec = room.querySelector('[data-room-prev]');
    var suiv = room.querySelector('[data-room-next]');
    var cache = room.querySelector('[data-room-hide]');
    if (prec) prec.addEventListener('click', function () { envoiePage(montree - 1); });
    if (suiv) suiv.addEventListener('click', function () { envoiePage(montree < 1 ? 1 : montree + 1); });
    if (cache) cache.addEventListener('click', function () { envoiePage(0); });
    document.addEventListener('keydown', function (ev) {
      // Jamais pendant qu'on écrit un message.
      var cible = ev.target;
      if (cible && (cible.tagName === 'INPUT' || cible.tagName === 'TEXTAREA' || cible.isContentEditable)) return;
      if (ev.key === 'ArrowRight') { ev.preventDefault(); envoiePage(montree < 1 ? 1 : montree + 1); }
      if (ev.key === 'ArrowLeft') { ev.preventDefault(); envoiePage(montree - 1); }
    });
  }

  /* --- Compte à rebours --- */
  function tic() {
    if (!compte) return;
    var reste = Math.max(0, debut - Date.now());
    var s = Math.floor(reste / 1000);
    var j = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600),
        m = Math.floor(s % 3600 / 60), sec = s % 60;
    function d2(n) { return n < 10 ? '0' + n : '' + n; }
    compte.textContent = j > 0 ? j + 'j ' + d2(h) + ':' + d2(m) + ':' + d2(sec)
                               : d2(h) + ':' + d2(m) + ':' + d2(sec);
  }
  if (compte) { tic(); setInterval(tic, 1000); }

  /* --- Relevé régulier --- */
  var pause = 4000;
  function releve() {
    fetch(room.dataset.poll + '?since=' + dernier, { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        pause = 4000;
        if (present && typeof d.present === 'number') present.textContent = d.present;
        if (mains && d.hands) {
          mains.hidden = d.hands.length === 0;
          if (mainsNb) mainsNb.textContent = d.hands.length;
          mainsListe.textContent = '';
          d.hands.forEach(function (n) {
            var s = document.createElement('span');
            s.className = 'room_hand';
            s.textContent = n;
            mainsListe.appendChild(s);
          });
        }
        // L'académie commande les pages : chez elle, le relevé n'a rien à
        // imposer, sinon un aller-retour réseau ferait reculer sa page.
        if (!pupitre && typeof d.slide === 'number' && d.slide !== montree) montre(d.slide);
        (d.messages || []).forEach(function (m) { if (m.id > dernier) { dernier = m.id; ajoute(m); } });
        // L'attente se termine : la page se recharge pour montrer le flux.
        if (phase === 'early' && d.phase === 'live') location.reload();
        if (phase !== 'over' && d.phase === 'over') location.reload();
      })
      .catch(function () { pause = Math.min(pause * 2, 30000); })   // réseau coupé : on espace
      .then(function () { setTimeout(releve, pause); });
  }
  setTimeout(releve, 1500);

  /* --- Envoi d'un message --- */
  if (form) form.addEventListener('submit', function (e) {
    e.preventDefault();
    var champ = form.querySelector('input[name="body"]');
    var texte = champ.value.trim();
    if (!texte) return;
    champ.value = '';
    var corps = new FormData();
    corps.append('body', texte);
    fetch(room.dataset.say, { method: 'POST', body: corps, headers: { 'X-CSRF-Token': room.dataset.csrf } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (!d || !d.ok) champ.value = texte; })   // refusé : on rend le texte
      .catch(function () { champ.value = texte; });
  });

  /* --- Demande de parole --- */
  if (main) main.addEventListener('click', function () {
    var leve = main.getAttribute('aria-pressed') !== 'true';
    var corps = new FormData();
    corps.append('up', leve ? '1' : '0');
    fetch(room.dataset.hand, { method: 'POST', body: corps, headers: { 'X-CSRF-Token': room.dataset.csrf } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok) return;
        main.setAttribute('aria-pressed', d.up ? 'true' : 'false');
        if (mainTxt) mainTxt.textContent = (d.up ? main.dataset.down : main.dataset.up) || mainTxt.textContent;
      })
      .catch(function () {});
  });
})();
