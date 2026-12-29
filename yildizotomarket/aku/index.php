<?php
// Akü bulucu — marka, model, yıl ve yakıt seçilir; mağazadaki uygun aküler fotoğraf ve fiyatıyla listelenir.
// Araçlar: api/lib/aku-arac.php, hesap ve eşleştirme: api/lib/aku.php.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

page_lang(site_lang());
$EN = page_lang() === 'en';
$t  = static fn(string $tr, string $en): string => $EN ? $en : $tr;
$al = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';

$araclar = aku_araclari();
$yakitlar = ['benzin' => $t('Benzin', 'Petrol'), 'dizel' => $t('Dizel', 'Diesel'), 'lpg' => 'LPG', 'hibrit' => $t('Hibrit', 'Hybrid'), 'elektrik' => $t('Elektrik', 'Electric')];
$motorlar = ['' => $t('Bilmiyorum', 'Not sure'), 's' => '≤ 1.4 L', 'm' => '1.5 – 2.0 L', 'l' => '2.1 – 3.0 L', 'xl' => '3.0 L +'];
$ssler    = ['' => $t('Bilmiyorum', 'Not sure'), 'var' => $t('Var', 'Yes'), 'yok' => $t('Yok', 'No')];

// Seçimler: yalnızca listede bulunan değerler kabul edilir.
$markaK = isset($araclar[$al('marka')]) ? $al('marka') : '';
$marka  = $markaK !== '' ? $araclar[$markaK] : null;
$modelK = $marka && isset($marka['model'][$al('model')]) ? $al('model') : '';
$model  = $modelK !== '' ? $marka['model'][$modelK] : null;
$yil    = $model && (int)$al('yil') >= $model['bas'] && (int)$al('yil') <= $model['son'] ? (int)$al('yil') : 0;
$yakit  = isset($yakitlar[$al('yakit')]) ? $al('yakit') : '';
if ($model && $model['sinif'] === 'ev') $yakit = 'elektrik';
$motor  = isset($motorlar[$al('motor')]) ? $al('motor') : '';
$ss     = isset($ssler[$al('ss')]) ? $al('ss') : '';
$arac   = $model ? $marka['ad'] . ' ' . $model['ad'] . ($yil ? ' ' . $yil : '') : '';

page_head(
    $arac !== '' ? $arac . ' ' . $t('akü', 'battery') : $t('Akü bulucu: aracınıza uygun akü', 'Battery finder for your car'),
    $t('Araç markanızı, modelini ve yılını seçin; aracınıza uygun aküleri fotoğrafı ve fiyatıyla görün.',
       'Choose your car make, model and year to see suitable batteries with photo and price.'),
    false, BULUCU_CSS . '.slc-form .btn{width:100%}.aku-form{grid-template-columns:repeat(3,minmax(0,1fr))}.aku-form .btn{grid-column:1/-1}.aku-f{height:112px}.slc-p i{display:block;font:600 13px/1.4 Manrope,sans-serif;color:var(--muted)}.slc-p i.ver{color:var(--ok)}'
        . '@media(max-width:860px){.aku-form{grid-template-columns:repeat(2,minmax(0,1fr))}}', site_url('/aku/')
);

echo '<h1>' . e($t('Aracınıza uygun aküyü bulun', 'Find the right battery for your car')) . '</h1>'
    . '<p class="lead">' . e($t('Aracınızı seçin, mağazamızdaki uygun aküleri görün.', 'Choose your car to see the suitable batteries in our shop.')) . '</p>';

$mSec = $moSec = $ySec = [];
foreach ($araclar as $k => $v) $mSec[$k] = $v['ad'];
if ($marka) foreach ($marka['model'] as $k => $v) $moSec[$k] = $v['ad'];
if ($model) foreach (range($model['son'], $model['bas']) as $y) $ySec[$y] = $y;

echo '<form class="card slc-form aku-form" method="get" action="/aku/">'
    . bulucu_sec('marka', $t('Marka', 'Make'), $t('Marka seçin', 'Choose make'), $mSec, $markaK, true)
    . bulucu_sec('model', 'Model', $t('Model seçin', 'Choose model'), $moSec, $modelK, true)
    . bulucu_sec('yil', $t('Yıl', 'Year'), $t('Yıl seçin', 'Choose year'), $ySec, $yil ? (string)$yil : '', true)
    . bulucu_sec('yakit', $t('Yakıt', 'Fuel'), $t('Yakıt seçin', 'Choose fuel'), $yakitlar, $yakit, true)
    . bulucu_sec('motor', $t('Motor hacmi', 'Engine size'), '', $motorlar, $motor)
    . bulucu_sec('ss', 'Start-Stop', '', $ssler, $ss)
    . '<button class="btn amber">' . e($t('Aküyü bul', 'Find battery')) . '</button></form>';

/** Bir akü kartı: büyük fiyat eski akü verilince geçerli olandır. */
$kart = static function (array $a) use ($EN, $t): string {
    $p = $a['p'];
    $ad = trim((string)($p['name'][$EN ? 'en' : 'tr'] ?? '')) ?: $p['name']['tr'];
    $fiyat = pricing($p)['final'];
    $d = depozito($p);
    return '<a class="slc-k" href="/urun/?id=' . e(rawurlencode($p['id'])) . ($EN ? '&amp;lang=en' : '') . '">'
        . '<span class="slc-f aku-f"><img src="' . e(kucuk_url($p['img'])) . '" alt="" loading="lazy" decoding="async"></span>'
        . '<span class="slc-b"><b>' . e($ad) . '</b>'
        . '<span>' . $a['ah'] . ' Ah' . ($a['cca'] ? ' · ' . $a['cca'] . ' A' : '') . ($a['efb'] ? ' · EFB' : '') . ($a['agm'] ? ' · AGM' : '') . '</span>'
        . ($a['jis'] ? '<span class="slc-u">' . e($t('Japon tipi kasa: eski akünüz de böyleyse seçin.', 'Japanese type case: choose it only if your old battery is the same.')) . '</span>' : '')
        . (stock_state($p) === STOCK_OUT ? '<span><span class="badge out">' . e($t('Stokta yok', 'Out of stock')) . '</span></span>' : '')
        . '<span class="slc-p">' . ($fiyat > 0 ? '₺' . money($fiyat - $d) : e($t('Fiyat için arayın', 'Call for price')))
        . ($fiyat > 0 && $d > 0 ? '<i class="ver">' . e($t('Eski akünüzü verirseniz', 'With your old battery')) . '</i><i>'
            . e($t('Vermezseniz', 'Without')) . ': +₺' . money($d) . ' ' . e($t('depozito', 'deposit')) . ' (₺' . money($fiyat) . ')</i>' : '')
        . '</span></span></a>';
};
$iletisim = static fn(): string => bulucu_iletisim($arac !== ''
    ? $t('Merhaba, ' . $arac . ($yakit !== '' ? ' (' . $yakitlar[$yakit] . ')' : '') . ' aracım için akü arıyorum.', 'Hello, I am looking for a battery for my ' . $arac . ($yakit !== '' ? ' (' . $yakitlar[$yakit] . ')' : '') . '.')
    : $t('Merhaba, aracım için akü arıyorum: ', 'Hello, I am looking for a battery for my car: '));

if ($model && $yil && ($yakit === 'elektrik' || $yakit === 'hibrit')) {
    echo '<div class="card slc-n"><h2>' . e($arac) . '</h2><p>'
        . e($t('Elektrikli ve hibrit araçlarda 12 V yardımcı akü modele göre değişir. Bize yazın, doğru aküyü birlikte bulalım.', 'On electric and hybrid cars the 12 V auxiliary battery depends on the model. Message us and we will find the right one.'))
        . '</p>' . $iletisim() . '</div>';
} elseif ($model && $yil && $yakit !== '') {
    $ah  = aku_ihtiyac($model['sinif'], $marka['ust'], $yakit, $motor);
    $boy = aku_boy($ah);
    $s   = aku_sonuc(aku_urunleri(load_products()), $ah, in_array($marka['ad'], AKU_JIS_MARKA, true));
    echo '<h2 class="slc-h" id="sonuc">' . e($arac . ' · ' . $yakitlar[$yakit]) . '</h2><div class="flash info">'
        . e($t('Tahmini ihtiyaç: yaklaşık ' . $ah . ' Ah, taban ölçüsü ' . $boy[2] . ' (' . $boy[1] . '). Sipariş vermeden önce eski akünüzle karşılaştırın.',
               'Estimated need: about ' . $ah . ' Ah, base size ' . $boy[2] . ' (' . $boy[1] . '). Compare with your old battery before ordering.')) . '</div>';
    // Start-Stop bilinmiyorsa: 2015 öncesinde az görülür, sonrasında iki liste de gösterilir.
    $goster = $ss === 'var' ? ['ss'] : ($ss === 'yok' || $yil < 2015 ? ['normal'] : ['normal', 'ss']);
    foreach ($goster as $g) {
        if ($g === 'ss') {
            echo '<h3>' . e($t('Start-Stop varsa: EFB akü', 'With Start-Stop: EFB battery')) . '</h3><p class="muted">'
                . e($t('Eski akünüzün üzerinde AGM yazıyorsa EFB takmayın, bize sorun.', 'If your old battery says AGM, do not fit an EFB battery; please ask us.')) . '</p>';
        } elseif (count($goster) > 1) {
            echo '<h3>' . e($t('Start-Stop yoksa', 'Without Start-Stop')) . '</h3>';
        }
        echo $s[$g] ? '<div class="slc-l">' . implode('', array_map($kart, $s[$g])) . '</div>'
            : '<p class="muted">' . e($t('Bu ölçüde sitemizde akü görünmüyor; bize sorun.', 'No battery of this size is listed; please ask us.')) . '</p>';
    }
    echo '<div class="card slc-n"><p><b>' . e($t('Sipariş vermeden önce', 'Before you order')) . '</b></p><p>'
        . e($t('Bu liste araç sınıfına göre tahmindir. Eski akünüzün boyunu, enini, yüksekliğini ve artı (+) kutbunun hangi tarafta olduğunu kontrol edin. Emin değilseniz akünün fotoğrafını bize gönderin.',
               'This list is an estimate based on the type of car. Check the length, width and height of your old battery and which side the plus (+) terminal is on. If you are unsure, send us a photo of it.'))
        . '</p>' . $iletisim() . '</div>';
} elseif ($model && !$yil) {
    echo '<div class="flash info" style="margin-top:22px">' . e($t('Yılı ve yakıtı da seçin.', 'Please choose the year and fuel too.')) . '</div>';
} elseif ($model) {
    echo '<div class="flash info" style="margin-top:22px">' . e($t('Yakıtı da seçin.', 'Please choose the fuel too.')) . '</div>';
} else {
    echo '<div class="card slc-n"><p>' . e($t('Aracınız listede yoksa ya da kamyon, otobüs, traktör için arıyorsanız bize yazın.', 'Car not on the list, or looking for a truck, bus or tractor battery? Message us.')) . '</p>' . $iletisim() . '</div>';
}

// Liste verisi: marka seçilince modeller, model seçilince yıllar sayfa yenilenmeden dolar.
$veri = [];
foreach ($araclar as $mk => $m) foreach ($m['model'] as $k => $v) $veri[$mk][] = [(string)$k, $v['ad'], $v['bas'], $v['son'], (int)($v['sinif'] === 'ev')];
echo '<script>(function(){var D=' . json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';'
    . <<<'JS'
function g(i){return document.getElementById('slc-'+i);}
var ma=g('marka'),mo=g('model'),yi=g('yil'),ya=g('yakit'),mt=g('motor'),ss=g('ss');
function doldur(s,l){while(s.options.length>1)s.remove(1);l.forEach(function(x){s.add(new Option(x[1],x[0]));});s.value='';s.disabled=!l.length;}
function model(){return (D[ma.value]||[]).filter(function(x){return x[0]===mo.value;})[0];}
// Elektrikli modelde yakıt bellidir; elektrikli ve hibritte motor ile Start-Stop sorulmaz.
function yakit(){var m=model(),e=!!m&&!!m[4];for(var i=1;i<ya.options.length;i++)ya.options[i].disabled=e&&ya.options[i].value!=='elektrik';
if(e)ya.value='elektrik';var k=ya.value==='elektrik'||ya.value==='hibrit';mt.disabled=ss.disabled=k;}
function yillar(){var m=model(),l=[];if(m)for(var y=m[3];y>=m[2];y--)l.push([y,y]);doldur(yi,l);if(ya.value==='elektrik')ya.value='';yakit();}
ma.addEventListener('change',function(){doldur(mo,D[ma.value]||[]);yillar();});
mo.addEventListener('change',yillar);ya.addEventListener('change',yakit);
mo.disabled=mo.options.length<2;yi.disabled=yi.options.length<2;yakit();
})();
JS
    . '</script>';

page_foot();
