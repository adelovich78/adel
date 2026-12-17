/* ============================================================
   Yıldız Oto Market — site eklentileri
   · KVKK / çerez onay bandı
   · Yasal bağlantılar ve bülten formu (alt bant)
   · Sepeti tamamlama düğmesi (/siparis)
   · Açık / koyu tema düğmesi
   Vitrin React ile oluşturulduğundan, bu bileşenler sayfa
   yüklendikten sonra eklenir ve silinirse yeniden eklenir.
   ============================================================ */
(function () {
  'use strict';
  if (window.__yomExtras) return;
  window.__yomExtras = true;

  var CART_KEY = 'yildiz-cart';
  var LANG_KEY = 'yildiz-lang';
  var CONSENT_KEY = 'yom_consent';
  var THEME_KEY = 'yom-theme';
  var path = location.pathname;
  var onShopPage = /^\/(siparis|siparis-takip|abonelik|yasal|admin|hesap|odeme)/.test(path);

  function lang() {
    try { return localStorage.getItem(LANG_KEY) === 'en' ? 'en' : 'tr'; } catch (e) { return 'tr'; }
  }
  var T = {
    tr: {
      cookieTitle: 'Çerez ve gizlilik bilgilendirmesi',
      cookieText: 'Sitemizde, sepetinizin ve dil tercihinizin çalışması için zorunlu çerezler/yerel depolama kullanılır. Reklam veya izleme çerezi kullanmıyoruz. Ayrıntılar için çerez politikamızı inceleyebilirsiniz.',
      accept: 'Kabul ediyorum', onlyReq: 'Sadece zorunlu olanlar', cookiePolicy: 'Çerez Politikası', privacy: 'KVKK Aydınlatma Metni',
      legalTitle: 'Yasal bilgiler', helpTitle: 'Müşteri hizmetleri',
      newsTitle: 'Kampanyalardan haberdar olun',
      newsText: 'E-posta adresinizi bırakın, yeni ürün ve indirimleri gönderelim. Dilediğiniz zaman çıkabilirsiniz.',
      newsConsent: 'Ticari elektronik ileti gönderilmesine ve bu amaçla kişisel verilerimin işlenmesine açık rıza veriyorum.',
      newsBtn: 'Abone ol', newsPh: 'eposta@ornek.com',
      newsErr: 'Lütfen e-posta adresinizi ve onay kutusunu kontrol edin.',
      cartBtn: 'Siparişi tamamla', items: 'ürün', track: 'Sipariş takibi', contact: 'İletişim ve iade',
      toDark: 'Koyu temaya geç', toLight: 'Açık temaya geç',
      account: 'Giriş yap / üye ol', myAccount: 'Hesabım', accountLink: 'Hesabım ve siparişlerim',
      adminLink: 'Yönetim paneli', toTop: 'Başa dön', credit: 'Tasarım ve geliştirme',
      accInfo: 'Hesabınızdaki bilgiler kullanılacak', accEdit: 'Değiştir'
    },
    en: {
      cookieTitle: 'Cookie and privacy notice',
      cookieText: 'We only use strictly necessary cookies/local storage so your cart and language preference work. We do not use advertising or tracking cookies.',
      accept: 'I accept', onlyReq: 'Essential only', cookiePolicy: 'Cookie Policy', privacy: 'Privacy Notice (KVKK)',
      legalTitle: 'Legal', helpTitle: 'Customer service',
      newsTitle: 'Get our offers',
      newsText: 'Leave your e-mail to receive new products and discounts. You can unsubscribe at any time.',
      newsConsent: 'I consent to receiving commercial electronic messages and to the processing of my personal data for this purpose.',
      newsBtn: 'Subscribe', newsPh: 'you@example.com',
      newsErr: 'Please check your e-mail address and the consent box.',
      cartBtn: 'Complete order', items: 'items', track: 'Order tracking', contact: 'Contact & returns',
      toDark: 'Switch to dark theme', toLight: 'Switch to light theme',
      account: 'Sign in / register', myAccount: 'My account', accountLink: 'My account and orders',
      adminLink: 'Store management', toTop: 'Back to top', credit: 'Design and development',
      accInfo: 'Your account details will be used', accEdit: 'Change'
    }
  };
  function t(k) { return (T[lang()] || T.tr)[k]; }

  var LEGAL = [
    ['mesafeli-satis', 'Mesafeli Satış Sözleşmesi'],
    ['on-bilgilendirme', 'Ön Bilgilendirme Formu'],
    ['iade', 'İptal, İade ve Cayma Hakkı'],
    ['teslimat', 'Teslimat ve Kargo'],
    ['garanti', 'Garanti ve Satış Sonrası'],
    ['kvkk', 'KVKK Aydınlatma Metni'],
    ['gizlilik', 'Gizlilik Politikası'],
    ['cerez', 'Çerez Politikası'],
    ['kullanim', 'Kullanım Koşulları'],
    ['satici', 'Satıcı Bilgileri']
  ];

  // ---------- Stiller ----------
  // Renkler değişkenlerden gelir; açık temada aşağıdaki blok devreye girer.
  var css = ''
    + ':root{--yl-bg:#06101f;--yl-fg:#c7d0e2;--yl-head:#fff;--yl-muted:#8a98b4;--yl-muted2:#9fadc6;'
    + '--yl-rule:rgba(255,255,255,.1);--yl-field-bg:#0d1a2e;--yl-field-bd:#2a3b5c;--yl-field-fg:#fff;'
    + '--yl-ck-bg:#101c33;--yl-ck-fg:#dfe6f2;--yl-ck-ok-bg:#f5b82e;--yl-ck-ok-fg:#1b1300;--yl-ck-min-bg:#1d2b47;--yl-ck-min-fg:#dfe6f2;--yl-ck-link:#8ab4ff;--yl-err:#ffb4b4;--yl-ok:#8ce0a8}'
    + 'html[data-theme="light"]{--yl-bg:#eef1f7;--yl-fg:#3a4769;--yl-head:#0a1630;--yl-muted:#64708c;--yl-muted2:#5a6782;'
    + '--yl-rule:rgba(10,22,48,.12);--yl-field-bg:#fff;--yl-field-bd:#c8d0e0;--yl-field-fg:#121829;'
    + '--yl-ck-bg:#fff;--yl-ck-fg:#121829;--yl-ck-ok-bg:#0a1630;--yl-ck-ok-fg:#fff;--yl-ck-min-bg:#e3e8f2;--yl-ck-min-fg:#0a1630;--yl-ck-link:#1f4f9c;--yl-err:#b32020;--yl-ok:#116b32}'
    + '#yom-x{font-family:Manrope,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
    + '#yom-x a{color:inherit}'
    + '.yom-legal{background:var(--yl-bg);color:var(--yl-fg);padding:30px 0 22px;font-size:14px;line-height:1.7}'
    + '.yom-in{max-width:1180px;margin:0 auto;padding:0 20px}'
    + '.yom-cols{display:grid;grid-template-columns:1.1fr 1fr 1.2fr;gap:28px}'
    + '@media(max-width:860px){.yom-cols{grid-template-columns:1fr}}'
    + '.yom-legal h4{font-family:Sora,Manrope,sans-serif;color:var(--yl-head);font-size:14px;margin:0 0 10px;letter-spacing:.02em}'
    + '.yom-links{display:flex;flex-direction:column;gap:6px}'
    + '.yom-links a,.yom-legal a{color:var(--yl-fg);text-decoration:none}'
    + '.yom-links a:hover,.yom-legal a:hover{color:#f2a516;text-decoration:underline}'
    + 'html[data-theme="light"] .yom-links a:hover,html[data-theme="light"] .yom-legal a:hover{color:#1f4f9c}'
    + '.yom-news input[type=email]{width:100%;border:1px solid var(--yl-field-bd);background:var(--yl-field-bg);color:var(--yl-field-fg);border-radius:10px;padding:11px 13px;font:inherit}'
    + '.yom-news input[type=email]:focus{outline:none;border-color:#f2a516}'
    + '.yom-news button{background:#f2a516;color:#1b1300;border:0;border-radius:10px;padding:11px 18px;font-weight:800;cursor:pointer;font:700 14px Manrope,sans-serif}'
    + '.yom-news label{display:flex;gap:8px;align-items:flex-start;font-size:12.5px;color:var(--yl-muted2);margin:10px 0 0;cursor:pointer}'
    + '.yom-news input[type=checkbox]{margin-top:2px;width:16px;height:16px;flex:none;accent-color:#f2a516}'
    + '.yom-msg{font-size:13px;margin-top:10px;min-height:18px}'
    + '.yom-note{border-top:1px solid var(--yl-rule);margin-top:22px;padding-top:14px;color:var(--yl-muted);font-size:12.5px}'
    + '#yom-cookie{position:fixed;left:16px;right:16px;bottom:16px;z-index:2147483000;background:var(--yl-ck-bg);color:var(--yl-ck-fg);border:1px solid var(--yl-rule);border-radius:16px;box-shadow:0 18px 50px rgba(6,16,31,.28);padding:18px 20px;max-width:720px;margin:0 auto;font-size:14px;line-height:1.6}'
    + '#yom-cookie b{display:block;font-family:Sora,sans-serif;margin-bottom:6px}'
    + '#yom-cookie .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;align-items:center}'
    + '#yom-cookie button{border:0;border-radius:10px;padding:11px 18px;font:700 14px Manrope,sans-serif;cursor:pointer}'
    + '#yom-cookie .ok{background:var(--yl-ck-ok-bg);color:var(--yl-ck-ok-fg)}#yom-cookie .min{background:var(--yl-ck-min-bg);color:var(--yl-ck-min-fg)}'
    + '#yom-cookie a{color:var(--yl-ck-link)}'
    + '#yom-cart{position:fixed;right:18px;bottom:88px;z-index:2147482000;background:#f2a516;color:#1b1300;border-radius:999px;padding:14px 20px;font:800 15px Manrope,sans-serif;text-decoration:none;box-shadow:0 12px 30px rgba(6,16,31,.3);display:none;align-items:center;gap:10px}'
    + '#yom-cart:hover{filter:brightness(.96)}'
    + '#yom-cart i{font-style:normal;background:#0a1630;color:#fff;border-radius:999px;padding:2px 9px;font-size:13px}'
    + '@media(max-width:600px){#yom-cart{right:12px;bottom:84px;padding:12px 16px;font-size:14px}}'
    // Yönetim paneli bağlantısı : görünür ama dikkat çekmeyen
    + '.yom-links a.yom-admin{color:var(--yl-muted);font-size:12.5px;opacity:.75}'
    + '.yom-links a.yom-admin:hover{opacity:1;text-decoration:underline}'
    // Webina künyesi
    + '.yom-credit{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid var(--yl-rule)}'
    + '.yom-credit a{display:inline-flex;align-items:center;gap:11px;text-decoration:none;color:var(--yl-muted);font-size:12.5px;opacity:.85;transition:opacity .15s}'
    + '.yom-credit a:hover{opacity:1}'
    + '.yom-credit img{height:52px;width:auto;display:block}'
    + '.yom-credit .wb-d{display:none}'
    + 'html[data-theme="light"] .yom-credit .wb-d{display:block}'
    + 'html[data-theme="light"] .yom-credit .wb-l{display:none}'
    // Başa dön düğmesi — sol altta, sepet ve WhatsApp düğmelerinden uzakta
    + '#yom-top{position:fixed;left:18px;bottom:18px;z-index:2147481000;width:44px;height:44px;border:1px solid var(--yl-rule);border-radius:999px;'
    + 'background:var(--yl-ck-bg);color:var(--yl-ck-fg);box-shadow:0 10px 26px rgba(6,16,31,.26);cursor:pointer;padding:0;'
    + 'display:flex;align-items:center;justify-content:center;opacity:0;visibility:hidden;transform:translateY(10px);transition:opacity .2s,transform .2s,visibility .2s}'
    + '#yom-top.on{opacity:.92;visibility:visible;transform:none}'
    + '#yom-top:hover{opacity:1}'
    + '#yom-top:focus-visible{outline:2px solid #f2a516;outline-offset:2px}'
    + '#yom-top svg{width:20px;height:20px}'
    // Telefonda başa dön düğmesi künyenin üstüne gelmesin
    + '@media(max-width:600px){#yom-top{left:12px;bottom:12px;width:40px;height:40px}.yom-credit{padding-bottom:46px}}'
    + '@media print{#yom-top{display:none}}';

  function injectCss() {
    if (document.getElementById('yom-x-css')) return;
    var s = document.createElement('style');
    s.id = 'yom-x-css';
    s.textContent = css;
    document.head.appendChild(s);
  }

  // ---------- Alt bant (yasal + bülten) ----------
  function legalBar() {
    var wrap = document.createElement('div');
    wrap.className = 'yom-legal';
    var links = LEGAL.map(function (l) { return '<a href="/yasal/?s=' + l[0] + '">' + l[1] + '</a>'; }).join('');
    wrap.innerHTML = ''
      + '<div class="yom-in"><div class="yom-cols">'
      + '<div><h4>' + t('legalTitle') + '</h4><div class="yom-links">' + links + '</div></div>'
      + '<div><h4>' + t('helpTitle') + '</h4><div class="yom-links">'
      + '<a href="/siparis-takip/">' + t('track') + '</a>'
      + '<a href="/siparis/">' + t('cartBtn') + '</a>'
      + '<a href="/hesap/">' + t('accountLink') + '</a>'
      + '<a href="/yasal/?s=iade">' + t('contact') + '</a>'
      + '<a href="#cerez" data-cookie-prefs>' + t('cookiePolicy') + '</a>'
      + '<a class="yom-admin" href="/admin/" rel="nofollow">' + t('adminLink') + '</a>'
      + '</div></div>'
      + '<div class="yom-news"><h4>' + t('newsTitle') + '</h4><p style="margin:0 0 10px">' + t('newsText') + '</p>'
      + '<form id="yom-news-f" novalidate><div style="display:flex;gap:8px;flex-wrap:wrap">'
      + '<input type="email" name="email" required placeholder="' + t('newsPh') + '" style="flex:1 1 180px" autocomplete="email">'
      + '<button type="submit">' + t('newsBtn') + '</button></div>'
      + '<input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">'
      + '<label><input type="checkbox" name="consent" value="1"><span>' + t('newsConsent') + ' <a href="/yasal/?s=acik-riza">↗</a></span></label>'
      + '<div class="yom-msg" id="yom-news-m" role="status"></div></form></div>'
      + '</div>'
      + '<p class="yom-note">Bu site üzerinden yapılan satışlar 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümlerine tabidir. '
      + 'Siparişlerde ön bilgilendirme formu ve mesafeli satış sözleşmesi, onayınızın ardından e-posta ile tarafınıza gönderilir.</p>'
      + webinaCredit()
      + '</div>';
    return wrap;
  }

  /** Webina künyesi — açık / koyu temaya göre iki logo. */
  function webinaCredit() {
    return '<div class="yom-credit"><a href="https://webina.com.tr" target="_blank" rel="noopener">'
      + '<img class="wb-l" src="/assets/webina-light.webp" width="400" height="330" alt="Webina — Digital Creation Agency" loading="lazy" decoding="async">'
      + '<img class="wb-d" src="/assets/webina-dark.webp" width="400" height="328" alt="Webina — Digital Creation Agency" loading="lazy" decoding="async">'
      + '<span>' + t('credit') + ': <b>Webina</b> · Digital Creation Agency</span></a></div>';
  }

  // ---------- Başa dön ----------
  function topBtn() {
    var b = document.getElementById('yom-top');
    if (!b) {
      b = document.createElement('button');
      b.id = 'yom-top';
      b.type = 'button';
      b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"></path></svg>';
      b.addEventListener('click', function () {
        var smooth = !window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo(smooth ? { top: 0, behavior: 'smooth' } : 0, 0);
      });
      document.body.appendChild(b);
    }
    b.setAttribute('aria-label', t('toTop'));
    b.title = t('toTop');
    return b;
  }
  function wireTopBtn() {
    var b = topBtn(), tick = false;
    function upd() {
      tick = false;
      b.classList.toggle('on', (window.pageYOffset || document.documentElement.scrollTop) > 420);
    }
    window.addEventListener('scroll', function () {
      if (tick) return;
      tick = true;
      window.requestAnimationFrame ? requestAnimationFrame(upd) : setTimeout(upd, 60);
    }, { passive: true });
    upd();
  }

  function wireNews(root) {
    var f = root.querySelector('#yom-news-f');
    if (!f) return;
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var msg = root.querySelector('#yom-news-m');
      var email = (f.email.value || '').trim();
      var consent = f.consent.checked;
      if (!email || email.indexOf('@') < 1 || !consent) { msg.style.color = 'var(--yl-err)'; msg.textContent = t('newsErr'); return; }
      msg.style.color = 'var(--yl-muted2)';
      msg.textContent = '…';
      var body = new URLSearchParams({ email: email, consent: '1', website: f.website.value || '' });
      fetch('/api/subscribe.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body: body.toString() })
        .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Beklenmeyen bir hata oluştu.' }; }); })
        .then(function (d) {
          msg.style.color = d.ok ? 'var(--yl-ok)' : 'var(--yl-err)';
          msg.textContent = d.message || (d.ok ? 'Teşekkürler!' : 'İşlem tamamlanamadı.');
          if (d.ok) f.reset();
        })
        .catch(function () { msg.style.color = 'var(--yl-err)'; msg.textContent = 'Bağlantı kurulamadı, lütfen tekrar deneyin.'; });
    });
  }

  // ---------- Çerez onayı ----------
  function consentStored() {
    try { return localStorage.getItem(CONSENT_KEY); } catch (e) { return null; }
  }
  function storeConsent(v) {
    try { localStorage.setItem(CONSENT_KEY, v + '|' + new Date().toISOString()); } catch (e) {}
    try { document.cookie = CONSENT_KEY + '=' + v + ';path=/;max-age=31536000;samesite=Lax'; } catch (e) {}
  }
  function cookieBanner() {
    var d = document.createElement('div');
    d.id = 'yom-cookie';
    d.setAttribute('role', 'dialog');
    d.setAttribute('aria-label', t('cookieTitle'));
    d.innerHTML = '<b>' + t('cookieTitle') + '</b><div>' + t('cookieText')
      + ' <a href="/yasal/?s=cerez">' + t('cookiePolicy') + '</a> · <a href="/yasal/?s=kvkk">' + t('privacy') + '</a></div>'
      + '<div class="row"><button class="ok" data-c="all">' + t('accept') + '</button>'
      + '<button class="min" data-c="essential">' + t('onlyReq') + '</button></div>';
    d.addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-c]');
      if (!b) return;
      storeConsent(b.getAttribute('data-c'));
      d.remove();
    });
    return d;
  }
  function showCookie() {
    if (document.getElementById('yom-cookie')) return;
    document.body.appendChild(cookieBanner());
  }

  // ---------- Sepet düğmesi ----------
  function cartCount() {
    try {
      var c = JSON.parse(localStorage.getItem(CART_KEY) || '{}');
      var n = 0;
      for (var k in c) if (Object.prototype.hasOwnProperty.call(c, k)) n += Math.max(0, parseInt(c[k], 10) || 0);
      return n;
    } catch (e) { return 0; }
  }
  // ---------------------------------------------------------------------
  // Sepet panelinde üyenin bilgilerini otomatik doldurma
  // Vitrin React ile yazıldığı ve yeniden derlenemediği için alanlar
  // yer tutucu metinlerinden bulunur; değer React'in gördüğü biçimde,
  // yerel "value" ayarlayıcısı ve input olayıyla yazılır.
  // ---------------------------------------------------------------------
  var ME = null, meAsked = false;

  function askMe(cb) {
    if (ME) { cb(ME); return; }
    if (meAsked) return;
    meAsked = true;
    try {
      fetch('/api/form-bilgi.php', { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) { if (d && d.in) { ME = d; cb(d); } })
        .catch(function () {});
    } catch (e) {}
  }

  // React'in denetlediği alana değer yazar (düz el.value = x çalışmaz).
  function setField(el, val) {
    try {
      var proto = el.tagName === 'TEXTAREA'
        ? window.HTMLTextAreaElement.prototype
        : window.HTMLInputElement.prototype;
      var setter = Object.getOwnPropertyDescriptor(proto, 'value').set;
      setter.call(el, val);
      el.dispatchEvent(new Event('input', { bubbles: true }));
      el.dispatchEvent(new Event('change', { bubbles: true }));
    } catch (e) {}
  }

  // Sepet paneli: "WhatsApp ile sipariş ver" düğmesinden yukarı çıkıp
  // alanları da kapsayan kutuyu buluruz. Sayfadaki başka formlara dokunulmaz.
  function cartRoot() {
    var btns = document.querySelectorAll('button, a');
    for (var i = 0; i < btns.length; i++) {
      var t = (btns[i].textContent || '').trim().toLowerCase();
      if (t.indexOf('whatsapp ile sipariş') !== 0 && t.indexOf('order on whatsapp') !== 0) continue;
      var n = btns[i];
      for (var k = 0; k < 8 && n; k++) {
        if (n.querySelector && n.querySelector('input[placeholder], textarea[placeholder]')) return n;
        n = n.parentElement;
      }
    }
    return null;
  }

  // Yer tutucusu verilen önekle başlayan, henüz doldurulmamış boş alan.
  function fieldFor(root, prefixes) {
    var all = root.querySelectorAll('input[placeholder], textarea[placeholder]');
    for (var i = 0; i < all.length; i++) {
      var el = all[i];
      if (el.getAttribute('data-yom-filled')) continue;
      if (el.value) continue;
      var ph = (el.getAttribute('placeholder') || '').toLowerCase();
      for (var j = 0; j < prefixes.length; j++) {
        if (ph.indexOf(prefixes[j]) === 0) return el;
      }
    }
    return null;
  }

  // Üye giriş yaptıysa aynı bilgileri bir daha sormayız: alanlar hesaptan
  // doldurulur, sonra gizlenir ve yerine kısa bir özet konur. Alanlar DOM'da
  // kalır (WhatsApp mesajını React onlardan kurar). "Değiştir" ile geri açılır.
  var accEditing = false;

  function hideRule() {
    if (document.getElementById('yom-acc-css')) return;
    var st = document.createElement('style');
    st.id = 'yom-acc-css';
    st.textContent = '[data-yom-acc-hide]{display:none !important}'
      + '.yom-acc{border:1px solid rgba(128,128,128,.35);border-radius:10px;padding:10px 12px;'
      + 'font-size:14px;line-height:1.5}'
      + '.yom-acc b{font-weight:600}'
      + '.yom-acc .yom-acc-foot{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center;'
      + 'margin-top:6px;font-size:13px;opacity:.75}'
      + '.yom-acc button{font:inherit;color:inherit;background:none;border:0;padding:0;'
      + 'text-decoration:underline;cursor:pointer}';
    document.head.appendChild(st);
  }

  function accBox(me, withAddr) {
    var d = document.createElement('div');
    d.className = 'yom-acc';
    d.id = 'yom-acc';
    var line = document.createElement('div');
    var b = document.createElement('b');
    b.textContent = me.name || '';
    line.appendChild(b);
    if (me.phone) line.appendChild(document.createTextNode(' · ' + me.phone));
    d.appendChild(line);
    if (withAddr && me.address) {
      var a = document.createElement('div');
      a.style.opacity = '.85';
      a.textContent = me.address;
      d.appendChild(a);
    }
    var foot = document.createElement('div');
    foot.className = 'yom-acc-foot';
    var sp = document.createElement('span');
    sp.textContent = t('accInfo');
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = t('accEdit');
    btn.addEventListener('click', function () {
      accEditing = true;                       // müşteri elle yazmak istiyor
      var box = document.getElementById('yom-acc');
      if (box) box.remove();
      var hidden = document.querySelectorAll('[data-yom-acc-hide]');
      for (var i = 0; i < hidden.length; i++) hidden[i].removeAttribute('data-yom-acc-hide');
    });
    foot.appendChild(sp);
    foot.appendChild(btn);
    d.appendChild(foot);
    return d;
  }

  function fillCart() {
    if (onShopPage) return;                       // PHP sayfaları kendi doldurur
    var root = cartRoot();
    if (!root) return;
    askMe(function (me) {
      var pairs = [
        [['ad soyad', 'full name'], me.name],
        [['telefon', 'phone'], me.phone],
        [['teslimat adresi', 'delivery address'], me.address]
      ];
      for (var i = 0; i < pairs.length; i++) {
        if (!pairs[i][1]) continue;
        var el = fieldFor(root, pairs[i][0]);
        if (!el) continue;
        el.setAttribute('data-yom-filled', '1');  // bir kez; sonra müşteriye bırakılır
        setField(el, pairs[i][1]);
      }
      if (accEditing) return;
      hideRule();

      // Ad ve telefon aynı satırda; o satırın tamamını gizleriz.
      var nameEl = null, addrEl = null;
      var all = root.querySelectorAll('input[placeholder], textarea[placeholder]');
      for (var j = 0; j < all.length; j++) {
        var ph = (all[j].getAttribute('placeholder') || '').toLowerCase();
        if (ph.indexOf('ad soyad') === 0 || ph.indexOf('full name') === 0) nameEl = all[j];
        else if (ph.indexOf('teslimat adresi') === 0 || ph.indexOf('delivery address') === 0) addrEl = all[j];
      }
      if (!nameEl || !nameEl.value) return;       // doldurulamadıysa hiçbir şeyi gizleme
      var row = nameEl.parentElement;
      if (!row || row === root) return;

      var withAddr = !!(addrEl && addrEl.value);
      row.setAttribute('data-yom-acc-hide', '1');
      if (withAddr) addrEl.setAttribute('data-yom-acc-hide', '1');
      else if (addrEl) addrEl.removeAttribute('data-yom-acc-hide');

      var box = document.getElementById('yom-acc');
      if (box && box.parentElement === row.parentElement) {
        // Özet duruyor; adres alanı açılıp kapandıysa yenile
        if (box.getAttribute('data-addr') === (withAddr ? '1' : '0')) return;
        box.remove();
        box = null;
      } else if (box) { box.remove(); box = null; }
      var nb = accBox(me, withAddr);
      nb.setAttribute('data-addr', withAddr ? '1' : '0');
      row.parentElement.insertBefore(nb, row);
    });
  }

  function cartBtn() {
    var a = document.getElementById('yom-cart');
    if (!a) {
      a = document.createElement('a');
      a.id = 'yom-cart';
      a.href = '/siparis/';
      document.body.appendChild(a);
    }
    var n = cartCount();
    a.innerHTML = '<span>' + t('cartBtn') + '</span><i>' + n + '</i>';
    a.style.display = (n > 0 && !onShopPage) ? 'inline-flex' : 'none';
  }


  // ---------- Açık / koyu tema ----------
  var SUN = '<svg class="yom-ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"></path></svg>';
  var MOON = '<svg class="yom-ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>';

  function themeNow() {
    var t = document.documentElement.getAttribute('data-theme');
    return t === 'light' ? 'light' : 'dark';
  }
  function applyTheme(v) {
    var d = document.documentElement;
    d.setAttribute('data-theme', v);
    d.style.colorScheme = v;
    var m = document.querySelector('meta[name="theme-color"]');
    if (m) m.setAttribute('content', v === 'light' ? '#f7f8fc' : '#0a1630');
    try { localStorage.setItem(THEME_KEY, v); } catch (e) {}
    syncThemeBtns();
  }
  function syncThemeBtns() {
    var light = themeNow() === 'light';
    var label = light ? t('toDark') : t('toLight');
    var list = document.querySelectorAll('.yom-theme-btn');
    for (var i = 0; i < list.length; i++) {
      list[i].setAttribute('aria-label', label);
      list[i].setAttribute('title', label);
      list[i].setAttribute('aria-pressed', light ? 'true' : 'false');
    }
  }
  function wireThemeBtn(b) {
    if (b.getAttribute('data-yom-wired')) return;
    b.setAttribute('data-yom-wired', '1');
    b.addEventListener('click', function () {
      applyTheme(themeNow() === 'light' ? 'dark' : 'light');
    });
  }
  function makeThemeBtn() {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'yom-theme-btn';
    b.innerHTML = SUN + MOON;
    wireThemeBtn(b);
    return b;
  }
  // PHP sayfalarındaki düğmeler HTML'de hazırdır: hemen bağlanır.
  function wireExistingThemeBtns() {
    var existing = document.querySelectorAll('.yom-theme-btn');
    for (var j = 0; j < existing.length; j++) wireThemeBtn(existing[j]);
    syncThemeBtns();
  }
  // Vitrinde düğme sepetin soluna eklenir. React hydration'ı bozmamak için
  // yalnızca mount() içinden, yani sayfa yerleştikten sonra çağrılır.
  function themeBtn() {
    if (!onShopPage) {
      var anchors = document.querySelectorAll('header [aria-label^="Sepetim"], header [aria-label^="My cart"], header [aria-label^="Cart"]');
      for (var i = 0; i < anchors.length; i++) {
        var a = anchors[i];
        var prev = a.previousElementSibling;
        if (prev && prev.classList && prev.classList.contains('yom-theme-btn')) continue;
        a.parentNode.insertBefore(makeThemeBtn(), a);
      }
    }
    wireExistingThemeBtns();
  }

  // ---------- Üyelik (hesabım) düğmesi ----------
  var USER_ICO = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
    + '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
  var meState = null;   // {logged, name} — bir kez sorulur

  function makeUserBtn() {
    var a = document.createElement('a');
    a.className = 'yom-user-btn';
    a.href = '/hesap/';
    a.innerHTML = USER_ICO;
    a.setAttribute('aria-label', t('account'));
    a.setAttribute('title', t('account'));
    return a;
  }
  function syncUserBtns() {
    if (!meState) return;
    var label = meState.logged ? (t('myAccount') + (meState.name ? ' · ' + meState.name : '')) : t('account');
    var list = document.querySelectorAll('.yom-user-btn');
    for (var i = 0; i < list.length; i++) {
      list[i].setAttribute('aria-label', label);
      list[i].setAttribute('title', label);
      if (meState.logged) list[i].classList.add('on'); else list[i].classList.remove('on');
    }
  }
  function fetchMe() {
    if (meState) { syncUserBtns(); return; }
    fetch('/api/me.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) { meState = { logged: !!(d && d.logged), name: (d && d.name) || '' }; syncUserBtns(); })
      .catch(function () {});
  }
  // Vitrinde düğme sepetin soluna eklenir (React hydration'dan sonra).
  function userBtn() {
    if (!onShopPage) {
      var anchors = document.querySelectorAll('header [aria-label^="Sepetim"], header [aria-label^="My cart"], header [aria-label^="Cart"]');
      for (var i = 0; i < anchors.length; i++) {
        var a = anchors[i];
        if (a.parentNode.querySelector('.yom-user-btn')) continue;
        a.parentNode.insertBefore(makeUserBtn(), a);
      }
    }
    fetchMe();
    syncUserBtns();
  }

  // ---------- Ürün yapılandırılmış verisi (SEO / yapay zekâ) ----------
  // Katalog admin panelinden değiştiği için JSON-LD, API'den okunarak üretilir.
  function productSchema() {
    if (onShopPage || document.getElementById('yom-ld')) return;
    fetch('/api/products.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var list = (d && d.products) || [];
        if (!list.length || document.getElementById('yom-ld')) return;
        var items = [];
        for (var i = 0; i < list.length && i < 60; i++) {
          var p = list[i];
          var name = (p.name && (p.name.tr || p.name.en)) || '';
          if (!name || !(p.price > 0)) continue;
          var item = {
            '@type': 'Product',
            name: name,
            image: location.origin + (p.img || ''),
            sku: p.sku || p.id,
            offers: {
              '@type': 'Offer',
              price: String(p.price),
              priceCurrency: 'TRY',
              availability: p.stock_state === 'out' ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
              url: location.origin + '/#store'
            }
          };
          if (p.brand) item.brand = { '@type': 'Brand', name: p.brand };
          if (p.desc && (p.desc.tr || p.desc.en)) item.description = p.desc.tr || p.desc.en;
          if (p.cat && p.cat.tr) item.category = p.cat.tr;
          items.push({ '@type': 'ListItem', position: items.length + 1, item: item });
        }
        if (!items.length) return;
        var el = document.createElement('script');
        el.type = 'application/ld+json';
        el.id = 'yom-ld';
        el.textContent = JSON.stringify({
          '@context': 'https://schema.org',
          '@type': 'ItemList',
          name: 'Yıldız Oto Market ürün kataloğu',
          numberOfItems: items.length,
          itemListElement: items
        });
        document.head.appendChild(el);
      })
      .catch(function () {});
  }

  // ---------- Montaj ----------
  function mount() {
    injectCss();
    var root = document.getElementById('yom-x');
    if (!root && !onShopPage) {
      root = document.createElement('div');
      root.id = 'yom-x';
      root.appendChild(legalBar());
      document.body.appendChild(root);
      wireNews(root);
    }
    if (!consentStored()) showCookie();
    cartBtn();
    userBtn();
    themeBtn();
    topBtn();
    productSchema();
  }

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  ready(function () {
    injectCss();
    wireExistingThemeBtns();    // PHP sayfalarında tema düğmesi beklemeden çalışır
    wireTopBtn();               // başa dön düğmesi her sayfada çalışır
    // Vitrin React'in yerleşmesini bekle, sonra ekle
    setTimeout(mount, 400);
    setTimeout(mount, 1600);
    setInterval(cartBtn, 1500);
    setInterval(fillCart, 900);   // sepet paneli açıldığında alanları doldur
    document.addEventListener('click', function (ev) {
      var p = ev.target.closest('[data-cookie-prefs]');
      if (!p) return;
      ev.preventDefault();
      try { localStorage.removeItem(CONSENT_KEY); } catch (e) {}
      showCookie();
    });
    // React yeniden çizip bileşenleri kaldırırsa geri ekle
    if (window.MutationObserver) {
      var mo = new MutationObserver(function () {
        if (onShopPage) return;
        if (!document.getElementById('yom-x')) mount();
        else if (!document.querySelector('.yom-theme-btn')) { themeBtn(); userBtn(); }
        else if (!document.querySelector('.yom-user-btn')) userBtn();
      });
      mo.observe(document.body, { childList: true });
    }
  });
})();
