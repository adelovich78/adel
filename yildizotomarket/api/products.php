<?php
// API publique : catalogue lu par la boutique du site (et par les pages PHP).
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

$hideOut = (bool)cfg('store.hide_out_of_stock', false);
$products = load_products();

// Çeşitler: mağaza ızgarasında her grup tek kartla görünsün diye,
// grubun temsilci ürünü "variants" listesini de taşır. Diğer üyeler
// listede kalır (ürün sayfası, arama ve sepet onlara erişir), yalnızca
// "variant_of" ile hangi gruba ait oldukları işaretlenir.
$gruplar = variant_groups(array_filter($products, static fn(array $p): bool => (bool)$p['active']));
$temsilci = [];   // ürün kodu => grup adı
$cesitler = [];   // ürün kodu => seçenek listesi
foreach ($gruplar as $ad => $uyeler) {
    $ana = variant_main($uyeler);
    $temsilci[$ana['id']] = $ad;
    $liste = [];
    foreach ($uyeler as $u) {
        $liste[] = [
            'id'          => $u['id'],
            'label'       => ['tr' => variant_label($u, false), 'en' => variant_label($u, true)],
            'price'       => pricing($u)['final'],
            'stock_state' => stock_state($u),
            'main'        => $u['id'] === $ana['id'],
        ];
    }
    $cesitler[$ana['id']] = $liste;
}

$ozet = isset($_GET['ozet']);
$out = [];
foreach ($products as $p) {
    if (!$p['active']) continue;
    if ($hideOut && stock_state($p) === STOCK_OUT) continue;
    $pub = product_public($p);
    $ad = (string)$p['group'];
    if ($ad !== '' && isset($gruplar[$ad])) {
        if (isset($temsilci[$p['id']])) {
            // Izgarada görünecek kart: seçenek sayısı ve listesi burada.
            $n = count($cesitler[$p['id']]);
            $pub['variants'] = $cesitler[$p['id']];
            $pub['size'] = trim($pub['size'] === '' ? $n . ' seçenek' : $pub['size'] . ' · ' . $n . ' seçenek');
        } else {
            // Grubun diğer üyeleri: ızgarada gizlenir, arama ve ürün sayfası görür.
            $pub['variant_of'] = $ad;
        }
    }
    // Vitrin özeti: açıklamalar yalnızca ürün sayfasında gerekir (listenin %70'i).
    if ($ozet) unset($pub['desc']);
    $out[] = $pub;
}

$cats = [];
foreach (load_categories($products) as $c) {
    $cats[] = ['tr' => $c['tr'], 'en' => $c['en'], 'subs' => $c['subs']];
}

$json = json_encode([
    'products'   => $out,
    'categories' => $cats,
    'shop'       => [
        'open'       => (bool)cfg('store.open', true),
        'checkout'   => '/siparis/',
        'ship_fee'   => (float)cfg('shipping.fee'),
        'free_over'  => (float)cfg('shipping.free_over'),
        'carrier'    => (string)cfg('shipping.carrier'),
        'eta'        => (string)cfg('shipping.eta'),
        'min_order'  => (float)cfg('store.min_order'),
        'currency'   => '₺',
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// Katalog değişmediyse 304: tarayıcı elindeki kopyayı kullanır, liste yeniden inmez.
// (mod_deflate etiketin sonuna "-gzip" ekler; karşılaştırmada hesaba katılır.)
$iz = md5((string)$json);
header('ETag: "' . $iz . '"');
if (str_contains((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''), $iz)) { http_response_code(304); exit; }
echo $json;
