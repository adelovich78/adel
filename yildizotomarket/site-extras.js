/* ============================================================
   Yıldız Oto Market — site eklentileri
   · KVKK / çerez onay bandı
   · Yasal bağlantılar ve bülten formu (alt bant)
   · Sepeti tamamlama düğmesi (/siparis)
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
  var path = location.pathname;
  var onShopPage = /^\/(siparis|siparis-takip|abonelik|yasal|admin)/.test(path);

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
      cartBtn: 'Siparişi tamamla', items: 'ürün', track: 'Sipariş takibi', contact: 'İletişim ve iade'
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
      cartBtn: 'Complete order', items: 'items', track: 'Order tracking', contact: 'Contact & returns'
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
  var css = ''
    + '#yom-x{font-family:Manrope,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}'
    + '#yom-x a{color:inherit}'
    + '.yom-legal{background:#06101f;color:#c7d0e2;padding:30px 0 22px;font-size:14px;line-height:1.7}'
    + '.yom-in{max-width:1180px;margin:0 auto;padding:0 20px}'
    + '.yom-cols{display:grid;grid-template-columns:1.1fr 1fr 1.2fr;gap:28px}'
    + '@media(max-width:860px){.yom-cols{grid-template-columns:1fr}}'
    + '.yom-legal h4{font-family:Sora,Manrope,sans-serif;color:#fff;font-size:14px;margin:0 0 10px;letter-spacing:.02em}'
    + '.yom-links{display:flex;flex-direction:column;gap:6px}'
    + '.yom-links a,.yom-legal a{color:#c7d0e2;text-decoration:none}'
    + '.yom-links a:hover,.yom-legal a:hover{color:#f2a516;text-decoration:underline}'
    + '.yom-news input[type=email]{width:100%;border:1px solid #2a3b5c;background:#0d1a2e;color:#fff;border-radius:10px;padding:11px 13px;font:inherit}'
    + '.yom-news input[type=email]:focus{outline:none;border-color:#f2a516}'
    + '.yom-news button{background:#f2a516;color:#1b1300;border:0;border-radius:10px;padding:11px 18px;font-weight:800;cursor:pointer;font:700 14px Manrope,sans-serif}'
    + '.yom-news label{display:flex;gap:8px;align-items:flex-start;font-size:12.5px;color:#9fadc6;margin:10px 0 0;cursor:pointer}'
    + '.yom-news input[type=checkbox]{margin-top:2px;width:16px;height:16px;flex:none;accent-color:#f2a516}'
    + '.yom-msg{font-size:13px;margin-top:10px;min-height:18px}'
    + '.yom-note{border-top:1px solid rgba(255,255,255,.1);margin-top:22px;padding-top:14px;color:#8a98b4;font-size:12.5px}'
    + '#yom-cookie{position:fixed;left:16px;right:16px;bottom:16px;z-index:2147483000;background:#fff;color:#121829;border-radius:16px;box-shadow:0 18px 50px rgba(6,16,31,.28);padding:18px 20px;max-width:720px;margin:0 auto;font-size:14px;line-height:1.6}'
    + '#yom-cookie b{display:block;font-family:Sora,sans-serif;margin-bottom:6px}'
    + '#yom-cookie .row{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px;align-items:center}'
    + '#yom-cookie button{border:0;border-radius:10px;padding:11px 18px;font:700 14px Manrope,sans-serif;cursor:pointer}'
    + '#yom-cookie .ok{background:#0a1630;color:#fff}#yom-cookie .min{background:#eef1f7;color:#0a1630}'
    + '#yom-cookie a{color:#22355f}'
    + '#yom-cart{position:fixed;right:18px;bottom:88px;z-index:2147482000;background:#f2a516;color:#1b1300;border-radius:999px;padding:14px 20px;font:800 15px Manrope,sans-serif;text-decoration:none;box-shadow:0 12px 30px rgba(6,16,31,.3);display:none;align-items:center;gap:10px}'
    + '#yom-cart:hover{filter:brightness(.96)}'
    + '#yom-cart i{font-style:normal;background:#0a1630;color:#fff;border-radius:999px;padding:2px 9px;font-size:13px}'
    + '@media(max-width:600px){#yom-cart{right:12px;bottom:84px;padding:12px 16px;font-size:14px}}';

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
      + '<a href="/yasal/?s=iade">' + t('contact') + '</a>'
      + '<a href="#cerez" data-cookie-prefs>' + t('cookiePolicy') + '</a>'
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
      + '</div>';
    return wrap;
  }

  function wireNews(root) {
    var f = root.querySelector('#yom-news-f');
    if (!f) return;
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var msg = root.querySelector('#yom-news-m');
      var email = (f.email.value || '').trim();
      var consent = f.consent.checked;
      if (!email || email.indexOf('@') < 1 || !consent) { msg.style.color = '#ffb4b4'; msg.textContent = t('newsErr'); return; }
      msg.style.color = '#9fadc6';
      msg.textContent = '…';
      var body = new URLSearchParams({ email: email, consent: '1', website: f.website.value || '' });
      fetch('/api/subscribe.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body: body.toString() })
        .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Beklenmeyen bir hata oluştu.' }; }); })
        .then(function (d) {
          msg.style.color = d.ok ? '#8ce0a8' : '#ffb4b4';
          msg.textContent = d.message || (d.ok ? 'Teşekkürler!' : 'İşlem tamamlanamadı.');
          if (d.ok) f.reset();
        })
        .catch(function () { msg.style.color = '#ffb4b4'; msg.textContent = 'Bağlantı kurulamadı, lütfen tekrar deneyin.'; });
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
  }

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  ready(function () {
    // Vitrin React'in yerleşmesini bekle, sonra ekle
    setTimeout(mount, 400);
    setTimeout(mount, 1600);
    setInterval(cartBtn, 1500);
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
        if (!onShopPage && !document.getElementById('yom-x')) mount();
      });
      mo.observe(document.body, { childList: true });
    }
  });
})();
