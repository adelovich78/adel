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
  // PHP'nin kendi başlık ve alt bilgisini ürettiği sayfalar. Ürün sayfası da
  // buraya dahildir: aksi hâlde vitrin alt bilgisi ikinci kez eklenir.
  var onShopPage = /^\/(siparis|siparis-takip|abonelik|yasal|admin|hesap|odeme|urun|silecek|aku)/.test(path);

  function lang() {
    try { return localStorage.getItem(LANG_KEY) === 'en' ? 'en' : 'tr'; } catch (e) { return 'tr'; }
  }
  // PHP sayfaları (ürün sayfası) localStorage'ı okuyamaz; dil tercihi bu yüzden
  // ayrıca çereze yazılır. Zorunlu bir çerezdir: hiçbir takip yapmaz.
  var sonDil = null;
  function dilCerezi() {
    var d = lang();
    if (d === sonDil) return;
    var ilk = sonDil === null;
    sonDil = d;
    try { document.cookie = LANG_KEY + '=' + d + ';path=/;max-age=31536000;samesite=lax'; } catch (e) {}
    // Dil değişti: "Fiyat için arayın" / "Call for price" yazısı da çevrilsin.
    // (React kartı yeniden çizmezse metin eski dilde kalırdı.)
    if (!ilk && typeof araUygula === 'function') { try { araUygula(); } catch (e) {} }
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
      accInfo: 'Hesabınızdaki bilgiler kullanılacak', accEdit: 'Değiştir',
      searchPh: 'Ürün, marka veya kod ara…', allBrands: 'Tüm markalar',
      slcMenu: 'Silecek Bul', akuBas: 'Aracına uygun aküyü bul', akuAlt: 'Marka, model ve yılı seç; uyan aküleri göster.',
      slcBas: 'Aracına uygun sileceği bul', slcAlt: 'Marka, model ve yılı seç; uyan silecekleri göster.',
      sortDef: 'Sıralama', sortUp: 'Fiyat: düşükten yükseğe',
      sortDown: 'Fiyat: yüksekten düşüğe', sortName: 'İsme göre (A–Z)',
      inStock: 'Sadece stoktakiler', clearF: 'Temizle',
      foundOne: 'ürün', noResult: 'Aramanıza uygun ürün bulunamadı.'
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
      accInfo: 'Your account details will be used', accEdit: 'Change',
      searchPh: 'Search by product, brand or code…', allBrands: 'All brands',
      slcMenu: 'Wiper Finder', akuBas: 'Find the right battery for your car', akuAlt: 'Pick make, model and year to see what fits.',
      slcBas: 'Find the right wipers for your car', slcAlt: 'Pick make, model and year to see what fits.',
      sortDef: 'Sort by', sortUp: 'Price: low to high',
      sortDown: 'Price: high to low', sortName: 'Name (A–Z)',
      inStock: 'In stock only', clearF: 'Clear',
      foundOne: 'products', noResult: 'No product matches your search.'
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
    + '#yom-cookie a{color:var(--yl-ck-link);text-decoration:underline}'
    // Telefonda bant alçalır: iki düğme yan yana, sayfanın ana düğmesi görünür kalır
    + '@media(max-width:600px){#yom-cookie{left:10px;right:10px;bottom:10px;padding:12px 14px;font-size:12.5px;line-height:1.45}#yom-cookie b{margin-bottom:3px}#yom-cookie .row{flex-wrap:nowrap;margin-top:10px;gap:8px}#yom-cookie .row button{flex:1 1 0;padding:11px 6px;font-size:13px}}'
    // iPhone, 16 pikselden küçük yazılı kutuya dokununca sayfayı büyütür
    + '@media(max-width:767px){input:not([type=checkbox]):not([type=radio]),select,textarea{font-size:16px!important}}'
    + '#yom-cart{position:fixed;right:18px;bottom:88px;z-index:2147482000;background:#f2a516;color:#1b1300;border-radius:999px;padding:14px 20px;font:800 15px Manrope,sans-serif;text-decoration:none;box-shadow:0 12px 30px rgba(6,16,31,.3);display:none;align-items:center;gap:10px}'
    + '#yom-cart:hover{filter:brightness(.96)}'
    + '.yom-cart-ic{display:flex;align-items:center;justify-content:center;height:48px;border-radius:12px;background:#f2a516;color:#1b1300;font-weight:800;font-size:16px;text-decoration:none}'
    + '.yom-cart-ic:hover{filter:brightness(.96)}'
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
    + '@media print{#yom-top{display:none}}'
    // Mağaza arama çubuğu: vitrinin kendi renk değişkenlerini kullanır,
    // böylece açık ve koyu temada kendiliğinden uyumlu kalır.
    + '#yom-slc{margin-top:26px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}@media(max-width:760px){#yom-slc{grid-template-columns:1fr;gap:10px}}'
    + '#yom-slc a{display:flex;align-items:center;gap:14px;padding:14px 18px;border:1px solid var(--border);'
    + 'border-radius:16px;background:var(--card);color:inherit;text-decoration:none}'
    + '#yom-slc a:hover,#yom-slc a:focus-visible{border-color:#f2a516;outline:none}'
    + '#yom-slc svg{width:30px;height:30px;flex:none;color:#f2a516}'
    + '#yom-slc span{flex:1;min-width:0;font-size:13.5px;line-height:1.4;opacity:.95}'
    + '#yom-slc b{display:block;font-size:16px;font-weight:800}'
    + '#yom-slc i{font-style:normal;font-size:20px;color:#f2a516}'
    + '#yom-slc+#yom-ara{margin-top:14px}'
    + '#yom-ara{margin-top:26px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;'
    + 'font-family:Manrope,system-ui,sans-serif}'
    + '#yom-ara .yf{position:relative;flex:1 1 260px;min-width:180px}'
    + '#yom-ara .yf svg{position:absolute;left:12px;top:50%;margin-top:-9px;width:18px;height:18px;opacity:.55;pointer-events:none}'
    + '#yom-ara input[type=search]{width:100%;height:44px;border:1px solid var(--border);border-radius:999px;'
    + 'background:var(--card);color:var(--foreground);padding:0 16px 0 38px;font:600 14px Manrope,sans-serif;-webkit-appearance:none}'
    + '#yom-ara select{height:44px;border:1px solid var(--border);border-radius:999px;background:var(--card);'
    + 'color:var(--foreground);padding:0 34px 0 14px;font:600 14px Manrope,sans-serif;cursor:pointer;'
    + 'appearance:none;-webkit-appearance:none;background-image:linear-gradient(45deg,transparent 50%,currentColor 50%),linear-gradient(135deg,currentColor 50%,transparent 50%);'
    + 'background-position:calc(100% - 18px) 20px,calc(100% - 13px) 20px;background-size:5px 5px,5px 5px;background-repeat:no-repeat}'
    + '#yom-ara input[type=search]:focus,#yom-ara select:focus{outline:none;border-color:var(--primary)}'
    + '#yom-ara .ystok{display:flex;align-items:center;gap:8px;height:44px;padding:0 16px;border:1px solid var(--border);'
    + 'border-radius:999px;background:var(--card);color:var(--foreground);font:600 14px Manrope,sans-serif;cursor:pointer;white-space:nowrap}'
    + '#yom-ara .ystok input{width:16px;height:16px;accent-color:#f2a516;cursor:pointer}'
    + '#yom-ara .ytemiz{height:44px;padding:0 16px;border:1px solid var(--border);border-radius:999px;background:transparent;'
    + 'color:var(--muted-foreground);font:700 14px Manrope,sans-serif;cursor:pointer}'
    + '#yom-ara .yoff{display:none}'
    // Yol çizgisinden gelen kategori süzgeci rozeti (× ile kaldırılır)
    + '#yom-ara .ykat{display:inline-flex;align-items:center;gap:8px;height:44px;padding:0 10px 0 16px;'
    + 'border:1px solid var(--primary);border-radius:999px;background:color-mix(in oklab,var(--primary) 14%,transparent);'
    + 'color:var(--foreground);font:700 14px Manrope,sans-serif;cursor:pointer;max-width:100%}'
    + '#yom-ara .ykat span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
    + '#yom-ara .ykat i{font-style:normal;font-size:18px;line-height:1;width:22px;height:22px;border-radius:50%;'
    + 'display:flex;align-items:center;justify-content:center;background:var(--primary);color:#1b1300;flex:none}'
    + '#yom-ara .ykat:hover i{background:var(--foreground);color:var(--card)}'
    // .yoff kuralından sonra geldiği için gizleme burada tekrar yazılır
    + '#yom-ara .ykat.yoff{display:none}'
    + '#yom-ara .ytemiz:hover{color:var(--foreground);border-color:var(--primary)}'
    + '#yom-ara .ysonuc{flex:1 0 100%;font:600 13px Manrope,sans-serif;color:var(--muted-foreground);min-height:18px}'
    + '#yom-ara .ysonuc.bos{color:var(--destructive)}'
    // Kategori düğmeleri çubuğun hemen altına gelsin (vitrinin mt-10'u fazla)
    + '#yom-ara + div{margin-top:16px}'
    + '@media(max-width:520px){#yom-ara{gap:8px}'
    + '#yom-ara select,#yom-ara .ystok,#yom-ara .ytemiz{flex:1 1 46%;min-width:0;font-size:13px}'
    + '#yom-ara .ykat{flex:1 1 100%;font-size:13px}'
    + '#yom-ara select{padding-right:28px;text-overflow:ellipsis}'
    + '#yom-ara .ystok{padding:0 12px;overflow:hidden}}';

  // --- Kayan marka şeridi ---
  // Ana sayfada üstteki büyük fotoğrafla mağaza arasındaki boşluğa girer.
  // Logolar yönetim panelindeki “Markalar” sayfasından yüklenir.
  css += '.yom-mrk{padding:26px 0 30px;overflow:hidden;position:relative}'
    + '.yom-mrk-b{margin:0 0 16px;text-align:center;font:600 12px Manrope,sans-serif;'
    + 'letter-spacing:.14em;text-transform:uppercase;color:var(--muted-foreground,#6b7a99)}'
    + '.yom-mrk-p{position:relative;overflow:hidden;'
    // Kenarlarda yumuşak geçiş: logolar birden bitmesin
    + '-webkit-mask-image:linear-gradient(90deg,transparent,#000 9%,#000 91%,transparent);'
    + 'mask-image:linear-gradient(90deg,transparent,#000 9%,#000 91%,transparent)}'
    // Aralık gap ile değil öğenin kendi iç boşluğuyla verilir: şerit tam yarısı
    // kadar kaydığında ikinci kopya birincinin yerine oturur, sıçrama olmaz.
    + '.yom-mrk-y{display:flex;width:max-content;align-items:center;'
    + 'will-change:transform}'
    // Elle çekilebilir; dikey kaydırma sayfada kalır (telefon)
    + '.yom-mrk-p{cursor:grab;touch-action:pan-y;user-select:none;-webkit-user-select:none}'
    + '.yom-mrk-p.yom-tut,.yom-mrk-p.yom-tut *{cursor:grabbing}'
    + '.yom-mrk-l,.yom-mrk-l img{-webkit-user-drag:none}'
    // Logolar zeminsiz ve kendi renkleriyle durur. Zemin temizliği ile koyu
    // temaya uyarlama markaLogo() içinde yapılır; her tema kendi resmini gösterir.
    + '.yom-mrk-l{display:flex;align-items:center;justify-content:center;flex:none;'
    + 'height:64px;padding:0 34px;opacity:.94;transition:opacity .25s ease,transform .25s ease}'
    + '.yom-mrk-l:hover{opacity:1;transform:scale(1.07)}'
    + '.yom-mrk-l img{display:block;max-width:none}'
    + '.yom-mrk-l .yom-mrk-a{display:none}'
    + 'html[data-theme="light"] .yom-mrk-l .yom-mrk-a{display:block}'
    + 'html[data-theme="light"] .yom-mrk-l .yom-mrk-d{display:none}'
    // Hareketi azaltılmış cihazlarda kaymaz, sarmalayıp durur
    + '@media (prefers-reduced-motion:reduce){.yom-mrk-p{cursor:auto}.yom-mrk-y{flex-wrap:wrap;'
    + 'width:auto;justify-content:center}.yom-mrk-y .yom-mrk-k{display:none}}'
    + '@media (max-width:640px){.yom-mrk-l{height:52px;padding:0 20px;zoom:.82}}';

  // Fiyatı girilmemiş ürün: rakam yerine arama daveti, sepet düğmesi kapalı.
  css += '[data-yom-gizli]{display:none !important}.yom-ucuz{white-space:nowrap}.yom-ucuz b{font-weight:inherit}'
    + '.yom-depo b,.yom-depo i{display:block;font-style:normal;font-weight:700}'
    + '.yom-depo i{color:var(--muted-foreground);font-weight:600}';
  // Sekiz başlık geniş ekranda tek satıra sığsın
  css += 'header nav.ml-6{margin-left:12px;gap:0}header nav.ml-6 a{white-space:nowrap;padding-left:9px;padding-right:9px}';
  css += '.yom-depo{margin:4px 0 0;font-size:13px;line-height:1.35;font-weight:700;color:#1a9c56}'
    + '[data-theme=light] .yom-depo,.light .yom-depo{color:#12793f}';
  css += '.yom-fiyatsiz{font-weight:700;letter-spacing:.01em;opacity:.92;white-space:nowrap}'
    + '.yom-kapali{opacity:.4;pointer-events:none;cursor:not-allowed;filter:grayscale(1)}';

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
    bosta(upd);          // ilk ölçüm sayfa çizilirken yerleşimi zorlamasın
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

  // PHP sayfalarının başlığındaki sepet düğmesi: içindeki ürün sayısı.
  function sepetRozet(yeni) {
    var l = document.querySelectorAll('.yom-cart-top'), n = cartCount();
    for (var i = 0; i < l.length; i++) {
      var r = l[i].querySelector('i');
      if (r) { r.textContent = n > 99 ? '99+' : n; r.hidden = n < 1; }
      if (yeni) { l[i].classList.remove('yeni'); void l[i].offsetWidth; l[i].classList.add('yeni'); }
    }
  }

  // Sepet panelindeki "−" düğmesi 1 adette durur: ürün yalnızca çöp kutusuyla silinir.
  function eksiAdet(b) {
    var s = b.nextElementSibling;
    return s ? parseInt(s.textContent, 10) : 0;
  }
  function eksiAyar() {
    var l = document.querySelectorAll('button[aria-label$="\u2212"]');
    for (var i = 0; i < l.length; i++) {
      var son = eksiAdet(l[i]) === 1;
      l[i].style.opacity = son ? '.35' : '';
      l[i].style.cursor = son ? 'not-allowed' : '';
      if (son) l[i].setAttribute('aria-disabled', 'true'); else l[i].removeAttribute('aria-disabled');
    }
  }
  function sepetKur() {
    sepetRozet();
    window.addEventListener('yom-sepet', function () { sepetRozet(true); });
    window.addEventListener('storage', function () { sepetRozet(); });
    window.addEventListener('pageshow', function () { sepetRozet(); });
    // Yakalama aşaması: React'in kendi tıklama işleyicisinden önce çalışır.
    document.addEventListener('click', function (ev) {
      var b = ev.target.closest && ev.target.closest('button[aria-label$="\u2212"]');
      if (b && eksiAdet(b) === 1) { ev.preventDefault(); ev.stopImmediatePropagation(); }
      setTimeout(cartBtn, 60);
    }, true);
  }

  function cartBtn() {
    sepetRozet();
    eksiAyar();
    var a = document.getElementById('yom-cart');
    if (!a) {
      a = document.createElement('a');
      a.id = 'yom-cart';
      a.href = '/siparis/';
      document.body.appendChild(a);
    }
    var n = cartCount();
    a.innerHTML = '<span>' + t('cartBtn') + '</span><i>' + n + '</i>';
    // Sepet paneli açıkken yüzen düğme toplam tutarı örtüyordu: panelin içine,
    // WhatsApp düğmesinin hemen üstüne alınır.
    var kok = onShopPage ? null : cartRoot();
    a.style.display = (n > 0 && !onShopPage && !kok) ? 'inline-flex' : 'none';
    if (kok) depozitoPanel(kok);
    if (kok && !kok.querySelector('.yom-cart-ic')) {
      for (var i = 0; i < kok.children.length; i++) {
        if (!/^whatsapp ile sipariş|^order on whatsapp/i.test((kok.children[i].textContent || '').trim())) continue;
        var ic = document.createElement('a');
        ic.className = 'yom-cart-ic';
        ic.href = '/siparis/';
        ic.textContent = t('cartBtn');
        kok.insertBefore(ic, kok.children[i]);
        break;
      }
    }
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

  // Katalog tek kez iner: vitrin (React), arama ve SEO verisi index.html'de
  // tanımlı ortak isteği paylaşır.
  function katalog() {
    if (window.yomKatalog) return window.yomKatalog();
    return fetch('/api/products.php?ozet=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }

  // Ağır olmayan iş: tarayıcı boşta kalınca yapılır, dokunma ve kaydırma takılmaz.
  function bosta(f) {
    if (window.requestIdleCallback) requestIdleCallback(f, { timeout: 1500 });
    else setTimeout(f, 60);
  }

  // ---------- Ürün yapılandırılmış verisi (SEO / yapay zekâ) ----------
  // Katalog admin panelinden değiştiği için JSON-LD, API'den okunarak üretilir.
  function productSchema() {
    if (onShopPage || document.getElementById('yom-ld')) return;
    katalog()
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
  // ---------- Mağaza: hızlı arama ve filtreler ----------
  // Vitrin derlenmiş React olduğu için kartların kendisine dokunulmaz:
  // /api/products.php verisi kart görselinin adresiyle eşleştirilir,
  // eşleşmeyen kartlar gizlenir, sıralama CSS "order" ile yapılır.
  var araUrun = null;        // görsel adresi -> ürün
  var araMarka = [];         // açılır listedeki markalar
  var araDil = null;         // çubuğun yazıldığı dil
  var araDurum = { q: '', brand: '', sort: '', stock: false, kat: '', alt: '' };
  // Adresten gelen süzgeç: yol çizgisi /?kat=...&alt=...#store, marka logosu
  // /?marka=...#store
  var araYol = (function () {
    try {
      var u = new URLSearchParams(location.search);
      return { kat: (u.get('kat') || '').trim(), alt: (u.get('alt') || '').trim(), marka: (u.get('marka') || '').trim() };
    } catch (e) { return { kat: '', alt: '', marka: '' }; }
  })();
  araDurum.kat = araYol.kat;
  araDurum.alt = araYol.alt;
  araDurum.brand = araYol.marka;

  // Aynı marka katalogda farklı yazılmış olabilir (NIKEN / Niken, WD-40 / WD 40):
  // karşılaştırma harf büyüklüğüne, boşluğa ve çizgiye bakmadan yapılır.
  function markaKod(s) { return araNorm(s).replace(/[\s.\-_]+/g, ''); }
  function markaBul(ad) {
    var k = markaKod(ad);
    for (var i = 0; i < araMarka.length; i++) if (markaKod(araMarka[i]) === k) return araMarka[i];
    return '';
  }
  var araTumuSecildi = false;

  // Türkçe harfleri sadeleştirir: "akü" yazan da "aku" yazan da bulsun.
  function araNorm(s) {
    s = String(s == null ? '' : s);
    try { s = s.toLocaleLowerCase('tr'); } catch (e) { s = s.toLowerCase(); }
    return s.replace(/[çğıöşüâîû]/g, function (c) {
      return { 'ç': 'c', 'ğ': 'g', 'ı': 'i', 'ö': 'o', 'ş': 's', 'ü': 'u', 'â': 'a', 'î': 'i', 'û': 'u' }[c] || c;
    });
  }

  function araIzgara() {
    var sec = document.getElementById('store');
    if (!sec) return null;
    var gs = sec.querySelectorAll('div.grid');
    for (var i = 0; i < gs.length; i++) if (gs[i].querySelector('article')) return gs[i];
    return null;
  }

  // Izgaranın hemen üstündeki kategori düğmeleri satırı
  function araKategoriSatiri() {
    var g = araIzgara();
    var prev = g && g.previousElementSibling;
    return (prev && prev.querySelector && prev.querySelector('button')) ? prev : null;
  }

  // Ürün verisi bir kez alınır; anahtar, kart görselinin yolu.
  var araAd = null;        // normalize edilmiş ürün adı -> ürün

  var araBekleyen = null;  // istek sürerken gelenler sıraya girer, veri bir kez iner

  function araVeri(istek) {
    if (araUrun) { istek(); return; }
    if (araBekleyen) { araBekleyen.push(istek); return; }
    araBekleyen = [istek];
    function cb() {
      var l = araBekleyen || []; araBekleyen = null;
      l.forEach(function (f) { try { f(); } catch (e) {} });
    }
    katalog()
      .then(function (d) {
        var list = (d && d.products) || [], m = {}, mk = {}, ad = {};
        for (var i = 0; i < list.length; i++) {
          var p = list[i];
          // Aynı fotoğrafı paylaşan iki ürün olabilir (kopyalanan kayıtlar):
          // her yol için liste tutulur, kart adıyla ayrıştırılır.
          if (p && p.img) { (m[p.img] = m[p.img] || []).push(p); }
          // Fotoğrafı olmayan ürün de bulunabilsin diye ada göre ikinci bir
          // dizin: kart ile ürünü eşleştirmek yalnızca fotoğrafa bağlı kalmasın.
          if (p && p.name) {
            if (p.name.tr) ad[araNorm(p.name.tr.replace(/\s+/g, ' ').trim())] = p;
            if (p.name.en) ad[araNorm(p.name.en.replace(/\s+/g, ' ').trim())] = p;
          }
          if (p && p.brand) {
            var mkod = markaKod(p.brand);
            mk[mkod] = mk[mkod] || {};
            mk[mkod][p.brand] = (mk[mkod][p.brand] || 0) + 1;
          }
        }
        araUrun = m;
        araAd = ad;
        // Her marka listede bir kez, en çok kullanılan yazılışıyla görünür
        araMarka = Object.keys(mk).map(function (k) {
          return Object.keys(mk[k]).sort(function (a, b) { return mk[k][b] - mk[k][a]; })[0];
        }).sort(function (a, b) { return a.localeCompare(b, 'tr'); });
        if (araDurum.brand) araDurum.brand = markaBul(araDurum.brand);
        cb();
      })
      .catch(function () { araUrun = {}; araMarka = []; cb(); });
  }

  // Bir karta ait ürün kaydı: önce fotoğraf yolu, aynı yolda birden
  // fazla ürün varsa kartın adıyla (alt metni) ayrıştırılır.
  function araKartUrun(a) {
    if (!araUrun) return null;
    var img = a.querySelector('img');
    var src = img ? (img.getAttribute('src') || '') : '';
    var liste = src ? araUrun[src] : null;
    if (liste && liste.length) {
      if (liste.length === 1) return liste[0];
      var ad = araNorm(img.getAttribute('alt') || '');
      for (var i = 0; i < liste.length; i++) {
        var n = liste[i].name || {};
        if (araNorm(n.tr || '') === ad || araNorm(n.en || '') === ad) return liste[i];
      }
      return liste[0];
    }
    return araAdIle(a);
  }

  // Fotoğrafı olmayan ürünün kartı: üstündeki başlıktan bulunur.
  // Fotoğrafa bağlı eşleşme bu kartlarda çalışmıyordu; fiyatsız olsalar bile
  // "0 ₺" yazıp sepet düğmeleri açık kalıyordu.
  function araAdIle(a) {
    if (!araAd) return null;                       // veri henüz gelmedi
    if (a.__yomAdUrun) return a.__yomAdUrun;       // yalnızca bulunan sonuç saklanır
    // Kart başlığı <button> içinde duruyor: etiket listesine o da girer.
    var hepsi = a.querySelectorAll('h1,h2,h3,h4,p,span,div,a,button,strong,b');
    for (var i = 0; i < hepsi.length; i++) {
      var el = hepsi[i];
      if (el.children.length) continue;
      // Kart metninde satır sonu ve çift boşluk olabilir: ada çevirmeden önce
      // boşluklar tek boşluğa indirilir, yoksa API'deki adla eşleşmez.
      var k = araNorm((el.textContent || '').replace(/\s+/g, ' ').trim());
      if (k.length < 6) continue;
      if (araAd[k]) { a.__yomAdUrun = araAd[k]; return araAd[k]; }
    }
    return null;
  }

  // Kartta aranacak metin: ad, marka, kod, kategori, hacim — iki dilde de.
  function araMetin(a, p) {
    if (a.__yomHay && a.__yomHaySrc === (p ? p.id : '')) return a.__yomHay;
    var parts = [a.textContent || ''];
    var img = a.querySelector('img');
    if (img) parts.push(img.getAttribute('alt') || '');
    if (p) {
      parts.push(p.name && p.name.tr, p.name && p.name.en, p.brand, p.sku,
        p.cat && p.cat.tr, p.cat && p.cat.en, p.sub && p.sub.tr, p.sub && p.sub.en, p.size_raw);
      // Çeşit etiketi de aranabilir olmalı: ad ortaklaştığında (“Silecek
      // Süpürgesi”) ölçü yalnızca seçenekte kalır, müşteri “550” yazar.
      if (p.variant) parts.push(p.variant.tr, p.variant.en);
      // Grubu temsil eden kart, bütün seçeneklerinin etiketiyle de bulunur.
      if (p.variants) {
        for (var vi = 0; vi < p.variants.length; vi++) {
          var vl = p.variants[vi].label || {};
          parts.push(vl.tr, vl.en);
        }
      }
    }
    var hay = araNorm(parts.join(' '));
    a.__yomHay = hay;
    a.__yomHaySrc = p ? p.id : '';
    return hay;
  }

  // Ürünün kategori/alt kategori adı (tr veya en) aranan adla aynı mı?
  function araAyni(alan, ad) {
    if (!alan || !ad) return false;
    var n = araNorm(ad);
    return araNorm(alan.tr || '') === n || araNorm(alan.en || '') === n;
  }

  // Süzgeç etiketini sayfanın dilinde yazmak için ürün listesinden ad bulunur.
  function araEtiket(hangi, ad) {
    var d = lang() === 'en' ? 'en' : 'tr';
    for (var k in araUrun) {
      if (!Object.prototype.hasOwnProperty.call(araUrun, k)) continue;
      var grup = araUrun[k];
      for (var i = 0; i < grup.length; i++) {
        var alan = grup[i][hangi];
        if (araAyni(alan, ad)) return alan[d] || alan.tr || ad;
      }
    }
    return ad;
  }

  // --- Fiyatı girilmemiş ürünler ---
  // Fiyat girilmeden satış yapılmaz: kartta rakam yerine "Fiyat için arayın"
  // yazar ve sepet düğmesi kapanır. Ürün vitrinde kalır, aramadan bulunur.
  // Fiyat girildiği anda kart kendiliğinden normale döner.
  function fiyatsizMetin() {
    return lang() === 'en' ? 'Call for price' : 'Fiyat için arayın';
  }

  // Fiyatın tamamını tutan kutuyu bulur.
  // Vitrin fiyatı "<p>0 <span>₺</span></p>" diye yazıyor: yalnızca ₺ geçen
  // düğümü değiştirmek yetmez, baştaki 0 ekranda kalır. Bu yüzden ₺ düğümünün
  // üstüne çıkılır; üstteki kutuda rakam ve para biriminden başka bir şey
  // yoksa (ölçü, rozet değil) fiyatın tamamı odur.
  function fiyatKabi(a) {
    var isaretli = a.querySelector('[data-yom-fiyatsiz]');
    if (isaretli) return isaretli;                 // daha önce değiştirilmiş
    var hepsi = a.querySelectorAll('p,span,div,b,strong');
    for (var i = 0; i < hepsi.length; i++) {
      var el = hepsi[i];
      if (el.children.length) continue;
      if (!/[₺]|\bTL\b/.test(el.textContent || '')) continue;
      var ust = el.parentElement;
      if (ust && /^[\s\d.,₺]+(TL)?$/.test(ust.textContent || '')) return ust;
      return el;
    }
    return null;
  }

  function fiyatsizKart(a, p) {
    var fiyatsiz = !!(p && p.no_price);
    if (!fiyatsiz && !a.querySelector('[data-yom-fiyatsiz]')) return;   // dokunulacak bir şey yok
    var el = fiyatKabi(a);
    if (el) {
      if (fiyatsiz) {
        var yazi = fiyatsizMetin();
        if (el.textContent !== yazi) {
          // Özgün fiyat düğümde saklanır: fiyat girilirse geri yazılabilsin.
          if (!el.__yomEski) el.__yomEski = el.innerHTML;
          el.textContent = yazi;
        }
        el.setAttribute('data-yom-fiyatsiz', '1');
        el.classList.add('yom-fiyatsiz');
      } else {
        if (el.__yomEski) { el.innerHTML = el.__yomEski; el.__yomEski = null; }
        el.removeAttribute('data-yom-fiyatsiz');
        el.classList.remove('yom-fiyatsiz');
      }
    }
    // Sepet düğmesi: tıklanamaz yapılır, metni değişmez (React'in kendi metni).
    var dugmeler = a.querySelectorAll('button');
    for (var k = 0; k < dugmeler.length; k++) {
      if (fiyatsiz) dugmeler[k].classList.add('yom-kapali');
      else dugmeler[k].classList.remove('yom-kapali');
    }
  }

  // Akü kartı: büyük yazılan fiyat, eski akü verilince geçerli olan düşük fiyattır.
  // Altında, eski akü verilmezse ödenecek (depozitolu) tutar da yazar.
  function tl(n) { return n.toLocaleString('tr-TR', { maximumFractionDigits: 2 }); }
  function depozitoKart(a, p) {
    var d = p && !p.no_price ? +p.deposit || 0 : 0;
    var ucuz = a.querySelector('.yom-ucuz'), not = a.querySelector('.yom-depo');
    var asil = a.querySelector('p.font-display:not(.yom-ucuz)');
    if (!d || !asil) {
      if (ucuz) ucuz.parentNode.removeChild(ucuz);
      if (not) not.parentNode.removeChild(not);
      if (asil) asil.removeAttribute('data-yom-gizli');
      return;
    }
    if (!ucuz) {
      // React'in kendi fiyat satırı silinmez, gizlenir; yanına bizimki konur.
      ucuz = document.createElement('p');
      ucuz.className = asil.className + ' yom-ucuz';
      ucuz.innerHTML = '<b></b> <span class="text-base">₺</span>';
      asil.parentNode.insertBefore(ucuz, asil);
    }
    if (!asil.hasAttribute('data-yom-gizli')) asil.setAttribute('data-yom-gizli', '1');
    if (!not) {
      not = document.createElement('p');
      not.className = 'yom-depo';
      not.innerHTML = '<b></b><i></i>';
      asil.parentNode.parentNode.insertBefore(not, asil.parentNode.nextSibling);
    }
    var en = lang() === 'en';
    function yaz(el, m) { if (el.textContent !== m) el.textContent = m; }
    yaz(ucuz.firstChild, tl(p.price - d));
    yaz(not.firstChild, en ? 'With your old battery' : 'Eski akünüzü verirseniz');
    yaz(not.lastChild, en ? 'Without: +₺' + tl(d) + ' deposit (₺' + tl(p.price) + ')'
      : 'Vermezseniz: +₺' + tl(d) + ' depozito (₺' + tl(p.price) + ')');
  }

  // Menülerde (üst, mobil, alt) "Akü Bul" /aku/ sayfasını açar, hemen ardına "Silecek Bul" eklenir.
  function silecekMenu() {
    if (onShopPage) return;
    var l = document.querySelectorAll('nav a[href="#finder"], nav a[href="/aku/"]'), ad = t('slcMenu');
    for (var i = 0; i < l.length; i++) {
      // React menüyü devralmadan dokunulmaz (yoksa sayfayı baştan çizer)
      if (!Object.keys(l[i]).some(function (k) { return k.indexOf('__reactProps') === 0; })) continue;
      l[i].setAttribute('href', '/aku/');
      var a = l[i].nextElementSibling;
      if (!a || !a.classList.contains('yom-slc-m')) {
        a = document.createElement('a');
        a.href = '/silecek/';
        a.className = l[i].className + ' yom-slc-m';
        l[i].parentNode.insertBefore(a, l[i].nextSibling);
      }
      if (a.textContent !== ad) a.textContent = ad;
    }
  }

  // Sepet panelinde akü satırı: toplam neden kartta görünenden yüksek, açıklanır.
  function depozitoPanel(kok) {
    if (!araAd || !kok.parentElement) return;
    var l = kok.parentElement.querySelectorAll('li');
    for (var i = 0; i < l.length; i++) {
      var ad = l[i].querySelector('p');
      var p = ad ? araAd[araNorm((ad.textContent || '').replace(/\s+/g, ' ').trim())] : null;
      var d = p ? +p.deposit || 0 : 0, not = l[i].querySelector('.yom-depo');
      if (!d) { if (not) not.parentNode.removeChild(not); continue; }
      var m = lang() === 'en'
        ? 'Includes a ₺' + tl(d) + ' old battery deposit per item, refunded once we receive your old battery.'
        : 'Adet başına ₺' + tl(d) + ' eski akü depozitosu dâhildir; eski akünüz bize ulaşınca iade edilir.';
      if (!not) {
        not = document.createElement('p');
        not.className = 'yom-depo';
        ad.parentNode.appendChild(not);
      }
      if (not.textContent !== m) not.textContent = m;
    }
  }

  // React kartı yeniden çizdiğinde (fare kartın üstüne gelince de oluyor)
  // fiyat yazısı ve kapalı düğme geri gelir; bu yüzden ızgara sürekli izlenir.
  var fiyatMo = null;
  function fiyatsizIzle(g) {
    if (!window.MutationObserver || fiyatMo) return;
    fiyatMo = new MutationObserver(function () {
      if (fiyatMo.__calisiyor) return;             // kendi yazdığımız değişiklik
      fiyatMo.__calisiyor = true;
      try {
        for (var i = 0; i < g.children.length; i++) {
          var a = g.children[i];
          if (a.tagName !== 'ARTICLE' || a.style.display === 'none') continue;
          var u = araKartUrun(a);
          fiyatsizKart(a, u);
          depozitoKart(a, u);
        }
      } catch (e) {}
      fiyatMo.__calisiyor = false;
    });
    fiyatMo.observe(g, { childList: true, subtree: true, characterData: true });
  }

  // Kartta "3 seçenek" yazısı: sayfa İngilizceyse "3 options" olur.
  // Kartın ölçü satırının İngilizcesi: "1 Adet · 5 seçenek" -> "1 pcs · 5 options".
  // Bu satır vitrinin kendi çeviri dosyasında yok, ürünün "Hacim / ölçü"
  // alanından geliyor; o yüzden burada çevriliyor.
  function olcuCevir(t) {
    return String(t)
      .replace(/(\d+)\s*seçenek/g, '$1 options')
      .replace(/\bAdet\b/g, 'pcs')
      .replace(/\bSeti\b/g, 'set')
      .replace(/\bTakım\b/g, 'set');
  }

  // Türkçe özgün metin düğümde saklanır: dil geri çevrilince eski hâli yazılır.
  // (React kartı yeniden çizerse öznitelik de gider, metin zaten Türkçe doğar.)
  function cesitYazisi(a) {
    var hepsi = a.querySelectorAll('p,span,div');
    for (var i = 0; i < hepsi.length; i++) {
      var el = hepsi[i];
      if (el.children.length) continue;
      var ozgun = el.getAttribute('data-yom-tr');
      if (ozgun === null) {
        var tx = el.textContent || '';
        if (!/\d+\s*seçenek/.test(tx)) continue;
        ozgun = tx;
        el.setAttribute('data-yom-tr', ozgun);
      }
      var yeni = lang() === 'en' ? olcuCevir(ozgun) : ozgun;
      if (el.textContent !== yeni) el.textContent = yeni;
    }
  }

  function araFiyat(a, p) {
    if (p && typeof p.price === 'number') return p.price;
    var el = a.querySelector('.font-display');
    if (!el) return 0;
    var n = parseFloat(araNorm(el.textContent).replace(/[^0-9,.]/g, '').replace(/\./g, '').replace(',', '.'));
    return isNaN(n) ? 0 : n;
  }

  // Metin yazılınca kategori süzgeci "Tümü"ye alınır, yoksa arama
  // yalnızca seçili kategoride çalışır ve kullanıcı ürünü bulamaz.
  function araTumunuSec() {
    var row = araKategoriSatiri();
    var ilk = row && row.querySelector('button');
    if (!ilk || /bg-gold/.test(ilk.className)) return;
    ilk.click();
  }

  function araUygula() {
    var g = araIzgara();
    if (!g) return;
    var bar = document.getElementById('yom-ara');
    var kelime = araDurum.q ? araNorm(araDurum.q).split(/\s+/).filter(Boolean) : [];
    var gorunen = [], toplam = 0, gorulen = {}, marka = markaKod(araDurum.brand);
    if (window.yomHepsi && (kelime.length || marka || araDurum.sort || araDurum.stock || araDurum.kat || araDurum.alt)) window.yomHepsi();

    for (var i = 0; i < g.children.length; i++) {
      var a = g.children[i];
      if (a.tagName !== 'ARTICLE') continue;
      toplam++;
      var p = araKartUrun(a), ok = true;
      if (kelime.length) {
        var hay = araMetin(a, p);
        for (var k = 0; k < kelime.length; k++) if (hay.indexOf(kelime[k]) < 0) { ok = false; break; }
      }
      if (ok && marka && (!p || markaKod(p.brand) !== marka)) ok = false;
      if (ok && araDurum.stock && p && p.stock_state === 'out') ok = false;
      // Yol çizgisinden gelen kategori / alt kategori (iki dilde de eşleşir)
      if (ok && araDurum.kat) ok = !!p && araAyni(p.cat, araDurum.kat);
      if (ok && araDurum.alt) ok = !!p && araAyni(p.sub, araDurum.alt);
      // Çeşit: aynı grubun ikinci, üçüncü kaydı ızgarada görünmez.
      // Arama yazıldığında hepsi görünür, müşteri aradığı rengi bulsun.
      if (ok && !kelime.length && p && p.variant_of) ok = false;
      // Bir çeşit, kardeşiyle aynı fotoğrafı ve aynı adı taşıyorsa (kopyalanıp
      // fotoğrafı değiştirilmemiş kayıt) ızgarada ikisi birbirinin aynı görünür:
      // yalnızca ilki bırakılır.
      if (ok && p && (p.variants || p.variant_of)) {
        var img0 = a.querySelector('img');
        var imz = (img0 ? (img0.getAttribute('src') || '') + '|' + (img0.getAttribute('alt') || '') : '');
        if (imz) {
          if (gorulen[imz]) ok = false;
          else gorulen[imz] = 1;
        }
      }
      a.style.display = ok ? '' : 'none';
      if (ok) {
        if (p && p.variants) cesitYazisi(a);
        fiyatsizKart(a, p);
        depozitoKart(a, p);
        fiyatsizIzle(g);
        gorunen.push({ el: a, fiyat: araFiyat(a, p) - (p && !p.no_price ? +p.deposit || 0 : 0), ad: (a.querySelector('img') || {}).alt || '' });
      }
    }

    if (araDurum.sort) {
      gorunen.sort(function (x, y) {
        if (araDurum.sort === 'up') return x.fiyat - y.fiyat;
        if (araDurum.sort === 'down') return y.fiyat - x.fiyat;
        return String(x.ad).localeCompare(String(y.ad), 'tr');
      });
      for (var j = 0; j < gorunen.length; j++) gorunen[j].el.style.order = j + 1;
    } else {
      for (var j2 = 0; j2 < gorunen.length; j2++) gorunen[j2].el.style.order = '';
    }

    if (!bar) return;
    var suzgecVar = !!(araDurum.q || araDurum.brand || araDurum.sort || araDurum.stock || araDurum.kat || araDurum.alt);
    var sonuc = bar.querySelector('.ysonuc');
    var temiz = bar.querySelector('.ytemiz');
    var rozet = bar.querySelector('.ykat');
    if (rozet) {
      var ad = araDurum.alt ? araEtiket('sub', araDurum.alt) : (araDurum.kat ? araEtiket('cat', araDurum.kat) : '');
      if (ad) {
        rozet.querySelector('span').textContent = ad;
        rozet.className = 'ykat';
      } else {
        rozet.className = 'ykat yoff';
      }
    }
    if (temiz) temiz.className = suzgecVar ? 'ytemiz' : 'ytemiz yoff';
    if (sonuc) {
      if (!suzgecVar) { sonuc.textContent = ''; sonuc.className = 'ysonuc'; }
      else if (!gorunen.length) { sonuc.textContent = t('noResult'); sonuc.className = 'ysonuc bos'; }
      else { sonuc.textContent = gorunen.length + ' / ' + toplam + ' ' + t('foundOne'); sonuc.className = 'ysonuc'; }
    }
  }

  // Adres çubuğundaki süzgeçler de silinir: sayfa yenilense de geri gelmesin.
  // marka verilirse adrese o yazılır; ürün sayfasından geri dönen müşteri
  // aynı markayı görmeye devam eder.
  function yolYaz(marka) {
    try {
      var u = new URL(location.href);
      if (!marka && !/[?&](kat|alt|marka)=/.test(u.search)) return;
      ['kat', 'alt', 'marka'].forEach(function (k) { u.searchParams.delete(k); });
      if (marka) { u.searchParams.set('marka', marka); u.hash = 'store'; }
      // Vitrinin yönlendiricisi history.replaceState'i dinliyor ve sayfayı kendi
      // istediği yere kaydırıyor; ona haber vermeden yazılır.
      History.prototype.replaceState.call(history, history.state, '', u.pathname + u.search + u.hash);
    } catch (e) {}
  }
  function yolTemizle() { araDurum.kat = ''; araDurum.alt = ''; yolYaz(araDurum.brand && araYolMarka() ? araDurum.brand : ''); }
  function araYolMarka() { return /[?&]marka=/.test(location.search); }

  // Şeritteki logoya basılınca mağazada yalnızca o markanın ürünleri kalır.
  function markaGoster(marka) {
    araDurum = { q: '', brand: marka, sort: '', stock: false, kat: '', alt: '' };
    araTumuSecildi = false;
    yolYaz(marka);
    araTumunuSec();                      // başka kategori açıksa hepsine dön
    var bar = document.getElementById('yom-ara');
    if (bar) {
      bar.querySelector('input[type=search]').value = '';
      bar.querySelector('.ymarka').value = marka;
      bar.querySelector('.ysira').value = '';
      bar.querySelector('.ystok input').checked = false;
    }
    araUygula();
    var hedef = bar || document.getElementById('store');
    if (!hedef) return;
    var bas = document.querySelector('header'), pay = (bas ? bas.offsetHeight : 72) + 20;
    var az = window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches;
    window.scrollTo({ top: hedef.getBoundingClientRect().top + window.pageYOffset - pay, behavior: az ? 'auto' : 'smooth' });
  }

  function araCubugu() {
    if (onShopPage) return;
    var row = araKategoriSatiri();
    if (!row) return;
    var eski = document.getElementById('yom-ara');
    // Dil değiştiyse çubuk yeniden yazılır, seçimler korunur.
    if (eski && araDil !== lang()) { eski.parentNode.removeChild(eski); eski = null; }
    if (eski) {
      if (eski.nextElementSibling !== row) {
        row.parentNode.insertBefore(eski, row);
        var sb = document.getElementById('yom-slc');
        if (sb) eski.parentNode.insertBefore(sb, eski);
      }
      return;
    }
    araDil = lang();

    var bar = document.createElement('div');
    bar.id = 'yom-ara';
    bar.innerHTML =
      '<div class="yf"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
      + 'stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>'
      + '<input type="search" autocomplete="off" enterkeyhint="search"></div>'
      + '<select class="ymarka"></select>'
      + '<select class="ysira"></select>'
      + '<label class="ystok"><input type="checkbox"><span></span></label>'
      + '<button type="button" class="ykat yoff"><span></span><i>&times;</i></button>'
      + '<button type="button" class="ytemiz yoff"></button>'
      + '<span class="ysonuc"></span>';

    var inp = bar.querySelector('input[type=search]');
    var mk = bar.querySelector('.ymarka');
    var sr = bar.querySelector('.ysira');
    var st = bar.querySelector('.ystok');
    var tz = bar.querySelector('.ytemiz');

    inp.placeholder = t('searchPh');
    inp.setAttribute('aria-label', t('searchPh'));
    st.querySelector('span').textContent = t('inStock');
    tz.textContent = t('clearF');

    function opt(sel, val, label, secili) {
      var o = document.createElement('option');
      o.value = val; o.textContent = label; if (secili) o.selected = true;
      sel.appendChild(o);
    }
    opt(mk, '', t('allBrands'), !araDurum.brand);
    for (var i = 0; i < araMarka.length; i++) opt(mk, araMarka[i], araMarka[i], araDurum.brand === araMarka[i]);
    if (!araMarka.length) mk.style.display = 'none';
    mk.setAttribute('aria-label', t('allBrands'));

    opt(sr, '', t('sortDef'), !araDurum.sort);
    opt(sr, 'up', t('sortUp'), araDurum.sort === 'up');
    opt(sr, 'down', t('sortDown'), araDurum.sort === 'down');
    opt(sr, 'name', t('sortName'), araDurum.sort === 'name');
    sr.setAttribute('aria-label', t('sortDef'));

    inp.value = araDurum.q;
    st.querySelector('input').checked = araDurum.stock;

    inp.addEventListener('input', function () {
      araDurum.q = inp.value;
      if (araDurum.q) { if (!araTumuSecildi) { araTumuSecildi = true; araTumunuSec(); } }
      else araTumuSecildi = false;
      araUygula();
    });
    inp.addEventListener('search', function () { araDurum.q = inp.value; araUygula(); });
    mk.addEventListener('change', function () { araDurum.brand = mk.value; if (araYolMarka()) yolYaz(mk.value); araUygula(); });
    sr.addEventListener('change', function () { araDurum.sort = sr.value; araUygula(); });
    st.querySelector('input').addEventListener('change', function () {
      araDurum.stock = st.querySelector('input').checked; araUygula();
    });
    bar.querySelector('.ykat').addEventListener('click', function () { yolTemizle(); araUygula(); });
    tz.addEventListener('click', function () {
      araDurum = { q: '', brand: '', sort: '', stock: false, kat: '', alt: '' };
      yolTemizle();
      araTumuSecildi = false;
      inp.value = ''; mk.value = ''; sr.value = ''; st.querySelector('input').checked = false;
      araUygula();
      inp.focus();
    });
    // Vitrinin kendi kategori düğmelerine basılırsa yol süzgeci kalkar.
    if (row && !row.__yomKat) {
      row.__yomKat = true;
      row.addEventListener('click', function (e) {
        if (!e.target.closest || !e.target.closest('button')) return;
        if (!araDurum.kat && !araDurum.alt) return;
        yolTemizle();
        setTimeout(araUygula, 0);
      });
    }

    row.parentNode.insertBefore(bar, row);
    // Akü ve silecek bulucu bağlantıları, arama çubuğunun hemen üstünde yan yana durur.
    var slc = document.getElementById('yom-slc');
    if (!slc) { slc = document.createElement('div'); slc.id = 'yom-slc'; }
    var ciz = function (adres, bas, alt, yol) {
      return '<a href="' + adres + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        + 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + yol + '</svg>'
        + '<span><b>' + t(bas) + '</b>' + t(alt) + '</span><i aria-hidden="true">&rsaquo;</i></a>';
    };
    slc.innerHTML = ciz('/aku/', 'akuBas', 'akuAlt', '<rect x="2.5" y="7.5" width="19" height="12" rx="1.6"></rect>'
        + '<path d="M6 7.5V5h3v2.5M15 7.5V5h3v2.5M6 13h3.4M14.6 13H18M16.3 11.3v3.4"></path>')
      + ciz('/silecek/', 'slcBas', 'slcAlt', '<path d="M2 16a14 14 0 0 1 20 0"></path><path d="M12 19 7 8"></path>'
        + '<path d="M4.5 10.5 9.5 5.5"></path><circle cx="12" cy="19" r="1.6"></circle>');
    bar.parentNode.insertBefore(slc, bar);
    araUygula();

    // React kartları yeniden çizdiğinde (kategori, dil, sepet) süzgeç tekrar uygulanır.
    if (window.MutationObserver && !bar.__yomMo) {
      var g = araIzgara();
      if (g) {
        var mo = new MutationObserver(function () { araUygula(); });
        mo.observe(g, { childList: true });
        bar.__yomMo = mo;
      }
    }
  }

  // ---------- Ürün kartından ürün sayfasına ----------
  // Vitrin, karta tıklayınca küçük bir pencere açıyor. Müşteri ürünün
  // kendi sayfasını görsün diye (fotoğraf galerisi, adet, sekmeler)
  // tıklamayı yakalayıp /urun/<id> adresine gönderiyoruz. Ürün verisi
  // henüz yüklenmediyse hiçbir şey yapmayız; vitrinin penceresi açılır.
  function urunSayfasi() {
    if (onShopPage || urunSayfasi.kurulu) return;
    urunSayfasi.kurulu = true;
    document.addEventListener('click', function (ev) {
      var sec = document.getElementById('store');
      if (!sec || !araUrun) return;
      var hedef = ev.target;
      if (!hedef || !hedef.closest) return;
      var btn = hedef.closest('button');
      if (!btn || !sec.contains(btn)) return;
      var sepetDugmesi = /sepete ekle|add to cart/i.test(btn.textContent || '');
      var art = btn.closest('article');
      if (!art) return;
      var p = araKartUrun(art);
      if (!p || !p.id) return;
      // Çeşitli üründe "Sepete ekle" doğrudan eklemez: müşteri önce
      // rengini/amperini seçsin diye ürün sayfasına götürür.
      if (sepetDugmesi && !(p.variants && p.variants.length > 1)) return;
      ev.preventDefault();
      ev.stopPropagation();
      location.href = '/urun/?id=' + encodeURIComponent(p.id) + (lang() === 'en' ? '&lang=en' : '');
    }, true);
  }

  // Renkli bir bloğun içindeki beyaz yazıyı bulur (CARUB gibi): o beyaz logonun
  // parçasıdır, silinmez. "o", "a" gibi harflerin içindeki boşluk ise zemindir.
  // Ayrım: tek bir şeklin içinde 4 ya da daha çok kapalı beyaz alan varsa yazıdır.
  function markaBeyazYazi(d, w, h) {
    var N = w * h, dolu = new Uint8Array(N), et = new Int32Array(N).fill(-1);
    var koru = new Uint8Array(N), parca = [], n, k;
    for (n = 0; n < N; n++) dolu[n] = Math.min(d[n * 4], d[n * 4 + 1], d[n * 4 + 2]) <= 200 ? 1 : 0;
    for (var s = 0; s < N; s++) {
      if (et[s] >= 0) continue;
      var no = parca.length, yig = [s], ic = [], kenarda = false;
      et[s] = no;
      while (yig.length) {
        n = yig.pop(); ic.push(n);
        var x = n % w, y = (n - x) / w;
        if (!x || !y || x === w - 1 || y === h - 1) kenarda = true;
        var kom = [x ? n - 1 : -1, x < w - 1 ? n + 1 : -1, y ? n - w : -1, y < h - 1 ? n + w : -1];
        for (k = 0; k < 4; k++) {
          if (kom[k] >= 0 && et[kom[k]] < 0 && dolu[kom[k]] === dolu[s]) { et[kom[k]] = no; yig.push(kom[k]); }
        }
      }
      parca.push({ ic: ic, dolu: dolu[s], kenarda: kenarda, ilk: s });
    }
    var delik = {};
    parca.forEach(function (p) {
      // p.ilk alanın en üst pikselidir; hemen üstündeki piksel onu saran şekildir
      // (küçük alt yazıların harf içleri sayılmaz)
      if (p.dolu || p.kenarda || p.ic.length < N * 0.004) return;
      var saran = et[p.ilk - w];
      (delik[saran] = delik[saran] || []).push(p);
    });
    Object.keys(delik).forEach(function (a) {
      if (delik[a].length < 4) return;
      delik[a].forEach(function (p) {
        p.ic.forEach(function (n) {
          for (var dy = -2; dy <= 2; dy++) for (var dx = -2; dx <= 2; dx++) {
            var m = n + dy * w + dx;
            if (m >= 0 && m < N) koru[m] = 1;
          }
        });
      });
    });
    return koru;
  }

  // Bir logoyu şeride hazırlar ve iki resim verir: koyu tema, açık tema.
  //  1) Zemini beyaz (opak) dosyada beyaz saydama çevrilir; saydam PNG'ye dokunulmaz.
  //  2) Çevredeki boşluk kırpılır ki bütün logolar aynı büyüklükte görünsün.
  //  3) Koyu temada siyah/lacivert yazılar açılır (MONERO gibi). Dolu kutu
  //     biçimindeki logolar (NIKEN gibi) olduğu gibi bırakılır.
  /** Algılanan parlaklık (0-1); zeminle karşıtlığı bununla ölçeriz. */
  function parlaklik(d, i) {
    var f = function (c) { c /= 255; return c <= 0.04 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); };
    return 0.2126 * f(d[i]) + 0.7152 * f(d[i + 1]) + 0.0722 * f(d[i + 2]);
  }
  /** Koyu rengi, tonunu bozmadan koyu zeminde okunacak parlaklığa çıkarır. */
  function aydinlat(d, i) {
    var en = Math.max(d[i], d[i + 1], d[i + 2]), j, n;
    if (!en || parlaklik(d, i) >= 0.17) return;
    var k = 255 / en;                                      // önce rengi en canlı hâline getir
    var r = [d[i] * k, d[i + 1] * k, d[i + 2] * k], once = [d[i], d[i + 1], d[i + 2]];
    for (n = 1; n <= 20 && parlaklik(d, i) < 0.17; n++) for (j = 0; j < 3; j++) d[i + j] = once[j] + (r[j] - once[j]) * n / 20;
    for (n = 1; n <= 20 && parlaklik(d, i) < 0.17; n++) for (j = 0; j < 3; j++) d[i + j] = r[j] + (255 - r[j]) * n / 20;
  }

  /** Çevresi (neredeyse) tümüyle saydam olan beyaz parçaları işaretler: zemine yazılmış harfler. */
  function markaSerbestBeyaz(d, w, h) {
    var son = new Uint8Array(w * h), gor = new Uint8Array(w * h), n, m, k, i, x, y;
    var beyaz = function (n) {
      i = n * 4;
      var en = Math.max(d[i], d[i + 1], d[i + 2]), az = Math.min(d[i], d[i + 1], d[i + 2]);
      return d[i + 3] >= 40 && az > 175 && en - az < 40;
    };
    for (n = 0; n < w * h; n++) {
      if (gor[n] || !beyaz(n)) continue;
      var parca = [n], bos = 0, dolu = 0; gor[n] = 1;
      for (k = 0; k < parca.length; k++) {
        m = parca[k]; x = m % w; y = (m - x) / w;
        [x ? m - 1 : -1, x < w - 1 ? m + 1 : -1, y ? m - w : -1, y < h - 1 ? m + w : -1].forEach(function (q) {
          if (q < 0 || d[q * 4 + 3] < 40) { bos++; return; }
          if (!beyaz(q)) { dolu++; return; }
          if (!gor[q]) { gor[q] = 1; parca.push(q); }
        });
      }
      if (parca.length >= 12 && bos > (bos + dolu) * 0.9) for (k = 0; k < parca.length; k++) son[parca[k]] = 1;
    }
    return son;
  }

  // Yalnızca verilen resim ve tuval üreticisiyle çalışır (document yok): aynı kod
  // hem arka plan işçisinde hem de eski tarayıcıda sayfanın içinde çalışır.
  function markaIsle(im, enI, boyI, tuval) {
        var k = Math.min(1, 420 / enI, 260 / boyI);
        var w = Math.max(1, Math.round(enI * k)), h = Math.max(1, Math.round(boyI * k));
        var c = tuval(w, h);
        var x = c.getContext('2d', { willReadFrequently: true });
        x.imageSmoothingQuality = 'high';
        x.drawImage(im, 0, 0, w, h);
        var v = x.getImageData(0, 0, w, h), d = v.data, i, a, px, py;

        // Zemin beyaz mı: dört kenardaki piksellere bakılır
        var beyaz = 0, kenar = 0, saydam = 0;
        for (py = 0; py < h; py++) for (px = 0; px < w; px++) {
          if (px && py && px < w - 1 && py < h - 1) continue;
          i = (py * w + px) * 4; kenar++;
          if (d[i + 3] < 200) saydam++;
          else if (Math.min(d[i], d[i + 1], d[i + 2]) > 238) beyaz++;
        }
        if (saydam < kenar * 0.1 && beyaz > kenar * 0.6) {
          // Saydamlık komşulara göre ölçülür: logonun içi tam opak kalır (sarı
          // sarı kalır), yalnızca beyaza değen kenar pikselleri yumuşar.
          var fark = new Float32Array(w * h), n, qx, qy, enb, j;
          for (n = 0; n < fark.length; n++) {
            a = 1 - Math.min(d[n * 4], d[n * 4 + 1], d[n * 4 + 2]) / 255;
            fark[n] = a < 0.06 ? 0 : a;                    // sıkıştırma kiri
          }
          var koru = markaBeyazYazi(d, w, h);
          for (py = 0; py < h; py++) for (px = 0; px < w; px++) {
            n = py * w + px; i = n * 4;
            if (koru[n]) continue;                         // renkli blok içindeki beyaz yazı
            if (!fark[n]) { d[i + 3] = 0; continue; }
            enb = fark[n];
            for (qy = Math.max(0, py - 2); qy <= Math.min(h - 1, py + 2); qy++)
              for (qx = Math.max(0, px - 2); qx <= Math.min(w - 1, px + 2); qx++)
                if (fark[qy * w + qx] > enb) enb = fark[qy * w + qx];
            a = fark[n] / enb;
            for (j = 0; j < 3; j++) d[i + j] = Math.max(0, Math.round((d[i + j] - 255 * (1 - a)) / a));
            d[i + 3] = Math.round(a * 255);
          }
        }

        // Dolu alanın sınırı
        var x0 = w, y0 = h, x1 = -1, y1 = -1, dolu = 0;
        for (py = 0; py < h; py++) for (px = 0; px < w; px++) {
          if (d[(py * w + px) * 4 + 3] < 40) continue;
          dolu++;
          if (px < x0) x0 = px; if (px > x1) x1 = px;
          if (py < y0) y0 = py; if (py > y1) y1 = py;
        }
        if (x1 < 0) return null;
        var bw = x1 - x0 + 1, bh = y1 - y0 + 1, kutu = dolu / (bw * bh) > 0.85;

        var kes = function () {
          var t = tuval(bw, bh);
          t.getContext('2d').putImageData(v, -x0, -y0);
          return t;
        };
        var acik = kes(), koyu = acik;
        if (!kutu) {
          var oz = new Uint8ClampedArray(d), beyazPay = 0, koyuPay = 0;
          var isikTon = function (i) {
            var en = Math.max(d[i], d[i + 1], d[i + 2]);
            return [(0.2126 * d[i] + 0.7152 * d[i + 1] + 0.0722 * d[i + 2]) / 255, en - Math.min(d[i], d[i + 1], d[i + 2])];
          };
          var it, t;
          for (i = 0; i < d.length; i += 4) {
            if (d[i + 3] < 128) continue;
            it = isikTon(i);
            if (it[0] > 0.7 && it[1] < 40) beyazPay++;
            if (it[1] > 110 && parlaklik(d, i) < 0.09) koyuPay++;
          }
          // Açık tema: çoğu beyaz ya da açık gri olan logo ile doğrudan zemine
          // yazılmış beyaz harfler koyulaşır; renkli blok içindeki beyaza dokunulmaz.
          var hepsi = beyazPay > dolu * 0.45, serbest = hepsi ? null : markaSerbestBeyaz(d, w, h), degisti = false;
          for (i = 0; i < d.length; i += 4) {
            it = isikTon(i);
            if (hepsi ? !(it[0] > 0.45 && it[1] < 40) : !serbest[i / 4]) continue;
            for (t = 0; t < 3; t++) d[i + t] = 40;
            degisti = true;
          }
          if (degisti) {
            acik = kes();
            d.set(oz);
          }
          // Koyu tema: siyah, koyu gri ve lacivert yazı beyaza döner; çoğu koyu
          // renk olan logo (koyu mavi, bordo) kendi renginde aydınlatılır.
          var renkli = koyuPay > dolu * 0.45;
          for (i = 0; i < d.length; i += 4) {
            it = isikTon(i);
            if (renkli && it[1] > 40) { aydinlat(d, i); continue; }
            if (!(it[0] <= 0.2 && it[1] <= 110) && !(it[0] <= 0.34 && it[1] <= 60)) continue;
            for (t = 0; t < 3; t++) d[i + t] = Math.round(d[i + t] + (238 - d[i + t]) * 0.95);
          }
          koyu = kes();
        }

        // Eşit yükseklik yerine eşit alan: uzun ve kare logolar dengeli durur
        var oran = bw / bh, gen = Math.min(170, Math.sqrt(5200 * oran)), yuk = gen / oran;
        if (yuk > 54) { yuk = 54; gen = yuk * oran; }
        return { koyu: koyu, acik: acik, g: Math.round(gen), y: Math.round(yuk) };
  }

  // Arka plan işçisi: 40 logonun işlenmesi telefonda 3 saniye sürüyor ve sayfa
  // o sırada dokunmaya yanıt vermiyordu. İşçi ayrı çekirdekte çalışır.
  var markaIsci = null, markaSira = {}, markaNo = 0;
  function markaIsciKur() {
    if (markaIsci !== null) return markaIsci;
    markaIsci = false;
    try {
      if (!window.Worker || !window.OffscreenCanvas || !window.createImageBitmap) return false;
      new OffscreenCanvas(1, 1).getContext('2d');
      var kod = [markaBeyazYazi, parlaklik, aydinlat, markaSerbestBeyaz, markaIsle].map(String).join('\n')
        + '\nonmessage=async function(e){var n=e.data.n,r=null;try{'
        + 'var b=await createImageBitmap(await(await fetch(e.data.adres)).blob());'
        + 'r=markaIsle(b,b.width,b.height,function(w,h){return new OffscreenCanvas(w,h)});'
        + 'if(r){var ayni=r.koyu===r.acik;r.acik=await r.acik.convertToBlob();r.koyu=ayni?r.acik:await r.koyu.convertToBlob();}'
        + '}catch(x){r=0}postMessage({n:n,r:r})}';
      var ad = URL.createObjectURL(new Blob([kod], { type: 'text/javascript' }));
      markaIsci = new Worker(ad);
      markaIsci.onmessage = function (e) {
        var i = markaSira[e.data.n], r = e.data.r;
        delete markaSira[e.data.n];
        if (!i) return;
        if (r === 0) return markaSayfada(i.adres, i.bitti);          // işçi yapamadı
        if (r) {
          var ayni = r.koyu === r.acik, a = URL.createObjectURL(r.acik);
          r = { acik: a, koyu: ayni ? a : URL.createObjectURL(r.koyu), g: r.g, y: r.y };
        }
        i.bitti(r);
      };
      markaIsci.onerror = function () {
        var kalan = markaSira;
        markaIsci = false; markaSira = {};
        Object.keys(kalan).forEach(function (n) { markaSayfada(kalan[n].adres, kalan[n].bitti); });
      };
    } catch (e) { markaIsci = false; }
    return markaIsci;
  }

  // İşçi olmayan tarayıcı: aynı iş sayfanın içinde yapılır.
  function markaSayfada(adres, bitti) {
    var im = new Image();
    im.onerror = function () { bitti(null); };
    im.onload = function () {
      var r = null;
      try {
        r = markaIsle(im, im.naturalWidth, im.naturalHeight, function (w, h) {
          var c = document.createElement('canvas');
          c.width = w; c.height = h;
          return c;
        });
        if (r) { r.acik = r.acik.toDataURL('image/png'); r.koyu = r.koyu.toDataURL('image/png'); }
      } catch (e) { r = null; }
      bitti(r);
    };
    im.src = adres;
  }

  function markaLogo(adres, bitti) {
    var i = markaIsciKur();
    if (!i) return markaSayfada(adres, bitti);
    markaSira[++markaNo] = { adres: adres, bitti: bitti };
    i.postMessage({ n: markaNo, adres: new URL(adres, location.href).href });
  }

  // Şeridi yürütür. Kendi kendine kayar, fare üstündeyken durur; fareyle ya da
  // parmakla çekilebilir, hızla bırakılınca savrulup yavaşlar. Yatay tekerlek
  // (dokunmatik yüzey ya da Shift + tekerlek) de şeridi kaydırır.
  function markaKaydir(pist, yol) {
    if (window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches) return;
    var OTO = -48;                       // kendi hızı, px/sn (eksi: sola)
    var yer = 0, hiz = OTO, yari = 0, ustunde = false, basili = null, cekildi = false;
    var gorunur = true, son = 0, kare = 0;

    function olc() { yari = yol.offsetWidth / 2; }
    function yaz() {
      if (yari > 0) yer = ((yer % yari) - yari) % yari;   // hep (-yari, 0] arasında
      yol.style.transform = 'translate3d(' + yer.toFixed(2) + 'px,0,0)';
    }
    function adim(an) {
      kare = 0;
      if (!gorunur) { son = 0; return; }
      var dt = son ? Math.min(0.05, (an - son) / 1000) : 0;
      son = an;
      if (!(basili && cekildi)) {
        var hedef = ustunde || basili ? 0 : OTO;
        hiz = hedef + (hiz - hedef) * Math.exp(-dt * 2.4);
        yer += hiz * dt;
        yaz();
      }
      kare = requestAnimationFrame(adim);
    }
    function baslat() { if (!kare && gorunur) kare = requestAnimationFrame(adim); }

    olc();
    if (window.ResizeObserver) new ResizeObserver(olc).observe(yol);
    else setInterval(olc, 2000);
    if (window.IntersectionObserver) {
      new IntersectionObserver(function (l) { gorunur = l[l.length - 1].isIntersecting; baslat(); }).observe(pist);
    }

    pist.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') ustunde = true; });
    pist.addEventListener('pointerleave', function () { ustunde = false; });
    pist.addEventListener('dragstart', function (e) { e.preventDefault(); });
    pist.addEventListener('pointerdown', function (e) {
      if (e.button || basili) return;
      basili = { no: e.pointerId, x0: e.clientX, x: e.clientX, an: e.timeStamp };
      cekildi = false;
      hiz = 0;
    });
    pist.addEventListener('pointermove', function (e) {
      if (!basili || e.pointerId !== basili.no) return;
      if (!cekildi) {
        if (Math.abs(e.clientX - basili.x0) < 6) return;  // küçük oynama tıklamadır
        cekildi = true;
        pist.classList.add('yom-tut');
        try { pist.setPointerCapture(e.pointerId); } catch (err) {}
      }
      var dx = e.clientX - basili.x, dt = Math.max(1, e.timeStamp - basili.an) / 1000;
      yer += dx;
      hiz = hiz * 0.6 + (dx / dt) * 0.4;
      basili.x = e.clientX; basili.an = e.timeStamp;
      yaz();
    });
    function birak(e) {
      if (!basili || e.pointerId !== basili.no) return;
      // Durdurup bekledikten sonra bırakılırsa savrulmaz
      if (cekildi && e.timeStamp - basili.an > 90) hiz = 0;
      hiz = Math.max(-4000, Math.min(4000, hiz));
      basili = null;
      pist.classList.remove('yom-tut');
      if (cekildi) setTimeout(function () { cekildi = false; }, 60);
    }
    // Şeridin dışında bırakılsa da yakalansın
    window.addEventListener('pointerup', birak);
    window.addEventListener('pointercancel', birak);
    // Çekme bitince gelen tıklama markayı açmasın
    pist.addEventListener('click', function (e) {
      if (cekildi) { cekildi = false; e.preventDefault(); e.stopPropagation(); }
    }, true);
    pist.addEventListener('wheel', function (e) {
      var dx = e.deltaX || (e.shiftKey ? e.deltaY : 0);
      if (!dx || Math.abs(e.deltaY) > Math.abs(dx)) return;   // dikey: sayfa kayar
      e.preventDefault();
      yer -= e.deltaMode === 1 ? dx * 32 : dx;
      hiz = 0;
      yaz();
    }, { passive: false });
    // Klavyeyle gezerken odaktaki logo görünür alana gelsin
    pist.addEventListener('focusin', function (e) {
      var a = e.target.closest('.yom-mrk-l');
      if (!a || basili || !a.matches(':focus-visible')) return;
      pist.scrollLeft = 0;
      yer = pist.clientWidth / 2 - a.offsetLeft - a.offsetWidth / 2;
      hiz = 0;
      yaz();
      requestAnimationFrame(function () { pist.scrollLeft = 0; });
    });
    baslat();
  }

  // Şeridi kurar. Logosu olan marka yoksa hiçbir şey eklenmez.
  var markaKuruldu = false;
  function markaSeridi() {
    if (markaKuruldu || onShopPage) return;
    var store = document.getElementById('store');
    if (!store || !store.parentElement) return;          // vitrin henüz çizilmedi
    markaKuruldu = true;                                  // bir kez denenir
    fetch('/api/brands.php?gomulu=1', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) { return new Promise(function (ok) { araVeri(function () { ok(d); }); }); })
      .then(function (d) {
        var m = (d && d.brands) || [];
        if (!m.length) return;
        // Panelde özel bağlantı verilmediyse logo, markanın ürünlerini açar.
        // Satışta ürünü olmayan marka tıklanamaz: boş liste göstermeyelim.
        m.forEach(function (x) { x.marka = x.url ? '' : markaBul(x.name); });
        var bolum = document.createElement('section');
        bolum.className = 'yom-mrk';
        bolum.setAttribute('aria-label', lang() === 'en' ? 'Brands we carry' : 'Çalıştığımız markalar');
        var b = document.createElement('p');
        b.className = 'yom-mrk-b';
        b.textContent = lang() === 'en' ? 'Brands we carry' : 'Çalıştığımız markalar';
        var pist = document.createElement('div');
        pist.className = 'yom-mrk-p';
        var yol = document.createElement('div');
        yol.className = 'yom-mrk-y';

        // Kesintisiz kayma için liste iki eş yarıdan oluşur; kopyalar ekran
        // okuyucudan gizlenir. Bir yarı geniş ekranı doldurmalı (en az 16 logo).
        var yari = Math.max(1, Math.ceil(16 / m.length)), kopya = yari * 2;
        var kaplar = m.map(function () { return []; });
        for (var k = 0; k < kopya; k++) {
          for (var i = 0; i < m.length; i++) {
            var kap = document.createElement(m[i].url || m[i].marka ? 'a' : 'div');
            kap.className = 'yom-mrk-l';
            if (m[i].url) { kap.href = m[i].url; kap.target = '_blank'; kap.rel = 'noopener nofollow'; }
            else if (m[i].marka) {
              kap.href = '/?marka=' + encodeURIComponent(m[i].marka) + '#store';
              kap.title = m[i].marka + (lang() === 'en' ? ' products' : ' ürünleri');
              kap.setAttribute('data-marka', m[i].marka);
            }
            if (k > 0) {
              kap.setAttribute('aria-hidden', 'true');
              kap.classList.add('yom-mrk-k');
              kap.tabIndex = -1;
            }
            kaplar[i].push(kap);
            yol.appendChild(kap);
          }
        }
        // Logolar tek tek, tarayıcı boştayken işlenir: hepsi birden işlenince
        // telefonda sayfa saniyelerce donuyordu.
        var sirada = 0;
        function siradaki() {
          if (sirada >= m.length) return;
          var n = sirada++, marka = m[n];
          markaLogo(marka.veri || marka.logo, function (r) {
            bosta(siradaki);
            kaplar[n].forEach(function (kap, sira) {
              // İşlenemeyen logo olduğu gibi gösterilir
              var resim = r ? [['yom-mrk-d', r.koyu], ['yom-mrk-a', r.acik]] : [['', marka.logo]];
              resim.forEach(function (q) {
                var im = document.createElement('img');
                im.className = q[0];
                im.alt = sira === 0 ? marka.name : '';
                if (r) { im.width = r.g; im.height = r.y; im.style.cssText = 'width:' + r.g + 'px;height:' + r.y + 'px'; }
                else im.style.cssText = 'height:40px;width:auto;max-width:170px;object-fit:contain';
                im.src = q[1];
                kap.appendChild(im);
              });
            });
          });
        }
        yol.addEventListener('click', function (ev) {
          var a = ev.target.closest('[data-marka]');
          // Yeni sekmede açma (Ctrl / orta tuş) tarayıcıya bırakılır
          if (!a || ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button) return;
          ev.preventDefault();
          markaGoster(a.getAttribute('data-marka'));
        });
        pist.appendChild(yol);
        bolum.appendChild(b);
        bolum.appendChild(pist);
        store.parentElement.insertBefore(bolum, store);
        markaKaydir(pist, yol);
        siradaki();
      })
      .catch(function () { markaKuruldu = false; });
  }

  function aramaKur() {
    if (onShopPage || !document.getElementById('store')) return;
    araVeri(function () { araCubugu(); urunSayfasi(); });
  }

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
    silecekMenu();
    cartBtn();
    userBtn();
    themeBtn();
    topBtn();
    productSchema();
    aramaKur();
  }

  // Sayfa içi bağlantı (#services, #contact…): mağazanın altındaki bir bölüme
  // gidilirken önce bütün kartlar çizilir, yoksa sonradan eklenen kartlar
  // hedefi aşağı iter. Vardıktan sonra yer bir kez daha denetlenir.
  function bolumeGit(hedef) {
    var yumusak = !(window.matchMedia && matchMedia('(prefers-reduced-motion:reduce)').matches);
    var bas = Date.now(), ustu = parseFloat(getComputedStyle(hedef).scrollMarginTop) || 0;
    var pay = ustu || (parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop) || 0);
    var dur = false;
    ['wheel', 'touchstart', 'keydown'].forEach(function (o) {
      window.addEventListener(o, function () { dur = true; }, { passive: true, once: true });
    });
    if (window.yomHepsi) window.yomHepsi();
    (function bekle() {
      var g = araIzgara(), n = g ? g.children.length : 0;
      if (n <= 24 && Date.now() - bas < 1500) { setTimeout(bekle, 40); return; }
      hedef.scrollIntoView({ behavior: yumusak ? 'smooth' : 'auto' });
      var son = null, sabit = 0, kez = 0;
      (function denetle() {
        if (dur || ++kez > 60) return;                       // ziyaretçi kendisi kaydırdı
        var y = Math.round(hedef.getBoundingClientRect().top);
        sabit = y === son ? sabit + 1 : 0;
        son = y;
        if (sabit >= 2) {
          var alt = window.innerHeight + window.pageYOffset >= document.documentElement.scrollHeight - 2;
          if (Math.abs(y - pay) <= 4 || alt) return;
          hedef.scrollIntoView();
          sabit = 0;
        }
        setTimeout(denetle, 100);
      })();
    })();
  }
  function bolumBaglantilari() {
    function altta(h) {
      var m = document.getElementById('store'), e = h.length > 1 ? document.getElementById(decodeURIComponent(h.slice(1))) : null;
      return m && e && (m.compareDocumentPosition(e) & 4) && !m.contains(e) ? e : null;
    }
    document.addEventListener('click', function (ev) {
      if (ev.defaultPrevented || ev.button || ev.ctrlKey || ev.metaKey || ev.shiftKey || !ev.target.closest) return;
      var a = ev.target.closest('a[href^="#"]'), e = a && altta(a.getAttribute('href'));
      if (!e) return;
      ev.preventDefault();
      try { history.pushState(history.state, '', a.getAttribute('href')); } catch (x) {}
      bolumeGit(e);
    });
    var ilk = altta(location.hash || '#');
    if (ilk) bolumeGit(ilk);
  }

  // React sayfayı devraldığında düğümlere kendi işaretini koyar; o ana kadar beklenir.
  // PHP sayfalarında React yoktur. İşaret 10 sn içinde gelmezse yine de devam edilir.
  function vitrinHazir(fn) {
    var bas = Date.now();
    (function bak() {
      var el = document.querySelector('#store h2') || document.querySelector('main');
      var hazir = onShopPage || !el || Object.keys(el).some(function (k) { return k.indexOf('__reactFiber') === 0; });
      if (hazir || Date.now() - bas > 10000) fn();
      else setTimeout(bak, 80);
    })();
  }

  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
  }

  ready(function () {
    injectCss();
    dilCerezi();                // dil tercihi PHP sayfalarına çerezle aktarılır
    wireExistingThemeBtns();    // PHP sayfalarında tema düğmesi beklemeden çalışır
    sepetKur();                 // sepet sayısı ve paneldeki "−" düğmesi
    wireTopBtn();               // başa dön düğmesi her sayfada çalışır
    // Vitrin React'in yerleşmesini bekle, sonra ekle: daha erken eklenen düğme
    // React'in sayfayı baştan çizmesine yol açar (yavaş telefonda görülüyordu).
    vitrinHazir(function () {
      setTimeout(mount, 60);
      setTimeout(mount, 1300);
      setInterval(cartBtn, 1500);
      setInterval(silecekMenu, 1500);
      document.addEventListener('click', function () { setTimeout(silecekMenu, 60); });   // dil değişimi
      setInterval(fillCart, 900);   // sepet paneli açıldığında alanları doldur
      setInterval(aramaKur, 1500);  // mağaza arama çubuğu silinirse geri gelir
      markaSeridi();
      setInterval(markaSeridi, 1200);  // vitrin geç çizilirse şerit yine de girer
      izle();
      if (!onShopPage) bolumBaglantilari();
    });
    setInterval(dilCerezi, 1500); // dil değiştirilirse çerez de güncellenir
    document.addEventListener('click', function (ev) {
      var p = ev.target.closest('[data-cookie-prefs]');
      if (!p) return;
      ev.preventDefault();
      try { localStorage.removeItem(CONSENT_KEY); } catch (e) {}
      showCookie();
    });
    // React yeniden çizip bileşenleri kaldırırsa geri ekle
    function izle() {
      if (!window.MutationObserver) return;
      var mo = new MutationObserver(function () {
        if (onShopPage) return;
        silecekMenu();           // mobil menü açılınca
        if (!document.getElementById('yom-x')) mount();
        else if (!document.querySelector('.yom-theme-btn')) { themeBtn(); userBtn(); }
        else if (!document.querySelector('.yom-user-btn')) userBtn();
      });
      mo.observe(document.body, { childList: true });
    }
  });
})();
