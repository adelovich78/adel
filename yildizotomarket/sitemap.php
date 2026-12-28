<?php
// Site haritası — yasal metinler ve ürün kataloğu güncellendikçe tarihler kendiliğinden yenilenir.
declare(strict_types=1);
require __DIR__ . '/api/lib.php';

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');          // haritanın kendisi dizine girmesin

$base = rtrim(site_url('/'), '/');
$fmt  = static fn(int $ts): string => gmdate('Y-m-d', $ts > 0 ? $ts : time());

// Ana sayfa: katalog veya vitrin dosyası değiştiğinde güncellenir.
$homeTs = max(
    is_file(PRODUCTS_FILE) ? (int)filemtime(PRODUCTS_FILE) : 0,
    is_file(__DIR__ . '/index.html') ? (int)filemtime(__DIR__ . '/index.html') : 0
);
// Yasal metinler ayarlardan üretilir: ayarlar değiştiğinde tarihleri yenilenir.
$legalTs = max(
    is_file(SETTINGS_FILE) ? (int)filemtime(SETTINGS_FILE) : 0,
    is_file(LEGAL_FILE) ? (int)filemtime(LEGAL_FILE) : 0,
    is_file(__DIR__ . '/api/lib/legal.php') ? (int)filemtime(__DIR__ . '/api/lib/legal.php') : 0
);

$urls = [
    ['/', $homeTs, 'weekly', '1.0'],
    ['/yasal/', $legalTs, 'monthly', '0.4'],
    ['/silecek/', is_file(PRODUCTS_FILE) ? (int)filemtime(PRODUCTS_FILE) : 0, 'monthly', '0.7'],
    ['/aku/', is_file(PRODUCTS_FILE) ? (int)filemtime(PRODUCTS_FILE) : 0, 'monthly', '0.7'],
];
foreach (array_keys(legal_docs()) as $slug) {
    $urls[] = ['/yasal/?s=' . $slug, $legalTs, 'yearly', '0.3'];
}

// Ürün sayfaları: her ürünün kendi adresi haritaya girer.
$urunTs = is_file(PRODUCTS_FILE) ? (int)filemtime(PRODUCTS_FILE) : 0;
foreach (load_products() as $p) {
    if (!$p['active']) continue;
    $urls[] = ['/urun/?id=' . rawurlencode($p['id']), $urunTs, 'weekly', '0.8'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $ts, $freq, $prio]) {
    echo '<url><loc>' . e($base . $path) . '</loc>'
        . '<lastmod>' . $fmt((int)$ts) . '</lastmod>'
        . '<changefreq>' . $freq . '</changefreq>'
        . '<priority>' . $prio . '</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
