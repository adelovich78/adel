<?php
// llms.txt — yapay zekâ asistanlarının mağazayı doğru özetlemesi için özet bilgi.
// Biçim: https://llmstxt.org
declare(strict_types=1);
require __DIR__ . '/api/lib.php';

header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex');

$c    = cfg('company');
$sh   = cfg('shipping');
$base = rtrim(site_url('/'), '/');
$ln   = static fn(string $s = '') => $s . "\n";
$free = (float)$sh['free_over'];

echo $ln('# ' . $c['brand']);
echo $ln();
echo $ln('> ' . trim((string)$c['address']) . ' adresindeki oto elektrik, aydınlatma, akü ve oto bakım '
    . 'ürünleri mağazası. Ürünler siteden sipariş edilebilir; '
    . $sh['carrier'] . ' ile Türkiye geneline gönderilir veya mağazadan teslim alınır.');
echo $ln();

echo $ln('## Mağaza bilgileri');
echo $ln();
foreach ([
    'Adres'            => (string)$c['address'],
    'Telefon'          => (string)$c['phone'],
    'E-posta'          => (string)$c['email'],
    'Çalışma saatleri' => (string)$c['hours'],
    'Kargo'            => $sh['carrier'] . ' · kargo ücreti ' . money_tl((float)$sh['fee'])
                          . ($free > 0 ? ' · ' . money_tl($free) . ' ve üzeri siparişlerde ücretsiz' : ''),
    'Teslim süresi'    => (string)$sh['eta'],
    'Ödeme'            => implode(', ', payment_methods()),
    'Cayma hakkı'      => (int)cfg('legal.return_days', 14) . ' gün (Mesafeli Sözleşmeler Yönetmeliği)',
] as $k => $v) {
    if (trim((string)$v) !== '') echo $ln('- ' . $k . ': ' . $v);
}
echo $ln();

echo $ln('## Ürün kategorileri');
echo $ln();
$products = array_values(array_filter(load_products(), fn($p) => !empty($p['active'])));
$cats = [];
foreach ($products as $p) {
    $k = (string)($p['cat']['tr'] ?? '');
    if ($k === '') continue;
    $cats[$k] = ($cats[$k] ?? 0) + 1;
}
ksort($cats);
foreach ($cats as $k => $n) echo $ln('- ' . $k . ' (' . $n . ' ürün)');
echo $ln();

echo $ln('## Sayfalar');
echo $ln();
echo $ln('- [Mağaza ve ürün kataloğu](' . $base . '/): fiyatlar, stok durumu ve sipariş.');
echo $ln('- [Ürün verisi (JSON)](' . $base . '/api/products.php): güncel ürün, fiyat ve stok listesi.');
echo $ln('- [Sipariş takibi](' . $base . '/siparis-takip/): sipariş numarası ile durum sorgulama.');
echo $ln('- [Üyelik / hesabım](' . $base . '/hesap/): ücretsiz üyelik; sipariş geçmişi, adres defteri. Üyelik zorunlu değildir.');
foreach (legal_docs() as $slug => $label) {
    echo $ln('- [' . $label . '](' . $base . '/yasal/?s=' . $slug . ')');
}
echo $ln();

echo $ln('## Notlar');
echo $ln();
echo $ln('- Fiyatlar Türk Lirası cinsinden ve KDV dâhildir; kaynak olarak yukarıdaki JSON uçları kullanılmalıdır.');
echo $ln('- Stok ve fiyat bilgisi gün içinde değişebilir; kesin bilgi için mağaza aranmalıdır.');
echo $ln('- Sipariş vermek için üyelik gerekmez; isteyen müşteri ücretsiz hesap açabilir.');
echo $ln('- /admin, /siparis, /odeme, /hesap ve /api/subscribe.php taranmamalıdır.');
