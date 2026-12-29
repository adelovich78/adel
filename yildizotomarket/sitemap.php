<?php
// Site haritası: ana sayfa, kategoriler, markalar, araç sayfaları ve ürünler (fotoğraflarıyla).
declare(strict_types=1);
require __DIR__ . '/api/lib.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');          // haritanın kendisi dizine girmesin

$ts = is_file(PRODUCTS_FILE) ? gmdate('Y-m-d', (int)filemtime(PRODUCTS_FILE)) : '';
// Her sayfa: adres, değişiklik tarihi ('' = bilinmiyor, yazılmaz), fotoğraflar, İngilizcesi var mı
$sat = static function (string $yol, string $tarih = '', array $foto = [], bool $en = false): void {
    $u = site_url($yol);
    echo '<url><loc>' . e($u) . '</loc>' . ($tarih !== '' ? '<lastmod>' . $tarih . '</lastmod>' : '');
    if ($en) {
        echo '<xhtml:link rel="alternate" hreflang="tr" href="' . e($u) . '"/><xhtml:link rel="alternate" hreflang="en" href="' . e($u . '?lang=en') . '"/>';
    }
    foreach ($foto as $f) echo '<image:image><image:loc>' . e(site_url($f)) . '</image:loc></image:image>';
    echo "</url>\n";
};

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
    . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
$sat('/', $ts);
$sat('/kategori/', $ts, [], true);
foreach (kategori_dizini() as $k => $c) {
    $sat(kategori_url((string)$k), $ts, [], true);
    foreach ($c['alt'] as $a => $_) $sat(kategori_url((string)$k, (string)$a), $ts, [], true);
}
foreach (marka_dizini() as $m => $_) $sat(marka_url((string)$m), $ts, [], true);
$sat('/aku/', '', [], true);
$sat('/silecek/', $ts, [], true);
foreach (silecek_dizini(acik_urunler()) as $m => $l) foreach ($l as $k => $_) $sat('/silecek/' . seo_slug((string)$m) . '/' . $k, $ts, [], true);
foreach (acik_urunler() as $p) {
    // Ürünün kendi tarihi varsa o yazılır: her ürüne aynı tarihi vermek Google'ı yanıltır.
    $sat(urun_url($p['id']), preg_match('/^\d{4}-\d\d-\d\d/', $p['updated'] ?: $p['created'], $t) ? $t[0] : '',
        array_slice(array_values(array_unique(array_filter(array_merge([$p['img']], $p['gallery'])))), 0, 6), true);
}
$sat('/yasal/');
foreach (array_keys(legal_docs()) as $s) $sat('/yasal/?s=' . $s);
echo '</urlset>' . "\n";
