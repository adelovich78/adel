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
.urn-yol{display:flex;flex-wrap:wrap;align-items:center;gap:7px;font-size:13px;color:var(--muted);margin:0 0 18px}
.urn-yol a{color:var(--muted);text-decoration:none}
.urn-yol a:hover{color:var(--link);text-decoration:underline}
.urn-yol b{color:var(--fg);font-weight:700}
.urn-geri{margin-left:auto;white-space:nowrap}
.urn-ust{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:34px;align-items:start}
.urn-gal{display:flex;gap:12px;align-items:flex-start}
.urn-kucuk{display:flex;flex-direction:column;gap:10px;flex:none}
.urn-k{width:66px;height:66px;padding:5px;border:1px solid var(--line);border-radius:10px;background:var(--img-bg);cursor:pointer}
.urn-k.on{border-color:var(--amber);box-shadow:0 0 0 2px color-mix(in oklab,var(--amber) 35%,transparent)}
.urn-k img{width:100%;height:100%;object-fit:contain;display:block}
.urn-buyuk{position:relative;flex:1;min-width:0;background:var(--img-bg);border:1px solid var(--line);border-radius:16px;padding:18px}
.urn-buyuk img{width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;display:block}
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
.urn-stok{margin:14px 0 0;font-size:13.5px;font-weight:700}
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
.urn-sekbas{display:flex;gap:4px;overflow-x:auto;border-bottom:1px solid var(--line)}
.urn-sb{flex:none;border:0;background:transparent;color:var(--muted);font:700 14.5px Manrope,sans-serif;padding:14px 20px;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px}
.urn-sb:hover{color:var(--fg)}
.urn-sb.on{color:var(--fg);border-bottom-color:var(--amber)}
.urn-si{display:none;padding:22px 0 0;max-width:820px;line-height:1.75}
.urn-si.on{display:block}
.urn-si p{margin:0 0 12px}
.urn-liste{margin:0;padding-left:20px}
.urn-liste li{margin:0 0 10px;line-height:1.7}
.urn-tablo{width:100%;border-collapse:collapse;margin-top:18px;font-size:14px}
.urn-tablo th,.urn-tablo td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--line)}
.urn-tablo th{width:190px;color:var(--muted);font-weight:600}
.urn-benzer{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.urn-bk{display:flex;flex-direction:column;gap:8px;text-decoration:none;color:inherit;border:1px solid var(--line);border-radius:14px;padding:12px;background:var(--card)}
.urn-bk:hover{border-color:var(--amber)}
.urn-bkf{display:block;background:var(--img-bg);border-radius:10px;padding:10px}
.urn-bkf img{width:100%;height:auto;aspect-ratio:1/1;object-fit:contain;display:block}
.urn-bka{font-size:13.5px;font-weight:700;line-height:1.35}
.urn-bkp{font-family:Sora,Manrope,sans-serif;font-weight:800;color:var(--fg)}
@media(max-width:900px){
  .urn-ust{grid-template-columns:1fr;gap:24px}
  .urn-benzer{grid-template-columns:repeat(2,minmax(0,1fr))}
  .urn-bilgi h1{font-size:23px}
  .urn-fiyat b{font-size:29px}
}
@media(max-width:560px){
  .urn-gal{flex-direction:column-reverse}
  .urn-kucuk{flex-direction:row;overflow-x:auto;width:100%}
  .urn-k{width:60px;height:60px;flex:none}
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
    $j = json_encode(['id' => $id, 'max' => $maxQ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return <<<JS
(function(){
  var U = $j;
  var q = document.getElementById('urn-qty');
  var mesaj = document.getElementById('urn-mesaj');

  // Küçük fotoğraflar
  var buyuk = document.getElementById('urn-foto');
  document.querySelectorAll('.urn-k').forEach(function(b){
    b.addEventListener('click', function(){
      document.querySelectorAll('.urn-k').forEach(function(x){ x.classList.remove('on'); });
      b.classList.add('on');
      if (buyuk) buyuk.src = b.getAttribute('data-foto');
    });
  });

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
    mesaj.innerHTML = 'Sepete eklendi (' + yeni + ' adet). <a href="/siparis/">Siparişi tamamla</a> &nbsp;·&nbsp; <a href="/#store">Alışverişe devam et</a>';
    if (yeni === simdi && n > 0) mesaj.textContent = 'Bu üründen en fazla ' + U.max + ' adet alabilirsiniz.';
  });
})();
JS;
}

// Adres iki biçimde gelebilir: /urun/?id=xxx (her sunucuda çalışır) ve
// .htaccess kuralıyla /urun/xxx. Kanonik adres olarak ilkini kullanıyoruz,
// böylece mod_rewrite kapalı olsa bile ürün sayfaları açılır.
$id = trim((string)($_GET['id'] ?? ''));
if ($id === '') {
    $pi = trim((string)($_SERVER['PATH_INFO'] ?? ''), '/');
    if ($pi !== '') $id = rawurldecode($pi);
}
$p  = $id !== '' ? product_get($id) : null;

if (!$p || !$p['active']) {
    http_response_code(404);
    page_head('Ürün bulunamadı', '', true);
    echo '<div class="card" style="max-width:560px"><h1>Ürün bulunamadı</h1>'
        . '<p class="muted">Aradığınız ürün kaldırılmış veya adresi değişmiş olabilir.</p>'
        . '<p><a class="btn amber" href="/#store">Mağazaya dön</a></p></div>';
    page_foot();
    exit;
}

$pr    = pricing($p);
$st    = stock_state($p);
$maxQ  = max_qty($p);
$sv    = cfg('shipping');
$card  = cfg('card');
$store = cfg('store');
$ad    = trim($p['name']['tr']) !== '' ? $p['name']['tr'] : $p['name']['en'];
$desc  = trim($p['desc']['tr']) !== '' ? $p['desc']['tr'] : $p['desc']['en'];

// Galeri: ana fotoğraf her zaman ilk sırada, sonra ek fotoğraflar.
$fotolar = array_values(array_unique(array_filter(array_merge([$p['img']], $p['gallery']))));
if (!$fotolar) $fotolar = [''];

// "…TL'den başlayan taksitlerle" yalnızca kart ödemesi açık ve taksit varsa.
$taksit = 0;
if (!empty($card['enabled']) && (int)$card['max_installment'] > 1 && $pr['final'] > 0) {
    $taksit = (int)$card['max_installment'];
}

$ozet = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($desc)) ?? ''), 0, 155);
page_head($ad, $ozet !== '' ? $ozet : ($ad . ' — ' . (string)cfg('company.brand')), false, urun_css(),
    site_url('/urun/?id=' . rawurlencode($p['id'])));

// ---------- Yol çizgisi (breadcrumb) ----------
echo '<nav class="urn-yol" aria-label="Sayfa yolu"><a href="/">Anasayfa</a>';
if ($p['cat']['tr'] !== '') echo '<span>/</span><a href="/#store">' . e($p['cat']['tr']) . '</a>';
if ($p['sub']['tr'] !== '') echo '<span>/</span><span>' . e($p['sub']['tr']) . '</span>';
echo '<span>/</span><b>' . e($ad) . '</b>'
    . '<a class="urn-geri" href="/#store">&lt; Mağazaya dön</a></nav>';

// ---------- Üst blok: galeri + bilgiler ----------
echo '<div class="urn-ust">';

// Galeri
echo '<div class="urn-gal">';
if (count($fotolar) > 1) {
    echo '<div class="urn-kucuk">';
    foreach ($fotolar as $i => $f) {
        echo '<button type="button" class="urn-k' . ($i === 0 ? ' on' : '') . '" data-foto="' . e($f) . '" '
            . 'aria-label="' . e($ad) . ' — fotoğraf ' . ($i + 1) . '">'
            . '<img src="' . e($f) . '" alt="" loading="lazy" decoding="async"></button>';
    }
    echo '</div>';
}
echo '<div class="urn-buyuk"><img id="urn-foto" src="' . e($fotolar[0]) . '" alt="' . e($ad) . '" width="900" height="900">';
if ($pr['on_sale']) echo '<span class="urn-rozet">%' . (int)$pr['pct'] . ' indirim</span>';
if ($st === STOCK_OUT) echo '<span class="urn-rozet yok">Stokta yok</span>';
echo '</div></div>';

// Bilgiler
echo '<div class="urn-bilgi"><h1>' . e($ad) . '</h1><p class="urn-kod">';
$kod = [];
if ($p['brand'] !== '') $kod[] = 'Marka: <b>' . e($p['brand']) . '</b>';
if ($p['sku'] !== '')   $kod[] = 'Stok kodu: <b>' . e($p['sku']) . '</b>';
if ($p['size'] !== '')  $kod[] = e($p['size']);
echo implode(' &nbsp;·&nbsp; ', $kod) . '</p>';

echo '<p class="urn-fiyat">';
if ($pr['on_sale']) echo '<s>₺' . money($pr['base']) . '</s> ';
echo '<b>₺' . money($pr['final']) . '</b></p>';
if ($pr['on_sale']) echo '<p class="urn-kazanc">Bu üründe ₺' . money($pr['save']) . ' kazanıyorsunuz.</p>';
if ($taksit) echo '<p class="urn-taksit">₺' . money(round($pr['final'] / $taksit, 2)) . '’den başlayan taksitlerle (' . $taksit . ' taksite kadar)</p>';

// Stok durumu
if ($st === STOCK_OUT) echo '<p class="urn-stok yok">Şu anda stokta yok</p>';
elseif ($st === STOCK_LOW) echo '<p class="urn-stok az">Son ' . (int)$p['stock'] . ' adet</p>';
else echo '<p class="urn-stok var">Stokta var</p>';

// Adet + sepete ekle
if ($st !== STOCK_OUT) {
    echo '<div class="urn-al">'
        . '<div class="urn-adet"><button type="button" id="urn-eksi" aria-label="Adedi azalt">−</button>'
        . '<input id="urn-qty" type="number" inputmode="numeric" value="1" min="1" max="' . $maxQ . '" aria-label="Adet">'
        . '<button type="button" id="urn-arti" aria-label="Adedi artır">+</button></div>'
        . '<button type="button" class="urn-ekle" id="urn-ekle">Sepete Ekle</button>'
        . '</div><p class="urn-mesaj" id="urn-mesaj" role="status"></p>';
} else {
    echo '<p><a class="btn ghost" href="/#store">Benzer ürünlere bak</a></p>';
}

// Güven şeridi
$kargoYazi = (float)$sv['free_over'] > 0
    ? 'Kargo bedava: ₺' . money((float)$sv['free_over']) . ' üzeri'
    : 'Hızlı ve güvenli teslimat';
$teslimat = trim((string)$sv['eta']) !== '' ? (string)$sv['eta'] : 'Kargo ile gönderim';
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
    . '<li>' . $ik($ikEtiket) . '<span>%100 orijinal ürün<i>Faturalı satış</i></span></li>'
    . '<li>' . $ik($ikKart) . '<span>' . ($taksit ? 'Kredi kartına ' . $taksit . ' taksit' : 'Güvenli ödeme') . '<i>' . ($taksit ? '3D Secure ile' : 'Havale, kapıda veya kart') . '</i></span></li>'
    . '<li>' . $ik($ikIade) . '<span>' . ($p['no_return'] ? 'Bu üründe cayma hakkı yok' : '14 gün içinde iade') . '<i>' . ($p['no_return'] ? 'Yönetmelik madde 15' : 'Mesafeli Sözleşmeler Yönetmeliği') . '</i></span></li>'
    . '</ul>';

echo '</div></div>';   // .urn-bilgi / .urn-ust

// ---------- Sekmeler ----------
$sekmeler = [
    'ozellik' => 'Ürün Özellikleri',
    'odeme'   => 'Ödeme Seçenekleri',
    'teslim'  => 'Teslimat ve İade',
    'benzer'  => 'Benzer Ürünler',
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
    echo '<p class="muted">Bu ürün için henüz açıklama girilmemiş. Bilgi için bize ulaşabilirsiniz: '
        . e((string)cfg('company.phone')) . '</p>';
}
$tablo = [];
if ($p['brand'] !== '')   $tablo['Marka'] = $p['brand'];
if ($p['size'] !== '')    $tablo['Hacim / ağırlık'] = $p['size'];
if ($p['sku'] !== '')     $tablo['Stok kodu'] = $p['sku'];
if ($p['barcode'] !== '') $tablo['Barkod'] = $p['barcode'];
if ($p['cat']['tr'] !== '') $tablo['Kategori'] = $p['cat']['tr'] . ($p['sub']['tr'] !== '' ? ' / ' . $p['sub']['tr'] : '');
if ($tablo) {
    echo '<table class="urn-tablo"><tbody>';
    foreach ($tablo as $k => $v) echo '<tr><th>' . e($k) . '</th><td>' . e($v) . '</td></tr>';
    echo '</tbody></table>';
}
echo '</section>';

// Ödeme
echo '<section class="urn-si" id="sek-odeme" role="tabpanel"><ul class="urn-liste">';
if (!empty($card['enabled'])) {
    echo '<li><b>Kredi / banka kartı</b> — ödeme, bankanın 3D Secure sayfasında yapılır. '
        . 'Kart bilgileriniz sitemizde saklanmaz.' . ($taksit ? ' ' . $taksit . ' taksite kadar seçenek sunulur.' : '') . '</li>';
}
if (!empty(cfg('payment.transfer'))) {
    echo '<li><b>Havale / EFT</b> — sipariş sonrası IBAN bilgisi gösterilir ve e-posta ile gönderilir.</li>';
}
if (!empty(cfg('payment.cod'))) {
    $f = (float)cfg('payment.cod_fee');
    echo '<li><b>Kapıda ödeme</b> — teslimatta nakit veya kart.' . ($f > 0 ? ' Kapıda ödeme ücreti ₺' . money($f) . '.' : '') . '</li>';
}
if (!empty(cfg('payment.store'))) {
    echo '<li><b>Mağazada ödeme</b> — siparişi verip Kepez’deki dükkânımızdan teslim alabilirsiniz.</li>';
}
echo '</ul></section>';

// Teslimat ve iade
echo '<section class="urn-si" id="sek-teslim" role="tabpanel"><ul class="urn-liste">';
echo '<li><b>Kargo</b> — ' . e(trim((string)$sv['carrier']) !== '' ? (string)$sv['carrier'] : 'Yurtiçi Kargo')
    . ($teslimat !== '' ? ' · ' . e($teslimat) : '') . '.</li>';
if ((float)$sv['free_over'] > 0) echo '<li><b>Ücretsiz kargo</b> — ₺' . money((float)$sv['free_over']) . ' ve üzeri siparişlerde.</li>';
elseif ((float)$sv['fee'] > 0)   echo '<li><b>Kargo ücreti</b> — ₺' . money((float)$sv['fee']) . '.</li>';
echo '<li><b>Mağazadan teslim</b> — ' . e((string)cfg('company.address')) . '</li>';
echo '<li><b>İade</b> — ' . ($p['no_return']
        ? 'Bu ürün, niteliği gereği cayma hakkı kapsamı dışındadır (Mesafeli Sözleşmeler Yönetmeliği m.15).'
        : 'Teslimden itibaren 14 gün içinde, kullanılmamış ve ambalajı bozulmamış ürünlerde cayma hakkınız vardır.')
    . ' <a href="/yasal/?s=iade">İade koşulları</a></li>';
echo '</ul></section>';

// Benzer ürünler
echo '<section class="urn-si" id="sek-benzer" role="tabpanel">';
$benzer = [];
foreach (load_products() as $o) {
    if ($o['id'] === $p['id'] || !$o['active']) continue;
    if ($o['cat']['tr'] !== $p['cat']['tr']) continue;
    if (stock_state($o) === STOCK_OUT && !empty($store['hide_out_of_stock'])) continue;
    $benzer[] = $o;
    if (count($benzer) >= 8) break;
}
if ($benzer) {
    echo '<div class="urn-benzer">';
    foreach ($benzer as $o) {
        $op = pricing($o);
        echo '<a class="urn-bk" href="/urun/?id=' . e(rawurlencode($o['id'])) . '">'
            . '<span class="urn-bkf"><img src="' . e($o['img']) . '" alt="" loading="lazy" decoding="async"></span>'
            . '<span class="urn-bka">' . e($o['name']['tr'] ?: $o['name']['en']) . '</span>'
            . '<span class="urn-bkp">₺' . money($op['final']) . '</span></a>';
    }
    echo '</div>';
} else {
    echo '<p class="muted">Bu kategoride başka ürün yok. <a href="/#store">Tüm ürünlere bakın</a>.</p>';
}
echo '</section></div>';

// ---------- Arama motorları için ürün verisi ----------
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $ad,
    'image' => array_map(fn($f) => site_url($f), $fotolar),
    'sku' => $p['sku'] ?: $p['id'],
    'offers' => [
        '@type' => 'Offer',
        'price' => number_format($pr['final'], 2, '.', ''),
        'priceCurrency' => 'TRY',
        'availability' => $st === STOCK_OUT ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
        'url' => site_url('/urun/?id=' . rawurlencode($p['id'])),
    ],
];
if (trim($desc) !== '') $ld['description'] = mb_substr(trim($desc), 0, 600);
if ($p['brand'] !== '') $ld['brand'] = ['@type' => 'Brand', 'name' => $p['brand']];
if ($p['barcode'] !== '') $ld['gtin'] = $p['barcode'];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';

// ---------- Sayfa davranışı ----------
echo '<script>' . urun_js($p['id'], $maxQ) . '</script>';

page_foot();
