<?php
// Ürün sayfası: fotoğraf galerisi, fiyat, adet seçimi, sepete ekleme ve
// sekmeler (özellikler, ödeme, teslimat, benzer ürünler).
// Vitrin derlenmiş React olduğu için ürün detayı burada PHP ile üretilir:
// böylece her ürünün kendi adresi olur ve arama motorları sayfayı görebilir.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

/** Ürün sayfasına özel stiller (yalnızca bu sayfada yüklenir). */
function urun_css(): string
{
    return <<<'CSS'
.urn-geri{margin-left:auto;white-space:nowrap}
.urn-dil{font-weight:700}
.urn-ust{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:34px;align-items:start}
.urn-gal{display:flex;gap:12px;align-items:flex-start}
.urn-kucuk{display:flex;flex-direction:column;gap:10px;flex:none}
.urn-k{width:66px;height:66px;padding:5px;border:1px solid var(--line);border-radius:10px;background:var(--img-bg);cursor:pointer}
.urn-k.on{border-color:var(--amber);box-shadow:0 0 0 2px color-mix(in oklab,var(--amber) 35%,transparent)}
.urn-k img{width:100%;height:100%;object-fit:contain;display:block}
.urn-buyuk{position:relative;flex:1;min-width:0;background:var(--img-bg);border:1px solid var(--line);border-radius:16px;padding:18px}
.urn-buyuk img{width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;display:block;cursor:zoom-in}
.urn-bus{position:absolute;right:14px;bottom:14px;display:flex;align-items:center;gap:6px;background:color-mix(in oklab,var(--bg) 78%,transparent);color:var(--muted);border:1px solid var(--line);border-radius:999px;padding:5px 11px;font-size:12px;font-weight:700;pointer-events:none}
.urn-bus svg{width:14px;height:14px}
/* Büyüteç penceresi (fotoğrafa tıklayınca) */
.urn-zm{position:fixed;inset:0;z-index:2000;background:rgba(6,11,24,.94);display:none;align-items:center;justify-content:center;padding:clamp(12px,3vw,34px)}
.urn-zm.on{display:flex}
.urn-zm-ic{position:relative;max-width:min(1120px,95vw);max-height:90vh;display:flex;align-items:center;justify-content:center}
.urn-zm-ic img{max-width:min(1120px,95vw);max-height:90vh;width:auto;height:auto;object-fit:contain;display:block;border-radius:14px;background:#fff}
.urn-zm-d{position:absolute;top:-6px;right:-6px;transform:translate(50%,-50%);width:44px;height:44px;border-radius:50%;border:0;background:#fff;color:#0b1220;font-size:22px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(0,0,0,.35)}
.urn-zm-ok{position:absolute;top:50%;transform:translateY(-50%);width:48px;height:48px;border-radius:50%;border:0;background:rgba(255,255,255,.92);color:#0b1220;font-size:26px;line-height:1;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 20px rgba(0,0,0,.35)}
.urn-zm-ok.sol{left:clamp(6px,2vw,-22px)}
.urn-zm-ok.sag{right:clamp(6px,2vw,-22px)}
.urn-zm-d:hover,.urn-zm-ok:hover{background:var(--amber);color:#1b1300}
.urn-zm-s{position:absolute;left:50%;bottom:-34px;transform:translateX(-50%);color:#fff;font-size:13px;font-weight:700;opacity:.85;white-space:nowrap}
body.urn-kilit{overflow:hidden}
.urn-rozet{position:absolute;left:14px;top:14px;background:var(--bd-sale-bg);color:var(--bd-sale-fg);border-radius:999px;padding:5px 11px;font-size:12px;font-weight:800}
.urn-rozet.yok{background:var(--bd-out-bg);color:var(--bd-out-fg);top:auto;bottom:14px}
.urn-bilgi h1{font-family:Sora,Manrope,sans-serif;font-size:27px;line-height:1.25;margin:0 0 8px}
.urn-kod{color:var(--muted);font-size:13.5px;margin:0 0 18px}
.urn-kod b{color:var(--fg);font-weight:700}
.urn-fiyat{margin:0;font-family:Sora,Manrope,sans-serif;display:flex;align-items:baseline;gap:12px;flex-wrap:wrap}
.urn-fiyat b{font-size:34px;font-weight:800;color:var(--fg)}
.urn-fiyat s{font-size:19px;color:var(--muted)}
.urn-kazanc{margin:6px 0 0;font-size:13.5px;font-weight:700;color:var(--ok)}
.urn-taksit{margin:6px 0 0;font-size:13.5px;color:var(--muted)}
/* Akü fiyatları: seçenek değil bilgi. Düğmeye benzemesin diye kutusuz, düz satır. */
.urn-depo{display:grid;grid-template-columns:auto auto;justify-content:start;align-items:baseline;gap:6px 18px;margin:0}
.urn-depo dt{font-size:15px;font-weight:600;color:var(--muted);line-height:1.35}
.urn-depo dd{margin:0;font:800 22px/1.2 Sora,Manrope,sans-serif;color:var(--fg);white-space:nowrap}
.urn-depo dd.ver{font-size:32px;color:var(--ok)}
.urn-depo-not{margin:11px 0 0;max-width:520px;font-size:13.5px;line-height:1.55;color:var(--muted)}
.urn-depo-not b{color:var(--fg)}
@media(max-width:420px){.urn-depo{column-gap:12px}.urn-depo dt{font-size:14px}.urn-depo dd{font-size:19px}.urn-depo dd.ver{font-size:26px}}
.urn-stok{margin:14px 0 0;font-size:13.5px;font-weight:700}
.urn-cesit{margin:18px 0 0}
.urn-cesit>span{display:block;font-size:13px;color:var(--muted);font-weight:700;margin-bottom:9px}
.urn-cesit .sec{display:flex;flex-wrap:wrap;gap:9px}
.urn-cesit a{display:inline-flex;flex-direction:column;gap:2px;min-width:78px;padding:9px 14px;border:1.5px solid var(--line);
border-radius:12px;text-decoration:none;color:var(--fg);font-size:14px;font-weight:700;line-height:1.25;transition:border-color .15s,background .15s}
.urn-cesit a:hover{border-color:var(--muted)}
.urn-cesit a[aria-current]{border-color:var(--primary);background:color-mix(in oklab,var(--primary) 12%,transparent)}
.urn-cesit a i{font-style:normal;font-weight:600;font-size:12px;color:var(--muted)}
.urn-cesit a.yok{opacity:.55}
.urn-stok.var{color:var(--ok)}
.urn-stok.az{color:var(--amber)}
.urn-stok.yok{color:var(--err)}
.urn-al{display:flex;gap:12px;align-items:stretch;margin:18px 0 0;flex-wrap:wrap}
.urn-adet{display:flex;align-items:center;border:1px solid var(--line);border-radius:12px;background:var(--field-bg);overflow:hidden;flex:none}
.urn-adet button{width:44px;height:52px;border:0;background:transparent;color:var(--fg);font-size:21px;line-height:1;cursor:pointer}
.urn-adet button:hover{background:var(--chip-bg)}
.urn-adet input{width:58px;height:52px;border:0;border-left:1px solid var(--line);border-right:1px solid var(--line);background:transparent;color:var(--field-fg);text-align:center;font:700 16px Manrope,sans-serif;-moz-appearance:textfield}
.urn-adet input::-webkit-outer-spin-button,.urn-adet input::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.urn-ekle{flex:1 1 220px;min-height:52px;border:0;border-radius:12px;background:var(--amber);color:#1b1300;font:800 16px Manrope,sans-serif;cursor:pointer}
.urn-ekle:hover{filter:brightness(.96)}
.urn-ekle:disabled{opacity:.6;cursor:default}
.urn-mesaj{margin:12px 0 0;min-height:22px;font-size:14px;font-weight:700;color:var(--ok)}
.urn-mesaj a{color:var(--link)}
.urn-guven{list-style:none;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:26px 0 0;padding:20px 0 0;border-top:1px solid var(--line)}
.urn-guven li{display:flex;gap:11px;align-items:flex-start;font-size:13px;font-weight:700;line-height:1.35}
.urn-guven i{display:block;font-style:normal;font-weight:500;color:var(--muted);font-size:12px;margin-top:2px}
.urn-ik{width:22px;height:22px;flex:none;color:var(--amber);margin-top:1px}
.urn-sek{margin-top:44px}
.urn-sekbas{display:flex;gap:4px;overflow-x:auto;overflow-y:hidden;scrollbar-width:none;border-bottom:1px solid var(--line)}
.urn-sb{flex:none;border:0;background:transparent;color:var(--muted);font:700 14.5px Manrope,sans-serif;padding:14px 20px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px}
.urn-sb:hover{color:var(--fg)}
.urn-sb.on{color:var(--fg);border-bottom-color:var(--amber)}
.urn-si{display:none;padding:22px 0 0;max-width:820px;line-height:1.75}
.urn-si.on{display:block}
.urn-si p{margin:0 0 12px}
.urn-liste{margin:0;padding-left:20px}
.urn-liste li{margin:0 0 10px;line-height:1.7}
.urn-puan{display:inline-flex;align-items:center;gap:8px;margin:0 0 12px;font-size:14px;font-weight:700;color:var(--muted);text-decoration:none}
.urn-puan .yz{font-size:18px}
.urn-puan:hover span:last-child{text-decoration:underline}
.yr-ozet{display:flex;align-items:center;gap:26px;flex-wrap:wrap;margin:0 0 20px}
.yr-ozet>div>b{display:block;font:800 40px/1 Sora,sans-serif}
.yr-ozet .yz{font-size:20px;margin:8px 0 4px}
.yr-dag{flex:1;min-width:220px;max-width:340px;margin:0;font-size:13px}
.yr-dag div{display:flex;align-items:center;gap:8px}
.yr-dag i{flex:1;height:7px;border-radius:9px;background:linear-gradient(90deg,var(--amber) var(--y),var(--line) var(--y))}
.yr-dag span{width:26px;text-align:right;color:var(--muted)}
.yr{border-top:1px solid var(--line);padding:16px 0}
.yr p{white-space:pre-line;overflow-wrap:anywhere;margin:8px 0 0!important}
.yr small{color:var(--muted);font-size:13px;margin-left:8px}
.yr-yanit{margin:12px 0 0;padding:12px 14px;border-left:3px solid var(--amber);background:var(--card);border-radius:0 10px 10px 0}
.yr-kural{margin:18px 0 0;color:var(--muted);font-size:14px}.yr-kural summary{cursor:pointer;font-weight:700}.yr-kural li{margin:0 0 6px}
.urn-tablo{width:100%;border-collapse:collapse;margin-top:18px;font-size:14px}
.urn-tablo th,.urn-tablo td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line)}
.urn-tablo th{width:190px;color:var(--muted);font-weight:600}
@media(max-width:900px){
  .urn-ust{grid-template-columns:1fr;gap:24px}
  .urn-bilgi h1{font-size:23px}
  .urn-fiyat b{font-size:29px}
}
@media(max-width:560px){
  .urn-gal{flex-direction:column-reverse}
  .urn-kucuk{flex-direction:row;overflow-x:auto;width:100%}
  .urn-k{width:60px;height:60px;flex:none}
  .urn-zm-ok{width:40px;height:40px;font-size:22px}
  .urn-zm-ok.sol{left:4px}
  .urn-zm-ok.sag{right:4px}
  .urn-bus{display:none}
  .urn-guven{grid-template-columns:1fr}
  .urn-geri{display:none}
  .urn-tablo th{width:130px}
}
CSS;
}

/**
 * Sayfa davranışı: fotoğraf değiştirme, adet ve sepete ekleme.
 * Sepet, vitrinle aynı yerde tutulur: localStorage "yildiz-cart" = {id: adet}.
 */
function urun_js(string $id, int $maxQ): string
{
    $en = page_lang() === 'en';
    // Sepet mesajları ve dil düğmesinin yazacağı tercih JavaScript'e buradan geçer.
    $j = json_encode([
        'id'    => $id,
        'max'   => $maxQ,
        'dil'   => $en ? 'en' : 'tr',
        'ekle'  => $en ? 'Added to cart ({n}). ' : 'Sepete eklendi ({n} adet). ',
        'tamam' => $en ? 'Complete your order' : 'Siparişi tamamla',
        'devam' => $en ? 'Continue shopping' : 'Alışverişe devam et',
        'limit' => $en ? 'You can buy at most {m} of this product.' : 'Bu üründen en fazla {m} adet alabilirsiniz.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return <<<JS
(function(){
  var U = $j;
  var q = document.getElementById('urn-qty');
  var mesaj = document.getElementById('urn-mesaj');

  // Küçük fotoğraflar
  var buyuk = document.getElementById('urn-foto');
  var kucukler = [].slice.call(document.querySelectorAll('.urn-k'));
  var fotolar = kucukler.length
    ? kucukler.map(function(b){ return b.getAttribute('data-foto'); })
    : (buyuk ? [buyuk.getAttribute('src')] : []);
  var sira = 0;

  function fotoSec(i){
    if (!fotolar.length) return;
    sira = (i + fotolar.length) % fotolar.length;
    if (buyuk) buyuk.src = fotolar[sira];
    kucukler.forEach(function(x, k){ x.classList.toggle('on', k === sira); });
    if (bkFoto && bk && bk.classList.contains('on')) bkFoto.src = fotolar[sira];
    if (bkSayi) bkSayi.textContent = (sira + 1) + ' / ' + fotolar.length;
  }
  kucukler.forEach(function(b, i){ b.addEventListener('click', function(){ fotoSec(i); }); });

  // ---------- Büyüteç: fotoğrafa tıklayınca tam ekran ----------
  var bk = document.getElementById('urn-zm');
  var bkFoto = document.getElementById('urn-zm-foto');
  var bkSayi = document.getElementById('urn-zm-sayi');
  var bkKapat = document.getElementById('urn-zm-kapat');
  var sonOdak = null;

  function bkAc(){
    if (!bk || !fotolar.length) return;
    sonOdak = document.activeElement;
    bkFoto.src = fotolar[sira];
    if (bkSayi) bkSayi.textContent = (sira + 1) + ' / ' + fotolar.length;
    bk.classList.add('on');
    document.body.classList.add('urn-kilit');
    if (bkKapat) bkKapat.focus();
  }
  function bkKapa(){
    if (!bk) return;
    bk.classList.remove('on');
    document.body.classList.remove('urn-kilit');
    // Boş kaynak bırakma: tarayıcı sayfanın kendisini yeniden istemesin.
    if (sonOdak && sonOdak.focus) sonOdak.focus();
  }
  if (buyuk && bk) {
    buyuk.addEventListener('click', bkAc);
    buyuk.addEventListener('keydown', function(e){
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); bkAc(); }
    });
  }
  if (bkKapat) bkKapat.addEventListener('click', bkKapa);
  // Fotoğrafın dışına tıklayınca kapanır, fotoğrafın üstüne tıklayınca kapanmaz.
  if (bk) bk.addEventListener('click', function(e){ if (e.target === bk || e.target.className === 'urn-zm-ic') bkKapa(); });
  var bkSol = document.getElementById('urn-zm-sol'), bkSag = document.getElementById('urn-zm-sag');
  if (bkSol) bkSol.addEventListener('click', function(){ fotoSec(sira - 1); });
  if (bkSag) bkSag.addEventListener('click', function(){ fotoSec(sira + 1); });
  document.addEventListener('keydown', function(e){
    if (!bk || !bk.classList.contains('on')) return;
    if (e.key === 'Escape') { e.preventDefault(); bkKapa(); }
    else if (e.key === 'ArrowLeft' && fotolar.length > 1) fotoSec(sira - 1);
    else if (e.key === 'ArrowRight' && fotolar.length > 1) fotoSec(sira + 1);
  });
  // Telefonda parmakla kaydırarak fotoğraf değiştirme
  if (bk && fotolar.length > 1) {
    var dx = 0, bas = null;
    bk.addEventListener('touchstart', function(e){ bas = e.touches[0].clientX; dx = 0; }, { passive: true });
    bk.addEventListener('touchmove', function(e){ if (bas !== null) dx = e.touches[0].clientX - bas; }, { passive: true });
    bk.addEventListener('touchend', function(){
      if (bas !== null && Math.abs(dx) > 45) fotoSec(sira + (dx < 0 ? 1 : -1));
      bas = null;
    });
  }

  // Sekmeler
  document.querySelectorAll('.urn-sb').forEach(function(b){
    b.addEventListener('click', function(){
      document.querySelectorAll('.urn-sb').forEach(function(x){ x.classList.remove('on'); x.setAttribute('aria-selected','false'); });
      document.querySelectorAll('.urn-si').forEach(function(x){ x.classList.remove('on'); });
      b.classList.add('on'); b.setAttribute('aria-selected','true');
      var s = document.getElementById('sek-' + b.getAttribute('data-sek'));
      if (s) s.classList.add('on');
    });
  });

  // Başlığın altındaki yıldızlar yorum sekmesini açar.
  function yorumAc(e){
    if (e) e.preventDefault();
    var b = document.querySelector('[data-sek=yorum]');
    b.click();
    b.scrollIntoView({ block: 'center', inline: 'nearest' });
  }
  var puan = document.querySelector('.urn-puan');
  if (puan) puan.addEventListener('click', yorumAc);
  if (location.hash === '#yorumlar') yorumAc();

  // Adreste ?lang= varsa vitrin de aynı dile geçsin: tercih burada yazılır.
  try {
    if (/[?&]lang=/.test(location.search)) localStorage.setItem('yildiz-lang', U.dil);
    document.cookie = 'yildiz-lang=' + U.dil + ';path=/;max-age=31536000;samesite=lax';
  } catch (e) {}
  var dilBtn = document.querySelector('.urn-dil');
  if (dilBtn) {
    dilBtn.addEventListener('click', function(){
      try { localStorage.setItem('yildiz-lang', dilBtn.getAttribute('data-dil')); } catch (e) {}
    });
  }

  if (!q) return;

  function sinirla(){
    var n = parseInt(q.value, 10);
    if (!(n > 0)) n = 1;
    if (n > U.max) n = U.max;
    q.value = n;
    return n;
  }
  var eksi = document.getElementById('urn-eksi'), arti = document.getElementById('urn-arti');
  if (eksi) eksi.addEventListener('click', function(){ q.value = Math.max(1, sinirla() - 1); });
  if (arti) arti.addEventListener('click', function(){ q.value = Math.min(U.max, sinirla() + 1); });
  q.addEventListener('change', sinirla);
  q.addEventListener('blur', sinirla);

  var btn = document.getElementById('urn-ekle');
  btn.addEventListener('click', function(){
    var n = sinirla(), sepet = {};
    try { sepet = JSON.parse(localStorage.getItem('yildiz-cart') || '{}') || {}; } catch (e) { sepet = {}; }
    if (typeof sepet !== 'object' || Array.isArray(sepet)) sepet = {};
    var simdi = parseInt(sepet[U.id], 10);
    if (!(simdi > 0)) simdi = 0;
    var yeni = Math.min(U.max, simdi + n);
    sepet[U.id] = yeni;
    try { localStorage.setItem('yildiz-cart', JSON.stringify(sepet)); } catch (e) {}
    mesaj.innerHTML = U.ekle.replace('{n}', yeni)
      + '<a href="/siparis/">' + U.tamam + '</a> &nbsp;·&nbsp; <a href="/#store">' + U.devam + '</a>';
    // Başlıktaki sepet düğmesi beklemeden güncellensin.
    try { window.dispatchEvent(new Event('yom-sepet')); } catch (e) {}
    if (yeni === simdi && n > 0) mesaj.textContent = U.limit.replace('{m}', U.max);
  });
})();
JS;
}

// Kalıcı adres /urun/<kod> (.htaccess kuralı); eski /urun/?id=<kod> oraya yönlendirilir.
// Sayfa dili: vitrindeki TR/EN seçimi ?lang= veya yildiz-lang çerezinden gelir.
page_lang(site_lang());
$EN = page_lang() === 'en';

/** Sayfa metinleri. Türkçe her zaman temel dildir, İngilizce ikinci dildir. */
function ut(string $tr, string $en): string
{
    return page_lang() === 'en' ? $en : $tr;
}
/** İki dilli bir alandan o anki dildeki değeri verir; boşsa diğerine düşer. */
function uf(array $v): string
{
    $en = page_lang() === 'en';
    $a = trim((string)($v[$en ? 'en' : 'tr'] ?? ''));
    return $a !== '' ? $a : trim((string)($v[$en ? 'tr' : 'en'] ?? ''));
}

$id = trim((string)($_GET['id'] ?? ''));
if ($id === '') {
    $pi = trim((string)($_SERVER['PATH_INFO'] ?? ''), '/');
    if ($pi !== '') $id = rawurldecode($pi);
}
$p  = $id !== '' ? product_get($id) : null;
if ($p && $p['active'] && isset($_GET['id']) && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
    && preg_match('~^/urun/(index\.php)?(\?|$)~', (string)($_SERVER['REQUEST_URI'] ?? ''))) {
    header('Location: ' . urun_url($p['id'], ($_GET['lang'] ?? '') === 'en') . (($_GET['lang'] ?? '') === 'tr' ? '?lang=tr' : ''), true, 301);
    exit;
}

if (!$p || !$p['active']) {
    sayfa_yok(ut('Ürün bulunamadı', 'Product not found'),
        ut('Aradığınız ürün kaldırılmış veya adresi değişmiş olabilir.', 'The product you are looking for may have been removed or its address may have changed.'));
}

$pr    = pricing($p);
$st    = stock_state($p);
$maxQ  = max_qty($p);
$sv    = cfg('shipping');
$card  = cfg('card');
$store = cfg('store');
$ad    = uf($p['name']);
$desc  = uf($p['desc']);
$kat   = uf($p['cat']);
$alt   = uf($p['sub']);

// Galeri: ana fotoğraf her zaman ilk sırada, sonra ek fotoğraflar.
$fotolar = array_values(array_unique(array_filter(array_merge([$p['img']], $p['gallery']))));
if (!$fotolar) $fotolar = [''];

// "…TL'den başlayan taksitlerle" yalnızca kart ödemesi açık ve taksit varsa.
$taksit = 0;
if (!empty($card['enabled']) && (int)$card['max_installment'] > 1 && $pr['final'] > 0) {
    $taksit = (int)$card['max_installment'];
}

// Aynı adı taşıyan ürünler (5A, 10A sigorta gibi) Google'da ayırt edilsin: başlığa seçenek ya da kod eklenir.
$baslik = $ad;
$adas = array_filter(acik_urunler(), static fn(array $o): bool => $o['id'] !== $p['id'] && uf($o['name']) === $ad);
if ($adas) {
    foreach ([static fn(array $x): string => variant_label($x, $EN) === uf($x['name']) ? '' : variant_label($x, $EN),
              static fn(array $x): string => $x['sku'], static fn(array $x): string => $x['size']] as $al) {
        $ayrim = trim($al($p));
        if ($ayrim === '' || in_array($ayrim, array_map($al, $adas), true)) continue;
        $baslik .= ' · ' . $ayrim;
        break;
    }
}
$yorumlar = urun_yorumlari($p['id']);
$ortalama = $yorumlar ? array_sum(array_column($yorumlar, 'stars')) / count($yorumlar) : 0.0;
$ozet = kisalt($desc, 158) ?: $ad . ' — ' . (string)cfg('company.brand');
page_head($baslik, $baslik === $ad ? $ozet : kisalt($baslik . '. ' . $desc, 158), false, URUN_KART_CSS . YILDIZ_CSS . urun_css(),
    site_url(urun_url($p['id'])), ['iki_dil' => true, 'resim' => $fotolar[0] ?: '/icon-512.png']);

// ---------- Yol çizgisi (breadcrumb) ----------
$katK = seo_slug((string)$p['cat']['tr']);
$altK = seo_slug((string)$p['sub']['tr']);
$yol = [[ut('Anasayfa', 'Home'), '/']];
if ($kat !== '') $yol[] = [$kat, kategori_url($katK, '', $EN)];
if ($alt !== '' && isset(kategori_dizini()[$katK]['alt'][$altK])) $yol[] = [$alt, kategori_url($katK, $altK, $EN)];
$yol[] = [$ad, urun_url($p['id'], $EN)];
echo yol_cizgisi($yol, '<span class="urn-geri"><a class="urn-dil" href="' . e(urun_url($p['id'])) . '?lang=' . ($EN ? 'tr' : 'en') . '" '
    . 'data-dil="' . ($EN ? 'tr' : 'en') . '" hreflang="' . ($EN ? 'tr' : 'en') . '">'
    . ($EN ? 'Türkçe' : 'English') . '</a>'
    . ' &nbsp;·&nbsp; <a href="/#store">&lt; ' . e(ut('Mağazaya dön', 'Back to the store')) . '</a></span>');

// ---------- Üst blok: galeri + bilgiler ----------
echo '<div class="urn-ust">';

// Galeri
echo '<div class="urn-gal">';
if (count($fotolar) > 1) {
    echo '<div class="urn-kucuk">';
    foreach ($fotolar as $i => $f) {
        echo '<button type="button" class="urn-k' . ($i === 0 ? ' on' : '') . '" data-foto="' . e($f) . '" '
            . 'aria-label="' . e($ad) . ' — ' . e(ut('fotoğraf', 'photo')) . ' ' . ($i + 1) . '">'
            . '<img src="' . e(kucuk_url($f)) . '" alt="" loading="lazy" decoding="async"></button>';
    }
    echo '</div>';
}
echo '<div class="urn-buyuk"><img id="urn-foto" src="' . e($fotolar[0]) . '" alt="' . e($ad) . '" width="900" height="900" '
    . 'role="button" tabindex="0" title="' . e(ut('Büyütmek için tıklayın', 'Click to enlarge')) . '">';
if ($pr['on_sale']) echo '<span class="urn-rozet">' . ($EN ? (int)$pr['pct'] . '% off' : '%' . (int)$pr['pct'] . ' indirim') . '</span>';
if ($st === STOCK_OUT) echo '<span class="urn-rozet yok">' . e(ut('Stokta yok', 'Out of stock')) . '</span>';
echo '<span class="urn-bus"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
    . 'stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path>'
    . '<path d="M11 8v6M8 11h6"></path></svg>' . e(ut('Büyütmek için tıklayın', 'Click to enlarge')) . '</span>';
echo '</div></div>';

// Büyüteç penceresi: fotoğrafa tıklayınca açılır (bkz. urun_js).
echo '<div class="urn-zm" id="urn-zm" role="dialog" aria-modal="true" aria-label="' . e($ad) . '">'
    . '<div class="urn-zm-ic">'
    . '<img id="urn-zm-foto" src="" alt="' . e($ad) . '">'
    . '<button type="button" class="urn-zm-d" id="urn-zm-kapat" aria-label="' . e(ut('Kapat', 'Close')) . '">&times;</button>'
    . (count($fotolar) > 1
        ? '<button type="button" class="urn-zm-ok sol" id="urn-zm-sol" aria-label="' . e(ut('Önceki fotoğraf', 'Previous photo')) . '">&lsaquo;</button>'
          . '<button type="button" class="urn-zm-ok sag" id="urn-zm-sag" aria-label="' . e(ut('Sonraki fotoğraf', 'Next photo')) . '">&rsaquo;</button>'
          . '<span class="urn-zm-s" id="urn-zm-sayi"></span>'
        : '')
    . '</div></div>';

// Bilgiler
echo '<div class="urn-bilgi"><h1>' . e($ad) . '</h1><p class="urn-kod">';
$kod = [];
if ($p['brand'] !== '') $kod[] = e(ut('Marka', 'Brand')) . ': <b>' . (isset(marka_dizini()[seo_slug($p['brand'])])
    ? '<a href="' . e(marka_url(seo_slug($p['brand']), $EN)) . '">' . e($p['brand']) . '</a>' : e($p['brand'])) . '</b>';
if ($p['sku'] !== '')   $kod[] = e(ut('Stok kodu', 'Item code')) . ': <b>' . e($p['sku']) . '</b>';
if ($p['size'] !== '')  $kod[] = e($p['size']);
echo implode(' &nbsp;·&nbsp; ', $kod) . '</p>';
echo '<a class="urn-puan" href="#yorumlar">' . yildiz($ortalama) . '<span>' . e($yorumlar
    ? number_format($ortalama, 1, $EN ? '.' : ',', '') . ' · ' . count($yorumlar) . ($EN ? (count($yorumlar) === 1 ? ' review' : ' reviews') : ' yorum')
    : ut('Henüz yorum yok', 'No reviews yet')) . '</span></a>';

// Fiyatı girilmemiş ürün: rakam yerine arama daveti. Ürün sayfada kalır,
// aramadan ve Google'dan bulunur; yalnızca satın alma kapalıdır.
$satilir = satilabilir($p);
$depo = depozito($p);
if (!$satilir) {
    echo '<p class="urn-fiyat"><b class="urn-fiyatsiz">' . e(ut('Fiyat için arayın', 'Call for price')) . '</b></p>'
        . '<p class="urn-fiyatsiz-not"><a class="btn amber" href="tel:'
        . e(preg_replace('/\s/', '', (string)cfg('company.phone'))) . '">'
        . e((string)cfg('company.phone')) . '</a></p>';
} elseif ($depo > 0) {
    // Akü: eski aküsünü verenin ve vermeyenin ödeyeceği iki fiyat yan yana.
    if ($pr['on_sale']) echo '<p class="urn-fiyat"><s>₺' . money($pr['base']) . '</s></p>';
    echo '<dl class="urn-depo"><dt>' . e(ut('Eski akünüzü verirseniz', 'With your old battery')) . ':</dt><dd class="ver">₺'
        . money($pr['final'] - $depo) . '</dd><dt>' . e(ut('İlave depozito bedeli', 'Additional deposit')) . ':</dt><dd class="ek">+₺'
        . money($depo) . '</dd><dt>' . e(ut('Eski akü vermezseniz', 'Without an old battery')) . ':</dt><dd>₺'
        . money($pr['final']) . '</dd></dl><p class="urn-depo-not">' . ($EN
        ? 'You pay ₺' . money($pr['final']) . ' when ordering; ₺' . money($depo) . ' of this is the old battery deposit. <b>Once we receive your old battery, the ₺'
            . money($depo) . ' deposit is refunded.</b>'
        : 'Siparişte ₺' . money($pr['final']) . ' ödersiniz; bunun ₺' . money($depo) . ' tutarı eski akü depozitosudur. <b>Eski akünüzü bize ulaştırdığınızda ₺'
            . money($depo) . ' depozito iade edilir.</b>') . '</p>';
} else {
    echo '<p class="urn-fiyat">';
    if ($pr['on_sale']) echo '<s>₺' . money($pr['base']) . '</s> ';
    echo '<b>₺' . money($pr['final']) . '</b></p>';
}
if ($satilir && $pr['on_sale']) {
    echo '<p class="urn-kazanc">' . ($EN
        ? 'You save ₺' . money($pr['save']) . ' on this product.'
        : 'Bu üründe ₺' . money($pr['save']) . ' kazanıyorsunuz.') . '</p>';
}
if ($satilir && $taksit) {
    $ay = money(round($pr['final'] / $taksit, 2));
    echo '<p class="urn-taksit">' . ($EN
        ? 'Instalments from ₺' . $ay . ' per month (up to ' . $taksit . ' instalments)'
        : '₺' . $ay . '’den başlayan taksitlerle (' . $taksit . ' taksite kadar)') . '</p>';
}

// Stok durumu
if ($st === STOCK_OUT) echo '<p class="urn-stok yok">' . e(ut('Şu anda stokta yok', 'Currently out of stock')) . '</p>';
elseif ($st === STOCK_LOW) echo '<p class="urn-stok az">' . ($EN
    ? 'Only ' . (int)$p['stock'] . ' left'
    : 'Son ' . (int)$p['stock'] . ' adet') . '</p>';
else echo '<p class="urn-stok var">' . e(ut('Stokta var', 'In stock')) . '</p>';

// Çeşitler: aynı grubun diğer seçenekleri düğme olarak listelenir.
$grupAdi = trim((string)($p['group'] ?? ''));
if ($grupAdi !== '') {
    $aktif = array_values(array_filter(load_products(), static fn(array $o): bool => (bool)$o["active"]));
    $uyeler = variant_groups($aktif)[$grupAdi] ?? [];
    if (count($uyeler) > 1) {
        echo '<div class="urn-cesit"><span>' . e(ut('Seçenekler', 'Options')) . ' ('
            . count($uyeler) . ')</span><div class="sec">';
        foreach ($uyeler as $u) {
            $bu  = $u['id'] === $p['id'];
            $uSt = stock_state($u);
            $uPr = pricing($u);
            $cls = $uSt === STOCK_OUT ? ' class="yok"' : '';
            echo '<a href="' . e(urun_url($u['id'], $EN)) . '"'
                . $cls . ($bu ? ' aria-current="true"' : '')
                . ' title="' . e($u['name'][$EN ? 'en' : 'tr'] ?: $u['name']['tr']) . '">'
                . e(variant_label($u, $EN))
                . '<i>' . ($uSt === STOCK_OUT ? e(ut('Tükendi', 'Sold out')) : '₺' . money($uPr['final'])) . '</i>'
                . '</a>';
        }
        echo '</div></div>';
    }
}

// Adet + sepete ekle
if (!$satilir) {
    // Fiyat girilmeden sipariş alınmaz.
    echo '<p class="urn-stok yok">' . e(ut(
        'Bu ürün için fiyat henüz girilmedi; sipariş vermek yerine bizi arayın.',
        'The price for this item has not been set yet; please call us to order.')) . '</p>';
} elseif ($st !== STOCK_OUT) {
    echo '<div class="urn-al">'
        . '<div class="urn-adet"><button type="button" id="urn-eksi" aria-label="' . e(ut('Adedi azalt', 'Decrease quantity')) . '">−</button>'
        . '<input id="urn-qty" type="number" inputmode="numeric" value="1" min="1" max="' . $maxQ . '" aria-label="' . e(ut('Adet', 'Quantity')) . '">'
        . '<button type="button" id="urn-arti" aria-label="' . e(ut('Adedi artır', 'Increase quantity')) . '">+</button></div>'
        . '<button type="button" class="urn-ekle" id="urn-ekle">' . e(ut('Sepete Ekle', 'Add to cart')) . '</button>'
        . '</div><p class="urn-mesaj" id="urn-mesaj" role="status"></p>';
} else {
    echo '<p><a class="btn ghost" href="/#store">' . e(ut('Benzer ürünlere bak', 'See similar products')) . '</a></p>';
}

// Güven şeridi
$kargoYazi = (float)$sv['free_over'] > 0
    ? ($EN ? 'Free shipping over ₺' . money((float)$sv['free_over'])
           : 'Kargo bedava: ₺' . money((float)$sv['free_over']) . ' üzeri')
    : ut('Hızlı ve güvenli teslimat', 'Fast and safe delivery');
$teslimat = trim((string)$sv['eta']) !== '' ? (string)$sv['eta'] : ut('Kargo ile gönderim', 'Shipped by courier');
$ik = static function (string $d): string {
    return '<svg class="urn-ik" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
};
$ikKargo  = '<path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/>'
    . '<path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>'
    . '<circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/>';
$ikEtiket = '<path d="M12.6 2.6a2 2 0 0 0-1.4-.6H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.2 8.2a2 2 0 0 0 2.8 0l7.2-7.2a2 2 0 0 0 0-2.8Z"/><circle cx="6.5" cy="6.5" r="1.2"/>';
$ikKart   = '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>';
$ikIade   = '<path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5"/>';

echo '<ul class="urn-guven">'
    . '<li>' . $ik($ikKargo) . '<span>' . e($kargoYazi) . '<i>' . e($teslimat) . '</i></span></li>'
    . '<li>' . $ik($ikEtiket) . '<span>' . e(ut('%100 orijinal ürün', '100% genuine product'))
        . '<i>' . e(ut('Faturalı satış', 'Sold with invoice')) . '</i></span></li>'
    . '<li>' . $ik($ikKart) . '<span>'
        . ($taksit ? ($EN ? $taksit . ' instalments by card' : 'Kredi kartına ' . $taksit . ' taksit')
                   : ut('Güvenli ödeme', 'Secure payment'))
        . '<i>' . ($taksit ? ut('3D Secure ile', 'with 3D Secure') : ut('Havale, kapıda veya kart', 'Transfer, cash on delivery or card'))
        . '</i></span></li>'
    . '<li>' . $ik($ikIade) . '<span>'
        . ($p['no_return'] ? ut('Bu üründe cayma hakkı yok', 'No right of withdrawal for this product')
                           : ut('14 gün içinde iade', 'Returns within 14 days'))
        . '<i>' . ($p['no_return'] ? ut('Yönetmelik madde 15', 'Regulation, article 15')
                                   : ut('Mesafeli Sözleşmeler Yönetmeliği', 'Distance Contracts Regulation'))
        . '</i></span></li>'
    . '</ul>';

echo '</div></div>';   // .urn-bilgi / .urn-ust

// ---------- Sekmeler ----------
$sekmeler = [
    'ozellik' => ut('Ürün Özellikleri', 'Product Details'),
    'yorum'   => ut('Yorumlar', 'Reviews') . ' (' . count($yorumlar) . ')',
    'odeme'   => ut('Ödeme Seçenekleri', 'Payment Options'),
    'teslim'  => ut('Teslimat ve İade', 'Delivery and Returns'),
    'benzer'  => ut('Benzer Ürünler', 'Similar Products'),
];
echo '<div class="urn-sek"><div class="urn-sekbas" role="tablist">';
$ilk = true;
foreach ($sekmeler as $k => $label) {
    echo '<button type="button" role="tab" class="urn-sb' . ($ilk ? ' on' : '') . '" data-sek="' . $k . '" '
        . 'aria-selected="' . ($ilk ? 'true' : 'false') . '" aria-controls="sek-' . $k . '">' . e($label) . '</button>';
    $ilk = false;
}
echo '</div>';

// Özellikler
echo '<section class="urn-si on" id="sek-ozellik" role="tabpanel">';
if (trim($desc) !== '') {
    foreach (preg_split('/\n{2,}/', trim($desc)) ?: [] as $par) {
        echo '<p>' . nl2br(e(trim($par))) . '</p>';
    }
} else {
    echo '<p class="muted">' . e(ut('Bu ürün için henüz açıklama girilmemiş. Bilgi için bize ulaşabilirsiniz: ',
        'No description has been added for this product yet. Call us for details: '))
        . e((string)cfg('company.phone')) . '</p>';
}
$tablo = [];
if ($p['brand'] !== '')   $tablo[ut('Marka', 'Brand')] = $p['brand'];
if ($p['size'] !== '')    $tablo[ut('Hacim / ağırlık', 'Volume / weight')] = $p['size'];
if ($p['sku'] !== '')     $tablo[ut('Stok kodu', 'Item code')] = $p['sku'];
if ($p['barcode'] !== '') $tablo[ut('Barkod', 'Barcode')] = $p['barcode'];
if ($kat !== '')          $tablo[ut('Kategori', 'Category')] = $kat . ($alt !== '' ? ' / ' . $alt : '');
if ($tablo) {
    echo '<table class="urn-tablo"><tbody>';
    foreach ($tablo as $k => $v) echo '<tr><th>' . e($k) . '</th><td>' . e($v) . '</td></tr>';
    echo '</tbody></table>';
}
echo '</section>';

// Yorumlar (yalnızca satın alanlar; bkz. api/lib/yorum.php)
echo '<section class="urn-si" id="sek-yorum" role="tabpanel">';
if ($yorumlar) {
    $adet = array_count_values(array_column($yorumlar, 'stars'));
    echo '<div class="yr-ozet"><div><b>' . number_format($ortalama, 1, $EN ? '.' : ',', '') . '</b>' . yildiz($ortalama)
        . '<div class="muted">' . count($yorumlar) . ' ' . e(ut('doğrulanmış yorum', 'verified reviews')) . '</div></div><div class="yr-dag">';
    for ($i = 5; $i >= 1; $i--) echo '<div>' . $i . ' ★<i style="--y:' . round(($adet[$i] ?? 0) * 100 / count($yorumlar)) . '%"></i><span>' . ($adet[$i] ?? 0) . '</span></div>';
    echo '</div></div>';
    foreach ($yorumlar as $i => $y) {
        if ($i === 10) echo '<details><summary>' . e(ut('Diğer yorumlar', 'More reviews')) . ' (' . (count($yorumlar) - 10) . ')</summary>';
        echo '<article class="yr">' . yildiz((float)$y['stars']) . '<small><b>' . e($y['name']) . '</b> · ' . e(date('d.m.Y', strtotime($y['created'])))
            . ' · ' . e(ut('Bu ürünü satın aldı', 'Bought this product')) . '</small>' . ($y['text'] !== '' ? '<p>' . e($y['text']) . '</p>' : '')
            . ($y['reply'] !== '' ? '<div class="yr-yanit"><b>' . e((string)cfg('company.brand')) . '</b><p>' . e($y['reply']) . '</p></div>' : '') . '</article>';
    }
    if (count($yorumlar) > 10) echo '</details>';
} else {
    echo '<p>' . e(ut('Bu ürün için henüz yorum yok.', 'There are no reviews for this product yet.')) . '</p>';
}
echo '<p style="margin:18px 0 0">' . e(ut('Bu ürünü bizden aldıysanız siparişinizden değerlendirebilirsiniz.', 'If you bought this product from us, you can review it from your order.'))
    . '</p><p style="margin:10px 0 0"><a class="btn amber" href="/siparis-takip/">' . e(ut('Siparişimi bul ve değerlendir', 'Find my order and review')) . '</a></p>'
    . yorum_kurallari($EN) . '</section>';

// Ödeme
echo '<section class="urn-si" id="sek-odeme" role="tabpanel"><ul class="urn-liste">';
if (!empty($card['enabled'])) {
    echo '<li><b>' . e(ut('Kredi / banka kartı', 'Credit / debit card')) . '</b> — '
        . e(ut('ödeme, bankanın 3D Secure sayfasında yapılır. Kart bilgileriniz sitemizde saklanmaz.',
            'payment is made on the bank’s 3D Secure page. Your card details are never stored on our site.'))
        . ($taksit ? ' ' . e($EN ? 'Up to ' . $taksit . ' instalments are available.' : $taksit . ' taksite kadar seçenek sunulur.') : '') . '</li>';
}
if (!empty(cfg('payment.transfer'))) {
    echo '<li><b>' . e(ut('Havale / EFT', 'Bank transfer')) . '</b> — '
        . e(ut('sipariş sonrası IBAN bilgisi gösterilir ve e-posta ile gönderilir.',
            'the IBAN is shown after your order and also sent by e-mail.')) . '</li>';
}
if (!empty(cfg('payment.cod'))) {
    $f = (float)cfg('payment.cod_fee');
    echo '<li><b>' . e(ut('Kapıda ödeme', 'Cash on delivery')) . '</b> — '
        . e(ut('teslimatta nakit veya kart.', 'cash or card on delivery.'))
        . ($f > 0 ? ' ' . ($EN ? 'Cash-on-delivery fee ₺' . money($f) . '.' : 'Kapıda ödeme ücreti ₺' . money($f) . '.') : '') . '</li>';
}
if (!empty(cfg('payment.store'))) {
    echo '<li><b>' . e(ut('Mağazada ödeme', 'Pay in store')) . '</b> — '
        . e(ut('siparişi verip Kepez’deki dükkânımızdan teslim alabilirsiniz.',
            'order online and collect from our shop in Kepez.')) . '</li>';
}
echo '</ul></section>';

// Teslimat ve iade
echo '<section class="urn-si" id="sek-teslim" role="tabpanel"><ul class="urn-liste">';
echo '<li><b>' . e(ut('Kargo', 'Shipping')) . '</b> — '
    . e(trim((string)$sv['carrier']) !== '' ? (string)$sv['carrier'] : 'Yurtiçi Kargo')
    . ($teslimat !== '' ? ' · ' . e($teslimat) : '') . '.</li>';
if ((float)$sv['free_over'] > 0) {
    echo '<li><b>' . e(ut('Ücretsiz kargo', 'Free shipping')) . '</b> — ' . ($EN
        ? 'on orders of ₺' . money((float)$sv['free_over']) . ' and over.'
        : '₺' . money((float)$sv['free_over']) . ' ve üzeri siparişlerde.') . '</li>';
} elseif ((float)$sv['fee'] > 0) {
    echo '<li><b>' . e(ut('Kargo ücreti', 'Shipping fee')) . '</b> — ₺' . money((float)$sv['fee']) . '.</li>';
}
echo '<li><b>' . e(ut('Mağazadan teslim', 'Collect in store')) . '</b> — ' . e((string)cfg('company.address')) . '</li>';
echo '<li><b>' . e(ut('İade', 'Returns')) . '</b> — ' . e($p['no_return']
        ? ut('Bu ürün, niteliği gereği cayma hakkı kapsamı dışındadır (Mesafeli Sözleşmeler Yönetmeliği m.15).',
             'By its nature this product is outside the right of withdrawal (Distance Contracts Regulation, art. 15).')
        : ut('Teslimden itibaren 14 gün içinde, kullanılmamış ve ambalajı bozulmamış ürünlerde cayma hakkınız vardır.',
             'You may withdraw within 14 days of delivery, for unused products in undamaged packaging.'))
    . ' <a href="/yasal/?s=iade">' . e(ut('İade koşulları', 'Return conditions')) . '</a></li>';
echo '</ul></section>';

// Benzer ürünler
echo '<section class="urn-si" id="sek-benzer" role="tabpanel">';
$benzer = array_values(array_filter(acik_urunler(), static fn(array $o): bool => $o['id'] !== $p['id'] && $o['cat']['tr'] === $p['cat']['tr']));
usort($benzer, static fn(array $a, array $b): int => ($b['sub']['tr'] === $p['sub']['tr']) <=> ($a['sub']['tr'] === $p['sub']['tr']));
if ($benzer) {
    echo '<div class="urn-benzer">';
    foreach (array_slice($benzer, 0, 8) as $o) echo urun_karti($o, $EN);
    echo '</div>';
    if (count($benzer) > 8) echo '<p style="margin:16px 0 0"><a href="' . e(kategori_url($katK, '', $EN)) . '">' . e($EN ? 'See all: ' . $kat : $kat . ' ürünlerinin tümü') . '</a></p>';
} else {
    echo '<p class="muted">' . e(ut('Bu kategoride başka ürün yok. ', 'There is no other product in this category. '))
        . '<a href="/#store">' . e(ut('Tüm ürünlere bakın', 'See all products')) . '</a>.</p>';
}
echo '</section></div>';

// ---------- Arama motorları için ürün verisi ----------
$graf = [ld_yol($yol)];
// Google fiyatı olmayan ürünü geçersiz sayar: ürün kaydı fiyat girilince kendiliğinden eklenir.
if ($satilir) {
    $ozellik = [];
    if (preg_match_all('/^\s*[-•]\s*([^:\r\n]{2,60}):\s*([^\r\n]{1,200}?)\s*$/mu', $desc, $m, PREG_SET_ORDER)) {
        foreach (array_slice($m, 0, 25) as $x) if (!preg_match('/belirtilme|doğrulanma|bilinm|not (specified|verified|stated)/iu', $x[2])) $ozellik[] = ['@type' => 'PropertyValue', 'name' => trim($x[1]), 'value' => trim($x[2])];
    }
    $graf[] = array_filter([
        '@type' => 'Product',
        '@id' => site_url(urun_url($p['id']) . '#urun'),
        'name' => $baslik,
        'description' => kisalt($desc, 4000),
        'image' => array_map(static fn($f) => site_url($f), array_values(array_filter($fotolar))),
        'sku' => $p['sku'] ?: $p['id'],
        'gtin' => preg_match('/^(\d{8}|\d{12,14})$/', $p['barcode']) ? $p['barcode'] : null,
        'category' => $alt !== '' ? $kat . ' > ' . $alt : $kat,
        'brand' => $p['brand'] !== '' ? ['@type' => 'Brand', 'name' => $p['brand']] : null,
        'additionalProperty' => $ozellik,
        ...ld_yorumlar($yorumlar),
        'offers' => [
            '@type' => 'Offer',
            'url' => site_url(urun_url($p['id'], $EN)),
            'price' => number_format($pr['final'], 2, '.', ''),
            'priceCurrency' => 'TRY',
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability' => 'https://schema.org/' . ($st === STOCK_OUT ? 'OutOfStock' : 'InStock'),
            'seller' => ['@type' => 'AutoPartsStore', '@id' => site_url('/#magaza'), 'name' => (string)cfg('company.brand')],
            'shippingDetails' => ld_kargo($pr['final'], $p['free_ship']),
            'hasMerchantReturnPolicy' => ld_iade($p['no_return']),
        ],
    ]);
}
echo ld_yaz(['@graph' => $graf]);

// ---------- Sayfa davranışı ----------
echo '<script>' . urun_js($p['id'], $maxQ) . '</script>';

page_foot();
