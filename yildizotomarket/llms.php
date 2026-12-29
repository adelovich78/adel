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
$tam  = isset($_GET['tam']);   // /llms-full.txt : bütün ürünler ve sık sorulan sorular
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
    'Diğer adı'        => 'Yıldız Oto Elektrik (Google Haritalar kaydı)',
    'Hizmetler'        => 'Dükkânda ücretsiz akü ve şarj sistemi testi, akü değişimi ve montajı; adrese gelen servis yoktur',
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

// Ürün satırı: ad, adres, fiyat, stok.
$urun = static function (array $p) use ($base): string {
    $f = pricing($p)['final'];
    $d = depozito($p);
    $fiyat = !satilabilir($p) ? 'fiyat için arayın'
        : ($d > 0 ? money_tl($f - $d) . ' (eski akü verilirse; verilmezse ' . money_tl($f) . ')' : money_tl($f));
    return '- [' . str_replace(['[', ']'], ['(', ')'], $p['name']['tr']) . '](' . $base . urun_url($p['id']) . '): ' . $fiyat
        . ($p['size'] !== '' ? ' · ' . $p['size'] : '') . (stock_state($p) === STOCK_OUT ? ' · stokta yok' : '');
};
if ($tam) {
    foreach (kategori_dizini() as $k => $c) {
        echo $ln('## ' . $c['tr']) . $ln();
        if (isset(KATEGORI_METNI[$k])) echo $ln(KATEGORI_METNI[$k][0]) . $ln();
        foreach ($c['urun'] as $p) echo $ln($urun($p));
        echo $ln();
    }
} else {
    echo $ln('## Ürün kategorileri') . $ln();
    foreach (kategori_dizini() as $k => $c) {
        $f = fiyat_araligi($c['urun']);
        echo $ln('- [' . $c['tr'] . '](' . $base . kategori_url((string)$k) . '): ' . count($c['urun']) . ' ürün'
            . ($f ? ', ' . money_tl($f[0]) . ' – ' . money_tl($f[1]) : ''));
    }
    echo $ln() . $ln('## Markalar') . $ln();
    foreach (marka_dizini() as $k => $b) echo $ln('- [' . $b['ad'] . '](' . $base . marka_url((string)$k) . '): ' . count($b['urun']) . ' ürün');
    echo $ln();
}

echo $ln('## Sık sorulan sorular') . $ln();
foreach (SSS as [$q, $a]) echo $ln('### ' . $q) . $ln($a) . $ln();

echo $ln('## Sayfalar');
echo $ln();
echo $ln('- [Bütün ürünler ve fiyatlar (metin)](' . $base . '/llms-full.txt): ' . count(acik_urunler()) . ' ürün, adres ve fiyatlarıyla.');
echo $ln('- [Araca göre silecek](' . $base . '/silecek/): marka, model ve yıla uyan silecekler.');
echo $ln('- [Araca göre akü](' . $base . '/aku/): marka, model, yıl ve yakıta göre akü önerisi.');
echo $ln('- [Mağaza](' . $base . '/): vitrin, sepet ve sipariş.');
echo $ln('- [Ürün verisi (JSON)](' . $base . '/api/products.php): güncel ürün, fiyat ve stok listesi.');
echo $ln('- [Sipariş takibi](' . $base . '/siparis-takip/): sipariş numarası ile durum sorgulama.');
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
