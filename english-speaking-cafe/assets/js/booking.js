/* =========================================================
   Demande de cours : programme → format → (professeur) → créneau → coordonnées
   Aucun paiement : la demande est confirmée par e-mail.
   ========================================================= */
(function () {
  'use strict';
  var root = document.querySelector('[data-booking]');
  if (!root) return;
  var D = JSON.parse(document.getElementById('booking-data').textContent);
  var L = D.i18n || {};
  var $ = function (s) { return root.querySelector(s); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var fmt = function (str, o) { return String(str).replace(/:(\w+)/g, function (m, k) { return o && k in o ? o[k] : m; }); };

  var form = $('[data-book-form]');
  var STEP_TEACHER = D.showTeachers ? 2 : -1;
  var STEP_TIME = D.showTeachers ? 3 : 2;
  var STEP_DETAILS = STEP_TIME + 1;
  var state = { step: 0, program: null, format: null, teacher: 0, session: null, own: false, day: null, sessions: [] };

  // Durée selon le format retenu : les cours en ligne sont plafonnés
  function dur(p) {
    return state.format === 'online' && p.durationOnline ? p.durationOnline : p.duration;
  }

  function card(attrs, inner, selected, dim) {
    return '<button type="button" class="choice_card' + (selected ? ' is-selected' : '') + (dim ? ' is-dim' : '') + '" ' + attrs + '>' + inner + '</button>';
  }

  /* --- Étapes 1 à 3 --- */
  function renderPrograms() {
    $('[data-programs]').innerHTML = D.programs.map(function (p) {
      return card('data-program="' + esc(p.slug) + '"',
        '<span class="choice_title">' + esc(p.name) + '</span><span class="choice_desc">' + esc(p.tagline) + '</span>' +
        '<span class="choice_desc" style="margin-top:.45rem"><b>' + esc(p.price) + '</b>' + (p.perLearner ? ' · ' + esc(L.perLearner) : '') + ' · ' + esc(dur(p)) + ' ' + esc(L.min) + '</span>',
        state.program === p.slug);
    }).join('');
  }
  function renderFormats() {
    var p = prog();
    var list = p ? p.formats : ['online', 'in_person'];
    $('[data-formats]').innerHTML = list.map(function (f) {
      var on = f === 'online';
      return card('data-format="' + f + '"',
        '<span class="choice_title">' + esc(on ? L.online : L.inPerson) + '</span><span class="choice_desc">' +
        esc(on ? 'Zoom / Google Meet' : 'İstanbul') + '</span>', state.format === f);
    }).join('');
    if (list.length === 1) state.format = list[0];
  }
  function renderTeachers() {
    if (STEP_TEACHER < 0) return;
    var html = card('data-teacher="0"', '<span class="choice_title">' + esc(L.anyTeacher) + '</span>', !state.teacher);
    html += D.teachers.map(function (t, i) {
      var face = t.photo ? '<img class="teacher-choice_photo" src="' + esc(t.photo) + '" alt="" loading="lazy">'
                         : '<span class="quote_avatar teacher-choice_photo mono-bg-' + (i % 6) + '">' + esc(t.initials) + '</span>';
      return card('data-teacher="' + t.id + '"', face + '<span class="choice_title">' + esc(t.name) + '</span><span class="choice_desc">' + esc(t.tags) + '</span>', state.teacher === t.id);
    }).join('');
    $('[data-teachers]').innerHTML = html;
  }

  /* --- Créneaux réels --- */
  function loadSessions() {
    $('[data-slots]').innerHTML = '<div class="empty_state loading_dots">' + esc(L.loading) + '</div>';
    $('[data-days]').innerHTML = '';
    var q = new URLSearchParams({ program: state.program || '', format: state.format || '', teacher: state.teacher || '' });
    fetch(D.api + '?' + q.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        state.sessions = j.data || [];
        var days = [];
        state.sessions.forEach(function (s) { if (days.indexOf(s.date) < 0) days.push(s.date); });
        if (state.session) {
          var pre = state.sessions.filter(function (s) { return s.id === (state.session.id || state.session); })[0];
          state.session = pre || null;
          if (pre) state.day = pre.date;
        }
        if (!state.day || days.indexOf(state.day) < 0) state.day = days[0] || null;
        renderDays(days); renderSlots(); update();
      })
      .catch(function () { $('[data-slots]').innerHTML = '<div class="empty_state">' + esc(L.loadError) + '</div>'; });
  }
  function renderDays(days) {
    $('[data-days]').innerHTML = days.map(function (d) {
      var dt = new Date(d + 'T12:00:00');
      return '<button type="button" class="slot_day' + (d === state.day ? ' is-active' : '') + '" data-day="' + d + '">' +
        '<small>' + dt.toLocaleDateString(D.locale, { weekday: 'short' }) + '</small><b>' + dt.getDate() + '</b><small>' + dt.toLocaleDateString(D.locale, { month: 'short' }) + '</small></button>';
    }).join('');
  }
  function renderSlots() {
    if (!state.sessions.length) {
      $('[data-slots]').innerHTML = '<div class="empty_state"><b>' + esc(L.noTimes) + '</b><br><span class="text-size-small">' + esc(L.proposeOwn) + '</span></div>';
      return;
    }
    var list = state.sessions.filter(function (s) { return s.date === state.day; });
    $('[data-slots]').innerHTML = list.map(function (s) {
      var full = s.seats_left <= 0;
      var left = full ? L.full : (s.seats_left === 1 ? L.onePlaceLeft : fmt(L.placesLeft, { n: s.seats_left }));
      return '<button type="button" class="slot_item' + (state.session && state.session.id === s.id ? ' is-selected' : '') + '" data-session="' + s.id + '">' +
        '<span class="slot_time">' + esc(s.time) + '</span>' +
        '<span>' + (s.teacher_photo ? '<img class="slot_teacher-photo" src="' + esc(s.teacher_photo) + '" alt="" loading="lazy">' : '') +
        '<b>' + esc(s.program) + '</b><br><span class="text-size-small text-color-muted">' +
        (s.teacher ? esc(fmt(L.with, { name: s.teacher })) + ' · ' : '') + esc(s.mode === 'online' ? L.online : L.inPerson) + '</span></span>' +
        '<span style="text-align:right"><b>' + esc(s.price_label) + '</b><br><span class="badge ' + (full ? 'is-amber' : 'is-green') + '">' + esc(left) + '</span></span></button>';
    }).join('');
  }

  /* --- Navigation --- */
  function prog() { return D.programs.filter(function (p) { return p.slug === state.program; })[0] || null; }
  function canGo(step) {
    if (step === 1) return !!state.program;
    if (step === 2) return !!state.format;
    if (step === STEP_TIME) return STEP_TEACHER < 0 || true;
    if (step === STEP_DETAILS) return !!state.session || state.own;
    return true;
  }
  function go(step) {
    if (step < 0 || step > STEP_DETAILS) return;
    for (var i = 1; i <= step; i++) if (!canGo(i)) return;
    state.step = step;
    root.querySelectorAll('[data-panel]').forEach(function (p) { p.classList.toggle('is-active', +p.dataset.panel === step); });
    root.querySelectorAll('[data-step-tab]').forEach(function (t) {
      var k = +t.dataset.stepTab;
      t.classList.toggle('is-active', k === step); t.classList.toggle('is-done', k < step);
      t.disabled = k > step && !chain(k);
    });
    if (step === 1) renderFormats();
    if (step === STEP_TEACHER) renderTeachers();
    if (step === STEP_TIME) loadSessions();
    $('[data-prev]').hidden = step === 0;
    $('[data-next]').hidden = step === STEP_DETAILS;
    update();
    var top = root.getBoundingClientRect().top + window.scrollY - 110;
    if (window.__lenis) window.__lenis.scrollTo(top); else window.scrollTo({ top: top, behavior: 'smooth' });
  }
  function chain(k) { for (var i = 1; i <= k; i++) if (!canGo(i)) return false; return true; }

  function update() {
    var p = prog();
    var t = D.teachers.filter(function (x) { return x.id === state.teacher; })[0];
    $('[data-s-program]').textContent = p ? p.name : '—';
    $('[data-s-format]').textContent = state.format ? (state.format === 'online' ? L.online : L.inPerson) : '—';
    if ($('[data-s-teacher]')) $('[data-s-teacher]').textContent = state.session && state.session.teacher ? state.session.teacher : (t ? t.name : L.anyTeacher);
    $('[data-s-when]').textContent = state.session ? state.session.day + ' · ' + state.session.time : (state.own ? L.ownTime : '—');
    $('[data-s-price]').textContent = state.session ? state.session.price_label : (p ? p.price : '—');
    $('[data-s-note]').textContent = p && p.perLearner ? L.perLearner : '';
    $('[data-next]').disabled = !canGo(state.step + 1);

    form.querySelector('[data-f-program]').value = p ? p.id : '';
    form.querySelector('[data-f-slug]').value = p ? p.slug : '';
    form.querySelector('[data-f-format]').value = state.format || 'online';
    form.querySelector('[data-f-session]').value = state.session ? state.session.id : '';
    var pref = root.querySelector('[data-preferred]');
    if (pref) pref.hidden = !state.own;
    // Ramassage à l'école : propre au club après l'école, masqué (et inactif) ailleurs
    var tr = root.querySelector('[data-transport]');
    if (tr) {
      tr.hidden = !(p && p.slug === 'after-school');
      tr.querySelectorAll('input').forEach(function (i) { i.disabled = tr.hidden; });
    }
  }

  /* --- Événements --- */
  root.addEventListener('click', function (e) {
    var b;
    if ((b = e.target.closest('[data-program]'))) { state.program = b.dataset.program; state.session = null; renderPrograms(); update(); setTimeout(function () { go(1); }, 240); }
    else if ((b = e.target.closest('[data-format]'))) { state.format = b.dataset.format; state.session = null; renderFormats(); renderPrograms(); update(); setTimeout(function () { go(2); }, 240); }
    else if ((b = e.target.closest('[data-teacher]'))) { state.teacher = +b.dataset.teacher; state.session = null; renderTeachers(); update(); setTimeout(function () { go(STEP_TIME); }, 240); }
    else if ((b = e.target.closest('[data-day]'))) { state.day = b.dataset.day; root.querySelectorAll('[data-day]').forEach(function (d) { d.classList.toggle('is-active', d === b); }); renderSlots(); }
    else if ((b = e.target.closest('[data-session]'))) {
      state.session = state.sessions.filter(function (s) { return s.id === +b.dataset.session; })[0];
      state.own = false; root.querySelector('[data-own-slot]').classList.remove('is-selected');
      renderSlots(); update(); setTimeout(function () { go(STEP_DETAILS); }, 260);
    }
    else if (e.target.closest('[data-own-slot]')) {
      state.own = true; state.session = null;
      root.querySelector('[data-own-slot]').classList.add('is-selected');
      renderSlots(); update();
    }
    else if ((b = e.target.closest('[data-step-tab]'))) { if (!b.disabled) go(+b.dataset.stepTab); }
    else if (e.target.closest('[data-next]')) go(state.step + 1);
    else if (e.target.closest('[data-prev]')) go(state.step - 1);
  });

  form.addEventListener('submit', function (e) {
    var missing = ['name', 'email', 'phone'].filter(function (n) { return !form.elements[n].value.trim(); });
    if (missing.length || !form.elements.terms.checked) {
      e.preventDefault();
      go(STEP_DETAILS);
      var first = missing.length ? form.elements[missing[0]] : form.elements.terms;
      first.focus(); first.reportValidity && first.reportValidity();
      return;
    }
    var s = form.querySelector('[data-submit]');
    s.disabled = true; s.classList.add('is-disabled');
  });

  /* --- Pré-remplissage par lien --- */
  var P = D.pre || {};
  if (P.program && D.programs.some(function (p) { return p.slug === P.program; })) state.program = P.program;
  if (P.format === 'online' || P.format === 'in_person') state.format = P.format;
  if (P.session) state.session = +P.session;
  renderPrograms();
  var start = 0;
  if (state.program) start = 1;
  if (state.program && state.format) start = STEP_TIME;
  if (start) setTimeout(function () { go(start); }, 60); else update();
})();
