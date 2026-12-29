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
foreach ($dizin as $m => $_) if (seo_slug($m) === $al('marka')) $marka = $m;
$modelK = $marka !== '' && isset($dizin[$marka][$al('model')]) ? $al('model') : '';
$model  = $modelK !== '' ? $dizin[$marka][$modelK] : null;
$yillar = $model ? silecek_yillari($model) : [];
$baska  = $model && $al('yil') === 'baska';
$yil    = $model && in_array((int)$al('yil'), $yillar, true) ? (int)$al('yil') : 0;
$arac   = $model ? $marka . ' ' . $model['ad'] . ($yil ? ' ' . $yil : '') : '';

// Her modelin kalıcı adresi vardır: /silecek/renault/clio (yıl seçimi aynı sayfaya aittir).
$adres = static fn(string $m, string $k): string => '/silecek/' . seo_slug($m) . '/' . $k;
if (!$model && $al('model') !== '' && !str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '?')) {
    sayfa_yok($t('Araç bulunamadı', 'Car not found'), $t('Bu araç için kayıtlı silecek yok. Silecek bulucudan aracınızı seçebilirsiniz.', 'No wipers are listed for this car. You can choose your car in the wiper finder.'));
}
$sonuc = $model ? silecek_sonuc($model, $yil) : null;
$acik = $t('Araç markanızı, modelini ve yılını seçin; aracınıza uyan ön ve arka cam sileceklerini ölçüsü ve fiyatıyla görün.',
    'Choose your car make, model and year to see the front and rear wiper blades that fit, with size and price.');
if ($model) {
    $tum = silecek_sonuc($model, 0);
    $olcu = [];
    foreach ($tum['on'] + $tum['arka'] as $r) if (($o = silecek_bilgi($r['p'])['olcu']) !== '') $olcu[$o] = 1;
    $olcu = implode(', ', array_slice(array_keys($olcu), 0, 4));
    $f = fiyat_araligi(array_column($tum['on'] + $tum['arka'], 'p'));
    $mAd = $marka . ' ' . $model['ad'];
    $yazi = $yillar ? ' (' . min($yillar) . '–' . max($yillar) . ')' : '';
    $acik = $t($mAd . $yazi . ' için ' . count($tum['on']) . ' ön, ' . count($tum['arka']) . ' arka cam sileceği.'
            . ($olcu !== '' ? ' Ölçüler: ' . $olcu . '.' : '') . ($f ? ' ₺' . money($f[0]) . '’den başlayan fiyatlar.' : '') . ' Yılı seçin, uyan sileceği görün.',
        count($tum['on']) . ' front and ' . count($tum['arka']) . ' rear wiper blades for ' . $mAd . $yazi . '.'
            . ($olcu !== '' ? ' Sizes: ' . $olcu . '.' : '') . ($f ? ' From ₺' . money($f[0]) . '.' : '') . ' Choose the year to see what fits.');
}
page_head(
    $arac !== '' ? $arac . ' ' . $t('silecek ölçüleri ve fiyatları', 'wiper blade sizes and prices') : $t('Silecek bulucu: aracınıza uygun silecek', 'Wiper finder for your car'),
    $acik, false, BULUCU_CSS . URUN_KART_CSS, site_url($model ? $adres($marka, $modelK) : '/silecek/'), ['iki_dil' => true]
);

if ($model) {
    $yol = [[$t('Anasayfa', 'Home'), '/'], [$t('Silecek bulucu', 'Wiper finder'), '/silecek/'], [$marka . ' ' . $model['ad'], $adres($marka, $modelK)]];
    echo yol_cizgisi($yol) . '<h1>' . e($t($marka . ' ' . $model['ad'] . ' silecekleri', 'Wiper blades for ' . $marka . ' ' . $model['ad'])) . '</h1><p class="lead">' . e($acik) . '</p>';
    echo ld_yaz(ld_yol($yol));
} else {
    echo '<h1>' . e($t('Aracınıza uygun sileceği bulun', 'Find the right wipers for your car')) . '</h1><p class="lead">' . e($t('Marka, model ve yılı seçin.', 'Choose make, model and year.')) . '</p>';
}

$mSec = $moSec = $ySec = [];
foreach ($dizin as $m => $_) $mSec[seo_slug($m)] = $m;
if ($marka !== '') foreach ($dizin[$marka] as $k => $v) $moSec[$k] = $v['ad'];
foreach ($yillar as $y) $ySec[$y] = $y;
$baskaYazi = $t('Başka bir yıl', 'Another year');
if ($model) $ySec['baska'] = $baskaYazi;

echo '<form class="card slc-form" method="get" action="/silecek/">'
    . bulucu_sec('marka', $t('Marka', 'Make'), $t('Marka seçin', 'Choose make'), $mSec, $marka !== '' ? seo_slug($marka) : '')
    . bulucu_sec('model', 'Model', $t('Model seçin', 'Choose model'), $moSec, $modelK)
    . bulucu_sec('yil', $t('Yıl', 'Year'), $t('Yıl seçin', 'Choose year'), $ySec, $baska ? 'baska' : ($yil ? (string)$yil : ''))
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
    return '<a class="slc-k" href="' . e(urun_url($p['id'], $EN)) . '">'
        . '<span class="slc-f"><img src="' . e(kucuk_url($p['img'])) . '" alt="' . e($ad) . '" loading="lazy" decoding="async"></span>'
        . '<span class="slc-b"><b>' . e($ad) . '</b>'
        . '<span>' . e(implode(' · ', $ozet)) . '</span>'
        . '<span class="muted">' . e(implode(', ', array_unique($r['etiket'])) . ($r['yil'] ? ' (' . silecek_yil_yaz($r['yil'], $EN) . ')' : '')) . '</span>'
        . ($r['kesin'] ? '' : '<span class="slc-u">' . e($t('Bu yıl için kesin değil: sipariş vermeden bize sorun.', 'Not certain for this year: please ask us before ordering.')) . '</span>')
        . (stock_state($p) === STOCK_OUT ? '<span><span class="badge out">' . e($t('Stokta yok', 'Out of stock')) . '</span></span>' : '')
        . '<span class="slc-p">' . ($fiyat > 0 ? '₺' . money($fiyat) : e($t('Fiyat için arayın', 'Call for price'))) . '</span>'
        . '</span></a>';
};

$iletisim = static fn(): string => bulucu_iletisim($arac !== ''
    ? $t('Merhaba, ' . $arac . ' aracım için silecek arıyorum.', 'Hello, I am looking for wipers for my ' . $arac . '.')
    : $t('Merhaba, aracım için silecek arıyorum: ', 'Hello, I am looking for wipers for my car: '));

if ($model && !$baska) {
    $s = $sonuc;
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

// Bütün araçlar: her model kendi sayfasına bağlanır (seçim yapmadan da gezilebilir).
if (!$model) {
    echo '<div class="card slc-t"><h2>' . e($t('Araç markasına göre silecekler', 'Wipers by car make')) . '</h2>';
    foreach ($dizin as $m => $l) {
        echo '<h3>' . e($m) . '</h3><p>';
        foreach ($l as $k => $v) echo '<a href="' . e($adres($m, (string)$k)) . '">' . e($m . ' ' . $v['ad']) . '</a> ';
        echo '</p>';
    }
    echo '</div>';
} else {
    echo '<div class="card slc-t"><h2>' . e($t('Diğer ' . $marka . ' modelleri', 'Other ' . $marka . ' models')) . '</h2><p>';
    foreach ($dizin[$marka] as $k => $v) if ((string)$k !== $modelK) echo '<a href="' . e($adres($marka, (string)$k)) . '">' . e($marka . ' ' . $v['ad']) . '</a> ';
    echo '<a href="/silecek/">' . e($t('Tüm araçlar', 'All cars')) . '</a></p></div>';
}

// Liste verisi: marka seçilince modeller, model seçilince yıllar sayfa yenilenmeden dolar.
$veri = [];
foreach ($dizin as $m => $l) foreach ($l as $k => $v) $veri[seo_slug($m)][] = [$k, $v['ad'], silecek_yillari($v)];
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
