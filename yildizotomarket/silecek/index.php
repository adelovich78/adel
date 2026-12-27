<?php
// Silecek bulucu — marka, model ve yıl seçilir; araca uyan ön ve arka silecekler listelenir.
// Araç bilgisi ürün açıklamalarından okunur (api/lib/silecek.php).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

page_lang(site_lang());
$EN = page_lang() === 'en';
$t  = static fn(string $tr, string $en): string => $EN ? $en : $tr;

$dizin = silecek_dizini(load_products());
$al    = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';

// Seçimler: yalnızca listede bulunan değerler kabul edilir.
$marka = '';
foreach ($dizin as $m => $_) if (slugify($m) === $al('marka')) $marka = $m;
$modelK = $marka !== '' && isset($dizin[$marka][$al('model')]) ? $al('model') : '';
$model  = $modelK !== '' ? $dizin[$marka][$modelK] : null;
$yillar = $model ? silecek_yillari($model) : [];
$baska  = $model && $al('yil') === 'baska';
$yil    = $model && in_array((int)$al('yil'), $yillar, true) ? (int)$al('yil') : 0;
$arac   = $model ? $marka . ' ' . $model['ad'] . ($yil ? ' ' . $yil : '') : '';

$css = <<<'CSS'
.slc-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr)) auto;gap:14px;align-items:end}
.slc-form select{height:50px}
.slc-form .btn{height:50px;white-space:nowrap}
.slc-h{margin:30px 0 14px}
.slc-l{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.slc-k{display:flex;gap:16px;border:1px solid var(--line);border-radius:16px;padding:16px;background:var(--card);box-shadow:var(--shadow);color:inherit;text-decoration:none}
.slc-k:hover,.slc-k:focus-visible{border-color:var(--amber);outline:none}
.slc-f{flex:none;width:112px;height:140px;background:var(--img-bg);border-radius:12px;padding:8px}
.slc-f img{width:100%;height:100%;object-fit:contain;display:block}
.slc-b{min-width:0;display:flex;flex-direction:column;gap:6px;font-size:14px;line-height:1.45}
.slc-b b{font:700 15.5px/1.35 Sora,Manrope,sans-serif}
.slc-b .muted{font-size:13.5px}
.slc-p{margin-top:auto;font:800 20px Sora,Manrope,sans-serif}
.slc-u{font-size:13px;font-weight:700;color:var(--bd-sale-fg);background:var(--bd-sale-bg);border-radius:9px;padding:6px 10px}
.slc-n{margin-top:22px}
.slc-n p:last-child{margin:0}
.slc-d{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
@media(max-width:860px){.slc-form{grid-template-columns:1fr}.slc-l{grid-template-columns:1fr}}
@media(max-width:420px){.slc-f{width:88px;height:116px}.slc-k{padding:13px;gap:13px}}
CSS;

page_head(
    $arac !== '' ? $arac . ' ' . $t('silecek', 'wiper blades') : $t('Silecek bulucu: aracınıza uygun silecek', 'Wiper finder for your car'),
    $t('Araç markanızı, modelini ve yılını seçin; aracınıza uyan ön ve arka cam sileceklerini ölçüsü ve fiyatıyla görün.',
       'Choose your car make, model and year to see the front and rear wiper blades that fit, with size and price.'),
    false, $css, site_url('/silecek/')
);

echo '<h1>' . e($t('Aracınıza uygun sileceği bulun', 'Find the right wipers for your car')) . '</h1>'
    . '<p class="lead">' . e($t('Marka, model ve yılı seçin.', 'Choose make, model and year.')) . '</p>';

$sec = static function (string $ad, string $etiket, string $bos, array $sec, string $deger): string {
    $o = '<option value="">' . e($bos) . '</option>';
    foreach ($sec as $k => $v) $o .= '<option value="' . e($k) . '"' . ((string)$k === $deger ? ' selected' : '') . '>' . e($v) . '</option>';
    return '<div><label for="slc-' . $ad . '">' . e($etiket) . '</label><select id="slc-' . $ad . '" name="' . $ad . '">' . $o . '</select></div>';
};
$mSec = $moSec = $ySec = [];
foreach ($dizin as $m => $_) $mSec[slugify($m)] = $m;
if ($marka !== '') foreach ($dizin[$marka] as $k => $v) $moSec[$k] = $v['ad'];
foreach ($yillar as $y) $ySec[$y] = $y;
$baskaYazi = $t('Başka bir yıl', 'Another year');
if ($model) $ySec['baska'] = $baskaYazi;

echo '<form class="card slc-form" method="get" action="/silecek/">'
    . $sec('marka', $t('Marka', 'Make'), $t('Marka seçin', 'Choose make'), $mSec, $marka !== '' ? slugify($marka) : '')
    . $sec('model', 'Model', $t('Model seçin', 'Choose model'), $moSec, $modelK)
    . $sec('yil', $t('Yıl', 'Year'), $t('Yıl seçin', 'Choose year'), $ySec, $baska ? 'baska' : ($yil ? (string)$yil : ''))
    . '<button class="btn amber">' . e($t('Sileceği bul', 'Find wipers')) . '</button></form>';

/** Bir silecek kartı. */
$kart = static function (array $r) use ($EN, $t): string {
    $p = $r['p'];
    $b = silecek_bilgi($p);
    $ad = trim((string)($p['name'][$EN ? 'en' : 'tr'] ?? '')) ?: $p['name']['tr'];
    $fiyat = pricing($p)['final'];
    $ozet = array_filter([
        $b['olcu'] !== '' ? $t('Ölçü', 'Size') . ': ' . $b['olcu'] : '',
        $b['kol'] !== '' ? $t('Kol bağlantısı', 'Arm fitting') . ': ' . $b['kol'] : '',
    ]);
    return '<a class="slc-k" href="/urun/?id=' . e(rawurlencode($p['id'])) . ($EN ? '&amp;lang=en' : '') . '">'
        . '<span class="slc-f"><img src="' . e($p['img']) . '" alt="" loading="lazy" decoding="async"></span>'
        . '<span class="slc-b"><b>' . e($ad) . '</b>'
        . '<span>' . e(implode(' · ', $ozet)) . '</span>'
        . '<span class="muted">' . e(implode(', ', array_unique($r['etiket'])) . ($r['yil'] ? ' (' . silecek_yil_yaz($r['yil'], $EN) . ')' : '')) . '</span>'
        . ($r['kesin'] ? '' : '<span class="slc-u">' . e($t('Bu yıl için kesin değil: sipariş vermeden bize sorun.', 'Not certain for this year: please ask us before ordering.')) . '</span>')
        . (stock_state($p) === STOCK_OUT ? '<span><span class="badge out">' . e($t('Stokta yok', 'Out of stock')) . '</span></span>' : '')
        . '<span class="slc-p">' . ($fiyat > 0 ? '₺' . money($fiyat) : e($t('Fiyat için arayın', 'Call for price'))) . '</span>'
        . '</span></a>';
};

/** Telefon ve WhatsApp düğmeleri; mesaja seçilen araç yazılır. */
$iletisim = static function () use ($arac, $t): string {
    $c = cfg('company');
    $wa = preg_replace('/\D/', '', (string)($c['whatsapp'] ?? ''));
    $tel = trim((string)($c['phone'] ?? ''));
    $msj = $arac !== ''
        ? $t('Merhaba, ' . $arac . ' aracım için silecek arıyorum.', 'Hello, I am looking for wipers for my ' . $arac . '.')
        : $t('Merhaba, aracım için silecek arıyorum: ', 'Hello, I am looking for wipers for my car: ');
    return '<div class="slc-d">'
        . ($wa !== '' ? '<a class="btn sm" href="https://wa.me/' . e($wa) . '?text=' . e(rawurlencode($msj)) . '" target="_blank" rel="noopener">WhatsApp</a>' : '')
        . ($tel !== '' ? '<a class="btn ghost sm" href="tel:' . e(preg_replace('/\s+/', '', $tel)) . '">' . e($tel) . '</a>' : '')
        . '</div>';
};

if ($model && !$baska) {
    $s = silecek_sonuc($model, $yil);
    echo '<h2 class="slc-h" id="sonuc">' . e($arac) . '</h2>';
    if (!$yil && $yillar) echo '<div class="flash info">' . e($t('Yılı da seçin: aynı modelin silecekleri yıllara göre değişir.', 'Please choose the year too: sizes change between model years.')) . '</div>';
    foreach (['on' => $t('Ön cam silecekleri', 'Front wipers'), 'arka' => $t('Arka cam sileceği', 'Rear wiper')] as $yer => $baslik) {
        if (!$s[$yer]) {
            echo '<p class="muted">' . e($yer === 'on'
                ? $t('Bu araç için sitemizde ön silecek görünmüyor; bize sorun.', 'No front wipers listed for this car; please ask us.')
                : $t('Bu araç için sitemizde arka silecek görünmüyor.', 'No rear wiper listed for this car.')) . '</p>';
            continue;
        }
        echo '<h3>' . e($baslik) . '</h3>';
        if ($yil && count($s[$yer]) > 1) {
            echo '<p class="muted">' . e($yer === 'on'
                ? $t('Birden fazla seçenek var. Kasa tipine ve sileceğin kola takıldığı yere (kol bağlantısı) bakın; fotoğraflarla karşılaştırın.', 'There is more than one option. Check the body type and how the blade clips onto the arm, and compare with the photos.')
                : $t('Birden fazla seçenek var. Kasa tipine ve mevcut sileceğinizin boyuna bakın.', 'There is more than one option. Check the body type and the length of your current blade.')) . '</p>';
        }
        echo '<div class="slc-l">' . implode('', array_map($kart, $s[$yer])) . '</div>';
    }
    echo '<div class="card slc-n"><p><b>' . e($t('Sipariş vermeden önce', 'Before you order')) . '</b></p><p>'
        . e($t('Mevcut sileceğinizin boyunu ölçüp yukarıdaki ölçüyle karşılaştırın. Emin değilseniz bize yazın.', 'Measure your current blades and compare them with the size above. If you are unsure, message us.'))
        . '</p>' . $iletisim() . '</div>';
} elseif ($baska) {
    echo '<div class="card slc-n"><h2>' . e($arac) . '</h2><p>'
        . e($t('Bu yıl için sitede kayıtlı silecek yok. Aracınızın yılını yazın, uygun sileceği birlikte bulalım.', 'We have no wipers listed for that year. Send us your model year and we will find the right ones.'))
        . '</p>' . $iletisim() . '</div>';
} else {
    echo '<div class="card slc-n"><p>' . e($t('Aracınız listede yoksa bize yazın.', 'Car not on the list? Message us.')) . '</p>' . $iletisim() . '</div>';
}

// Liste verisi: marka seçilince modeller, model seçilince yıllar sayfa yenilenmeden dolar.
$veri = [];
foreach ($dizin as $m => $l) foreach ($l as $k => $v) $veri[slugify($m)][] = [$k, $v['ad'], silecek_yillari($v)];
echo '<script>(function(){var D=' . json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
    . ',B=' . json_encode($baskaYazi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';'
    . <<<'JS'
var ma=document.getElementById('slc-marka'),mo=document.getElementById('slc-model'),yi=document.getElementById('slc-yil');
function doldur(s,l){while(s.options.length>1)s.remove(1);l.forEach(function(x){s.add(new Option(x[1],x[0]));});s.value='';s.disabled=!l.length;}
function model(){return (D[ma.value]||[]).filter(function(x){return x[0]===mo.value;})[0];}
function yillar(){var m=model();doldur(yi,m?m[2].map(function(y){return [y,y];}).concat([['baska',B]]):[]);}
ma.addEventListener('change',function(){doldur(mo,D[ma.value]||[]);yillar();});
mo.addEventListener('change',yillar);
// Yıl seçilince sonuç kendiliğinden açılır.
yi.addEventListener('change',function(){if(yi.value)yi.form.submit();});
mo.disabled=mo.options.length<2;yi.disabled=yi.options.length<2;
})();
JS
    . '</script>';

page_foot();
