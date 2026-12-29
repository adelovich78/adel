<?php
// Kategori, alt kategori ve marka sayfaları: /kategori/aku · /kategori/aku/binek-aku · /marka/castrol
// Liste, metin ve fiyatlar katalogdan gelir; yeni kategori ya da marka kendiliğinden sayfa olur.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

page_lang(site_lang());
$EN = page_lang() === 'en';
$t  = static fn(string $tr, string $en): string => $EN ? $en : $tr;
$al = static fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';

$dizin = kategori_dizini();
$markalar = marka_dizini();
$k = $al('k'); $a = $al('a'); $m = $al('m');
$dil = static fn(array $x): string => $EN ? $x['en'] : $x['tr'];
$ana = [$t('Anasayfa', 'Home'), '/'];
$kok = [$t('Kategoriler', 'Categories'), '/kategori/' . ($EN ? '?lang=en' : '')];
$yok = static fn() => sayfa_yok($t('Sayfa bulunamadı', 'Page not found'), $t('Bu kategori ya da marka artık yok.', 'This category or brand no longer exists.'));
$css = URUN_KART_CSS . <<<'CSS'
.kt-c{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 20px}
.kt-c a{border:1px solid var(--line);border-radius:99px;padding:8px 14px;font-size:14px;font-weight:700;text-decoration:none;color:var(--fg);background:var(--card)}
.kt-c a:hover{border-color:var(--amber)}
.kt-c a.on{background:var(--amber);border-color:var(--amber);color:#1b1300}
.kt-c i{font-style:normal;font-weight:600;opacity:.7}
.kt-l{margin:0 0 26px}
CSS;

$cip = static fn(string $ad, string $url, int $n, bool $on = false): string =>
    '<a href="' . e($url) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . e($ad) . ' <i>' . $n . '</i></a>';

// ---------- Bütün kategoriler ve markalar ----------
if ($k === '' && $m === '') {
    $yol = [$ana, $kok];
    page_head($t('Kategoriler ve markalar', 'Categories and brands'),
        $t('Oto elektrik, akü, ampul, silecek, motor yağı ve bakım ürünleri: ', 'Car electrics, batteries, bulbs, wipers, engine oil and care products: ')
            . count(acik_urunler()) . $t(' ürün, ', ' products, ') . count($dizin) . $t(' kategori.', ' categories.'),
        false, $css, site_url('/kategori/'), ['iki_dil' => true]);
    echo yol_cizgisi($yol) . '<h1>' . e($t('Kategoriler', 'Categories')) . '</h1><div class="kt-c">';
    foreach ($dizin as $x => $c) echo $cip($dil($c), kategori_url($x, '', $EN), count($c['urun']));
    echo '</div><h2>' . e($t('Markalar', 'Brands')) . '</h2><div class="kt-c">';
    foreach ($markalar as $x => $b) echo $cip($b['ad'], marka_url($x, $EN), count($b['urun']));
    echo '</div><h2>' . e($t('Araca göre arama', 'Search by car')) . '</h2><div class="kt-c"><a href="/silecek/">' . e($t('Silecek bulucu', 'Wiper finder'))
        . '</a><a href="/aku/">' . e($t('Akü bulucu', 'Battery finder')) . '</a></div>';
    echo ld_yaz(ld_yol($yol));
    page_foot();
    exit;
}

// ---------- Tek kategori, alt kategori ya da marka ----------
$cipler = '';
if ($m !== '') {
    if (!isset($markalar[$m])) $yok();
    $ad = $markalar[$m]['ad'];
    $urunler = $markalar[$m]['urun'];
    $url = marka_url($m);
    $yol = [$ana, $kok, [$ad, marka_url($m, $EN)]];
    $h1 = $t($ad . ' ürünleri', $ad . ' products');
    // Markanın bulunduğu kategoriler
    $say = [];
    foreach ($urunler as $p) $say[seo_slug($p['cat']['tr'])] = ($say[seo_slug($p['cat']['tr'])] ?? 0) + 1;
    arsort($say);
    $katlar = array_map(static fn($x) => $dil($dizin[$x]), array_keys(array_intersect_key($say, $dizin)));
    $metin = $t($ad . ' markasının mağazamızdaki ürünleri: ', $ad . ' products in our shop: ') . implode(', ', $katlar) . '.';
    foreach (array_keys(array_intersect_key($say, $dizin)) as $x) $cipler .= $cip($dil($dizin[$x]), kategori_url((string)$x, '', $EN), count($dizin[$x]['urun']));
} else {
    if (!isset($dizin[$k])) $yok();
    $c = $dizin[$k];
    if ($a !== '' && !isset($c['alt'][$a])) $yok();
    $ad = $a !== '' ? $dil($c['alt'][$a]) : $dil($c);
    $urunler = $a !== '' ? $c['alt'][$a]['urun'] : $c['urun'];
    $url = kategori_url($k, $a);
    $yol = [$ana, $kok, [$dil($c), kategori_url($k, '', $EN)]];
    if ($a !== '') $yol[] = [$ad, kategori_url($k, $a, $EN)];
    $h1 = $ad;
    $metin = KATEGORI_METNI[$k][(int)$EN] ?? '';
    if ($c['alt']) {
        $cipler = $cip($t('Tümü', 'All'), kategori_url($k, '', $EN), count($c['urun']), $a === '');
        foreach ($c['alt'] as $x => $s) $cipler .= $cip($dil($s), kategori_url($k, (string)$x, $EN), count($s['urun']), $a === (string)$x);
    }
}

// Sayfanın özeti: ürün sayısı, markalar ve fiyat aralığı katalogdan hesaplanır.
$n = count($urunler);
$ms = array_count_values(array_filter(array_map(static fn($p) => $markalar[seo_slug($p['brand'])]['ad'] ?? $p['brand'], $urunler)));
arsort($ms);
$mAd = $m === '' ? implode(', ', array_slice(array_keys($ms), 0, 5)) : '';
$f = fiyat_araligi($urunler);
$fiyat = $f ? ($f[0] === $f[1] ? '₺' . money($f[0]) : '₺' . money($f[0]) . ' – ₺' . money($f[1])) : '';
$ozet = $t($n . ' ürün' . ($mAd !== '' ? ' · Markalar: ' . $mAd : '') . ($fiyat !== '' ? ' · ' . $fiyat : ''),
    $n . ' products' . ($mAd !== '' ? ' · Brands: ' . $mAd : '') . ($fiyat !== '' ? ' · ' . $fiyat : ''));
$sinir = (float)cfg('shipping.free_over', 0);
$kargo = $t('Türkiye geneline ' . cfg('shipping.carrier') . ' ile gönderim' . ($sinir > 0 ? ' (₺' . money($sinir) . ' üzeri ücretsiz)' : '') . ' ya da Kepez / Antalya’daki dükkânımızdan teslim.',
    'Delivery across Türkiye with ' . cfg('shipping.carrier') . ($sinir > 0 ? ' (free over ₺' . money($sinir) . ')' : '') . ' or pick-up at our shop in Kepez / Antalya.');

page_head($t($m !== '' ? $ad . ' ürünleri ve fiyatları' : $ad . ' çeşitleri ve fiyatları', $m !== '' ? $ad . ' products and prices' : $ad . ' – range and prices'),
    kisalt($h1 . ': ' . $ozet . '. ' . $kargo, 165), false, $css, site_url($url),
    ['iki_dil' => true, 'resim' => $urunler[0]['img'] ?: '/icon-512.png']);

echo yol_cizgisi($yol) . '<h1>' . e($h1) . '</h1>'
    . ($metin !== '' ? '<p class="lead">' . e($metin) . '</p>' : '')
    . '<p class="muted kt-l"><b>' . e($ozet) . '</b><br>' . e($kargo) . '</p>';
if ($cipler !== '') echo '<div class="kt-c">' . $cipler . '</div>';
if ($k === 'aku') echo '<p><a class="btn amber" href="/aku/">' . e($t('Aracına uygun aküyü bul', 'Find the battery for your car')) . '</a></p>';
if ($k === 'silecek-supurgesi') echo '<p><a class="btn amber" href="/silecek/">' . e($t('Aracına uygun sileceği bul', 'Find the wipers for your car')) . '</a></p>';

// Fiyatı olan ürünler önce gelir.
usort($urunler, static fn(array $x, array $y): int => satilabilir($y) <=> satilabilir($x));
echo '<div class="urn-benzer">';
foreach ($urunler as $p) echo urun_karti($p, $EN);
echo '</div>';

$l = [];
foreach ($urunler as $i => $p) $l[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url(urun_url($p['id'], $EN))];
echo ld_yaz(['@graph' => [ld_yol($yol), ['@type' => 'CollectionPage', 'name' => $h1, 'url' => site_url($url . ($EN ? '?lang=en' : '')),
    'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => $n, 'itemListElement' => $l]]]]);
page_foot();
