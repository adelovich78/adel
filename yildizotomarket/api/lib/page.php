<?php
// Gabarit des pages publiques servies par PHP (commande, suivi, pages légales).
defined('YOM_LIB') || exit;

/**
 * Ziyaretçinin dili: önce adresteki ?lang=, sonra site-extras.js'in yazdığı
 * yildiz-lang çerezi. Vitrindeki dil seçimi localStorage'da tutulduğu için
 * PHP onu ancak çerez üzerinden görebilir.
 */
function site_lang(): string
{
    $q = strtolower(trim((string)($_GET['lang'] ?? '')));
    if ($q === 'en' || $q === 'tr') return $q;
    $c = strtolower(trim((string)($_COOKIE['yildiz-lang'] ?? '')));
    return $c === 'en' ? 'en' : 'tr';
}

/**
 * Sayfanın dili. Varsayılan Türkçe: yasal metinler ve sipariş adımları
 * yalnızca Türkçedir, yalnızca ürün sayfası page_lang('en') diyebilir.
 */
function page_lang(?string $set = null): string
{
    static $l = 'tr';
    if ($set !== null) $l = $set === 'en' ? 'en' : 'tr';
    return $l;
}

/**
 * $kanonik : sayfanın kalıcı adresi (Türkçe hâli, tam adres).
 * $ek      : 'iki_dil' => sayfanın ?lang=en hâli de var · 'resim' => paylaşım görseli · 'baslik' => tam başlık
 */
function page_head(string $title, string $desc = '', bool $noindex = false, string $ekCss = '', string $kanonik = '', array $ek = []): void
{
    $c  = cfg('company');
    $en = page_lang() === 'en';
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $full = $ek['baslik'] ?? $title . ' — ' . $c['brand'];
    $dil = '';
    if ($kanonik !== '' && !empty($ek['iki_dil'])) {
        $ing = $kanonik . (str_contains($kanonik, '?') ? '&' : '?') . 'lang=en';
        $dil = '<link rel="alternate" hreflang="tr" href="' . e($kanonik) . '"><link rel="alternate" hreflang="en" href="' . e($ing)
            . '"><link rel="alternate" hreflang="x-default" href="' . e($kanonik) . '">';
        if ($en) $kanonik = $ing;
    }
    echo '<!doctype html><html lang="' . ($en ? 'en' : 'tr') . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($full) . '</title>'
        . ($desc !== '' ? '<meta name="description" content="' . e($desc) . '">' : '')
        . ($noindex ? '<meta name="robots" content="noindex, nofollow">' : '')
        . ($kanonik !== '' ? '<link rel="canonical" href="' . e($kanonik) . '">' . $dil
            . '<meta property="og:type" content="website"><meta property="og:site_name" content="' . e($c['brand']) . '"><meta property="og:locale" content="' . ($en ? 'en_US' : 'tr_TR') . '">'
            . '<meta property="og:title" content="' . e($title) . '"><meta property="og:url" content="' . e($kanonik) . '">'
            . ($desc !== '' ? '<meta property="og:description" content="' . e($desc) . '">' : '')
            . '<meta property="og:image" content="' . e(site_url($ek['resim'] ?? '/icon-512.png')) . '">'
            . '<meta name="twitter:card" content="' . (isset($ek['resim']) ? 'summary_large_image' : 'summary') . '">' : '')
        . '<meta name="theme-color" content="#0a1630">'
        . '<script>(function(){try{var d=document.documentElement,t=localStorage.getItem("yom-theme");'
        . 'if(t!=="light"&&t!=="dark"){t="dark";}d.setAttribute("data-theme",t);d.style.colorScheme=t;'
        . 'var m=document.querySelector(\'meta[name="theme-color"]\');if(m)m.setAttribute("content",t==="light"?"#f7f8fc":"#0a1322");'
        . '}catch(e){}})();</script>'
        . '<link rel="icon" href="/favicon.png" type="image/png">'
        . '<link rel="apple-touch-icon" href="/apple-touch-icon.png">'
        . '<style>' . page_fonts() . page_css() . ($ekCss !== '' ? $ekCss : '') . '</style></head><body>'
        . '<header class="hd"><div class="wrap hdin">'
        . '<a class="brand" href="/"><img src="/assets/logo-yom144.webp" width="144" height="144" alt=""><span><b>YILDIZ</b><i>OTO MARKET</i></span></a>'
        . '<nav class="hdnav"><a href="/#store">' . ($en ? 'Store' : 'Mağaza') . '</a>'
        . '<a href="/siparis-takip/">' . ($en ? 'Order tracking' : 'Sipariş takibi') . '</a>'
        . cart_button()
        . account_button()
        . theme_button()
        . (trim((string)$c['phone']) !== '' ? '<a href="tel:' . e(preg_replace('/\s+/', '', (string)$c['phone'])) . '" class="tel">' . e($c['phone']) . '</a>' : '')
        . '</nav>'
        . '<div class="hdsub"><a href="/#store">' . ($en ? 'Store' : 'Mağaza') . '</a>'
        . '<a href="/siparis-takip/">' . ($en ? 'Order tracking' : 'Sipariş takibi') . '</a>'
        . '<a href="/hesap/">' . ($en ? 'My account' : 'Hesabım') . '</a></div>'
        . '</div></header><main class="wrap main">';
}

/** Yazı tipleri sitenin kendisinden gelir (Türkçe harfleri içeren tek dosya). */
function page_fonts(): string
{
    $f = '';
    foreach ([['Manrope', '400 800', 'manrope'], ['Sora', '600 800', 'sora']] as [$ad, $kalin, $d]) {
        $f .= "@font-face{font-family:$ad;font-style:normal;font-display:swap;font-weight:$kalin;src:url(/assets/fonts/$d-tr1.woff2) format('woff2')}";
    }
    return $f;
}

/** Sepet düğmesi — içindeki sayı tarayıcıdaki sepetten okunur (site-extras.js). */
function cart_button(): string
{
    $lbl = page_lang() === 'en' ? 'My cart' : 'Sepetim';
    return '<a class="yom-cart-top" href="/siparis/" aria-label="' . e($lbl) . '" title="' . e($lbl) . '">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle>'
        . '<path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg><i hidden>0</i></a>';
}

/** Üyelik (hesabım) düğmesi — giriş yapılmışsa baş harf rozeti gösterir. */
function account_button(): string
{
    $me = function_exists('acc_current_soft') ? acc_current_soft() : null;
    $en = page_lang() === 'en';
    $label = $me
        ? ($en ? 'My account · ' : 'Hesabım · ') . (string)($me['name'] ?: $me['email'])
        : ($en ? 'Sign in / register' : 'Giriş yap / üye ol');
    $ico = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
    return '<a class="yom-user-btn' . ($me ? ' on' : '') . '" href="/hesap/" aria-label="' . e($label) . '" title="' . e($label) . '">' . $ico . '</a>';
}

/** Açık / koyu tema düğmesi (site-extras.js tarafından çalıştırılır). */
function theme_button(): string
{
    $lbl = page_lang() === 'en' ? 'Switch theme' : 'Tema değiştir';
    return '<button type="button" class="yom-theme-btn" aria-label="' . e($lbl) . '" title="' . e($lbl) . '">'
        . '<svg class="yom-ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"></path></svg>'
        . '<svg class="yom-ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path></svg>'
        . '</button>';
}

function page_foot(): void
{
    $c  = cfg('company');
    $en = page_lang() === 'en';
    $docs = legal_docs();
    $links = '';
    foreach ($docs as $slug => $label) $links .= '<a href="/yasal/?s=' . e($slug) . '">' . e($label) . '</a>';
    echo '</main><footer class="ft"><div class="wrap">'
        . '<div class="ftcols">'
        . '<div><b>' . e($c['brand']) . '</b><p>' . e($c['address']) . '<br>' . e($c['phone']) . ' · ' . e($c['email']) . '<br>' . e($c['hours']) . '</p></div>'
        . '<div><b>' . ($en ? 'Legal information' : 'Yasal bilgiler') . '</b><div class="ftlinks">' . $links
        . '<a href="#" data-cookie-prefs>' . ($en ? 'Cookie preferences' : 'Çerez tercihleri') . '</a>'
        . '<a class="ftadmin" href="/admin/" rel="nofollow">' . ($en ? 'Admin panel' : 'Yönetim paneli') . '</a></div></div>'
        . '</div>'
        . '<div class="ftkat"><b>' . ($en ? 'Categories' : 'Kategoriler') . '</b><div class="ftlinks">' . dizin_baglantilari($en, 12)
        . '<a href="/kategori/' . ($en ? '?lang=en' : '') . '">' . ($en ? 'All categories and brands' : 'Tüm kategoriler ve markalar') . '</a>'
        . '<a href="/silecek/">' . ($en ? 'Wiper finder' : 'Silecek bulucu') . '</a><a href="/aku/">' . ($en ? 'Battery finder' : 'Akü bulucu') . '</a></div></div>'
        . '<p class="ftc">© ' . date('Y') . ' ' . e(seller_name() ?: $c['brand']) . ' · Tüm hakları saklıdır. Bu site üzerinden yapılan satışlar 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği hükümlerine tabidir.</p>'
        . webina_credit()
        . '</div></footer><script src="/site-extras.js?v=' . YOM_VERSION . '" defer></script></body></html>';
}

/** Webina künyesi. Alt bilgi her iki temada da koyu olduğu için açık logo kullanılır. */
function webina_credit(): string
{
    return '<div class="ftcredit"><a href="https://webina.com.tr" target="_blank" rel="noopener">'
        . '<img src="/assets/webina-light.webp" width="400" height="330" alt="Webina — Digital Creation Agency" loading="lazy" decoding="async">'
        . '<span>Tasarım ve geliştirme: <b>Webina</b> · Digital Creation Agency</span></a></div>';
}

function page_css(): string
{
    return <<<'CSS'
*,*::before,*::after{box-sizing:border-box}
:root{
  color-scheme:light;
  --navy:#0a1630;--navy2:#22355f;--amber:#f2a516;
  --bg:#f5f7fb;--fg:#121829;--card:#fff;--line:#e3e7ef;--muted:#64708c;
  --lead:#3a4769;--link:#22355f;
  --hd-bg:rgba(255,255,255,.92);
  --field-bg:#fff;--field-fg:#121829;
  --chip-bg:#fff;--zebra:#f8fafd;--thead:#f1f4fa;
  --btn-bg:var(--navy);--btn-fg:#fff;--btn-bg2:var(--navy2);
  --ghost-bg:#fff;--ghost-fg:var(--navy);
  --ok:#16a34a;--err:#d93838;
  --fl-ok-bg:#e8f7ee;--fl-ok-fg:#11602f;--fl-err-bg:#fde8e8;--fl-err-fg:#9b1c1c;--fl-info-bg:#eef3ff;--fl-info-fg:#23407a;
  --bd-bg:#eef1f7;--bd-fg:var(--navy2);--bd-sale-bg:#fff1d6;--bd-sale-fg:#92400e;--bd-out-bg:#f1f1f1;--bd-out-fg:#777;
  --ft-bg:var(--navy);--ft-fg:#cfd6e6;--ft-head:#fff;--ft-rule:rgba(255,255,255,.12);--ft-c:#95a2bd;
  --img-bg:#f6f7fa;--shadow:0 1px 2px rgba(20,30,60,.04);
}
html[data-theme="dark"]{
  color-scheme:dark;
  --bg:#0a1322;--fg:#e8ecf5;--card:#111c31;--line:#243350;--muted:#93a1bd;
  --lead:#c3cde1;--link:#8fc0ff;
  --hd-bg:rgba(10,19,34,.92);
  --field-bg:#0d1829;--field-fg:#e8ecf5;
  --chip-bg:#152139;--zebra:#152139;--thead:#16233c;
  --btn-bg:#f2a516;--btn-fg:#1b1300;--btn-bg2:#ffb734;
  --ghost-bg:#152139;--ghost-fg:#e8ecf5;
  --fl-ok-bg:#10301d;--fl-ok-fg:#8ce0a8;--fl-err-bg:#36161a;--fl-err-fg:#ffb4b4;--fl-info-bg:#15243f;--fl-info-fg:#a9c8ff;
  --bd-bg:#1b2843;--bd-fg:#b9c8e6;--bd-sale-bg:#3a2a0d;--bd-sale-fg:#ffcd73;--bd-out-bg:#222b3c;--bd-out-fg:#8b93a5;
  --ft-bg:#060e1c;--ft-fg:#b7c2d8;--ft-head:#fff;--ft-rule:rgba(255,255,255,.1);--ft-c:#7f8da8;
  --img-bg:#0d1829;--shadow:0 1px 2px rgba(0,0,0,.3);
}
html{-webkit-text-size-adjust:100%}
body{margin:0;background:var(--bg);color:var(--fg);font:400 16px/1.6 Manrope,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
h1,h2,h3,h4{font-family:Sora,Manrope,sans-serif;line-height:1.25;margin:0 0 10px}
h1{font-size:clamp(24px,4vw,34px);letter-spacing:-.02em}h2{font-size:20px}h3{font-size:17px;margin-top:26px}h4{font-size:15px;margin-top:18px}
p{margin:0 0 12px}ul,ol{margin:0 0 14px;padding-left:22px}li{margin-bottom:6px}
a{color:var(--link)}
.wrap{max-width:1060px;margin:0 auto;padding:0 16px}
.hd{position:sticky;top:0;z-index:30;background:var(--hd-bg);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.hdin{display:flex;align-items:center;gap:16px;min-height:68px;flex-wrap:wrap;padding:8px 16px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit}
.brand img{width:40px;height:40px}
.brand b{display:block;font:800 18px/1 Sora;letter-spacing:.06em}
.brand i{display:block;font:700 10px/1 Sora;letter-spacing:.3em;color:var(--amber);font-style:normal;margin-top:4px}
.hdnav{margin-left:auto;display:flex;align-items:center;gap:12px;font-size:14px;font-weight:600}
.hdnav a{text-decoration:none;color:var(--muted)}.hdnav a:hover{color:var(--fg)}
.hdnav .tel{background:var(--navy);color:#fff;padding:9px 14px;border-radius:10px;white-space:nowrap}
.hdsub{display:none}
/* Mobil: başlık iki satıra iner, hiçbir bağlantı gizlenmez */
@media(max-width:720px){
  .hdin{gap:10px;min-height:58px}
  .brand img{width:34px;height:34px}
  .brand b{font-size:16px}
  .brand i{font-size:9px;letter-spacing:.22em}
  .hdnav{margin-left:auto;gap:10px;font-size:13px}
  .hdnav a:not(.tel):not(.yom-user-btn):not(.yom-cart-top){display:none}
  .hdnav .tel{padding:8px 12px}
}
@media(max-width:720px){
  .hdin{justify-content:space-between}
  .hdsub{flex:0 0 100%;display:flex;gap:14px;font-size:13px;font-weight:600;padding-top:2px}
  .hdsub a{color:var(--muted);text-decoration:none;padding:5px 0}
}
html[data-theme="dark"] .hdnav .tel{background:var(--amber);color:#1b1300}
.main{padding:28px 16px 56px}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px;margin-bottom:18px;box-shadow:var(--shadow)}
.lead{font-size:17px;color:var(--lead)}
.muted{color:var(--muted);font-size:14px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:12px;padding:13px 20px;font:700 15px Manrope;cursor:pointer;text-decoration:none;background:var(--btn-bg);color:var(--btn-fg)}
.btn:hover{background:var(--btn-bg2)}
.btn.amber{background:var(--amber);color:#1b1300}.btn.amber:hover{filter:brightness(.95)}
.btn.ghost{background:var(--ghost-bg);color:var(--ghost-fg);border:1px solid var(--line)}
.btn.sm{padding:8px 14px;font-size:14px;border-radius:10px}
.btn[disabled]{opacity:.5;pointer-events:none}
label{display:block;font-weight:700;font-size:13px;margin-bottom:6px}
input[type=text],input[type=email],input[type=tel],input[type=number],input[type=password],select,textarea{width:100%;border:1px solid var(--line);border-radius:11px;padding:12px 13px;font:inherit;background:var(--field-bg);color:var(--field-fg)}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--link);box-shadow:0 0 0 4px rgba(34,53,95,.12)}
textarea{min-height:92px;resize:vertical}
.grid{display:grid;gap:14px}.g2{grid-template-columns:1fr 1fr}.g3{grid-template-columns:repeat(3,1fr)}
@media(max-width:760px){.g2,.g3{grid-template-columns:1fr}}
.flash{padding:13px 16px;border-radius:12px;margin-bottom:16px;font-weight:600}
.flash.ok{background:var(--fl-ok-bg);color:var(--fl-ok-fg)}.flash.err{background:var(--fl-err-bg);color:var(--fl-err-fg)}.flash.info{background:var(--fl-info-bg);color:var(--fl-info-fg)}
.flash a{color:inherit}
.ltable{width:100%;border-collapse:collapse;margin:12px 0;font-size:15px;table-layout:fixed}
.ltable th,.ltable td{overflow-wrap:anywhere;word-break:break-word}
@media(max-width:420px){.ltable{font-size:14px}.ltable th,.ltable td{padding:8px 9px}}
.ltable th,.ltable td{border:1px solid var(--line);padding:9px 11px;text-align:left;vertical-align:top}
.ltable thead th{background:var(--thead);font-size:13px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.ltable tbody th{background:var(--zebra);width:38%;font-weight:700}
blockquote{margin:12px 0;padding:14px 16px;background:var(--zebra);border-left:4px solid var(--amber);border-radius:0 12px 12px 0}
.chk{display:flex;gap:10px;align-items:flex-start;font-weight:500;font-size:14px;margin-bottom:10px;line-height:1.5}
.chk input{margin-top:3px;width:18px;height:18px;flex:none;accent-color:#f2a516}
.steps{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 20px;font-size:13px;font-weight:700;flex-wrap:wrap}
.steps li{padding:7px 13px;border-radius:99px;background:var(--chip-bg);border:1px solid var(--line);color:var(--muted)}
.steps li.on{background:var(--navy);color:#fff;border-color:var(--navy)}
html[data-theme="dark"] .steps li.on{background:var(--amber);color:#1b1300;border-color:var(--amber)}
.steps li.done{background:var(--fl-ok-bg);color:var(--fl-ok-fg);border-color:transparent}
.items{width:100%;border-collapse:collapse}
.items td,.items th{padding:12px 8px;border-bottom:1px solid var(--line);vertical-align:middle}
.items img{width:56px;height:68px;object-fit:contain;background:var(--img-bg);border-radius:9px}
.sum{display:flex;justify-content:space-between;padding:5px 0;font-size:15px}
.sum b{font-size:19px}
.badge{display:inline-block;padding:3px 9px;border-radius:99px;font-size:12px;font-weight:800;background:var(--bd-bg);color:var(--bd-fg)}
.badge.sale{background:var(--bd-sale-bg);color:var(--bd-sale-fg)}.badge.out{background:var(--bd-out-bg);color:var(--bd-out-fg)}.badge.low{background:var(--fl-ok-bg);color:var(--fl-ok-fg)}
.ft{background:var(--ft-bg);color:var(--ft-fg);padding:34px 0 24px;font-size:14px;margin-top:40px}
.ft b{color:var(--ft-head);display:block;margin-bottom:8px;font-family:Sora}
.ftcols{display:grid;grid-template-columns:1fr 1.2fr;gap:28px}
@media(max-width:760px){.ftcols{grid-template-columns:1fr}}
.ftkat{margin-top:24px}
.ftlinks{display:flex;flex-wrap:wrap;gap:6px 16px}
.ft a{color:var(--ft-fg);text-decoration:none}.ft a:hover{color:var(--ft-head);text-decoration:underline}
.ftc{border-top:1px solid var(--ft-rule);margin-top:22px;padding-top:16px;color:var(--ft-c);font-size:12.5px}
.ftlinks a.ftadmin{color:var(--ft-c);font-size:12.5px;opacity:.75}
.ftlinks a.ftadmin:hover{opacity:1}
.ftcredit{margin-top:14px;padding-top:14px;border-top:1px solid var(--ft-rule)}
.ftcredit a{display:inline-flex;align-items:center;gap:11px;flex-wrap:wrap;color:var(--ft-c);font-size:12.5px;text-decoration:none;opacity:.85;transition:opacity .15s}
.ftcredit a:hover{opacity:1;text-decoration:none}
.ftcredit b{display:inline;margin:0;color:inherit;font-family:inherit}
.ftcredit img{height:52px;width:auto;display:block}
@media(max-width:600px){.ftcredit{padding-bottom:46px}}
@media print{.ftcredit img{display:none}}
.toc{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px}
.toc a{background:var(--chip-bg);border:1px solid var(--line);border-radius:99px;padding:7px 13px;font-size:13px;font-weight:600;text-decoration:none;color:var(--fg)}
.toc a.on{background:var(--navy);color:#fff;border-color:var(--navy)}
html[data-theme="dark"] .toc a.on{background:var(--amber);color:#1b1300;border-color:var(--amber)}
.doc{font-size:15.5px}
.doc h3{border-top:1px solid var(--line);padding-top:18px}
.yom-user-btn,.yom-cart-top{display:inline-flex;align-items:center;justify-content:center;height:38px;width:38px;flex:none;border-radius:10px;border:1px solid var(--line);background:var(--chip-bg);color:var(--fg);text-decoration:none;-webkit-tap-highlight-color:transparent}
.yom-user-btn:hover,.yom-cart-top:hover{border-color:var(--link)}
.yom-user-btn.on{border-color:var(--amber);color:var(--amber)}
.yom-user-btn svg,.yom-cart-top svg{width:19px;height:19px}
.hdnav .yom-cart-top{position:relative;color:var(--fg)}
.yom-cart-top i{position:absolute;top:-7px;right:-7px;min-width:19px;height:19px;padding:0 5px;border-radius:99px;background:var(--amber);color:#1b1300;font:800 11px/19px Manrope,sans-serif;text-align:center}
.yom-cart-top i[hidden]{display:none}
.yom-cart-top.yeni{border-color:var(--amber);animation:yomsepet .45s ease-out}
@keyframes yomsepet{40%{transform:scale(1.18)}}
@media(prefers-reduced-motion:reduce){.yom-cart-top.yeni{animation:none}}
/* Dar telefon: numara yerine telefon simgesi, başlık tek satırda kalsın */
@media(max-width:400px){
  .hdnav{gap:7px}
  .hdnav .tel{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;padding:0;font-size:0}
  .hdnav .tel::before{content:"";width:18px;height:18px;background:currentColor;-webkit-mask:var(--tel-ik) center/contain no-repeat;mask:var(--tel-ik) center/contain no-repeat;
    --tel-ik:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z'/%3E%3C/svg%3E")}
}
.acc{display:grid;grid-template-columns:232px 1fr;gap:20px;align-items:start}
@media(max-width:860px){.acc{grid-template-columns:1fr}}
.accnav{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:10px;position:sticky;top:84px}
@media(max-width:860px){.accnav{position:static;display:flex;flex-wrap:wrap;gap:6px}}
.accnav a{display:block;padding:10px 12px;border-radius:10px;text-decoration:none;color:var(--fg);font-weight:600;font-size:14.5px}
.accnav a:hover{background:var(--zebra)}
.accnav a.on{background:var(--navy);color:#fff}
html[data-theme="dark"] .accnav a.on{background:var(--amber);color:#1b1300}
.accnav a.out{color:var(--err)}
.accnav hr{border:0;border-top:1px solid var(--line);margin:8px 4px}
.kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
@media(max-width:620px){.kpis{grid-template-columns:1fr 1fr}.kpi b{font-size:19px}}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:14px}
.kpi b{display:block;font:800 22px/1.2 Sora;margin-top:4px}
.kpi span{font-size:13px;color:var(--muted)}
.olist{width:100%;border-collapse:collapse;font-size:15px}
.olist td,.olist th{padding:11px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
.olist th{font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
.olist td:first-child a{white-space:nowrap}
@media(max-width:620px){.olist{font-size:14px}.olist td,.olist th{padding:9px 5px}}
.addrbox{border:1px solid var(--line);border-radius:14px;padding:14px;margin-bottom:12px}
.addrbox.def{border-color:var(--amber)}
.authbox{max-width:470px;margin:0 auto}
.yom-theme-btn{display:inline-flex;align-items:center;justify-content:center;height:38px;width:38px;flex:none;border-radius:10px;border:1px solid var(--line);background:var(--chip-bg);color:var(--fg);cursor:pointer;padding:0;-webkit-tap-highlight-color:transparent}
.yom-theme-btn:hover{border-color:var(--link)}
.yom-theme-btn:focus-visible{outline:2px solid var(--link);outline-offset:2px}
.yom-theme-btn svg{width:18px;height:18px}
.yom-theme-btn .yom-ico-sun{display:none}
html[data-theme="light"] .yom-theme-btn .yom-ico-sun{display:block}
html[data-theme="light"] .yom-theme-btn .yom-ico-moon{display:none}
@media print{.hd,.ft,.toc,.btn,.yom-theme-btn,.accnav{display:none}body{background:#fff;color:#000}.card{border:0;box-shadow:none;padding:0}}
CSS;
}
