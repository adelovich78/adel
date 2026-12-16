<?php
// API publique : catalogue lu par la boutique du site (et par les pages PHP).
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

$hideOut = (bool)cfg('store.hide_out_of_stock', false);
$products = load_products();
$out = [];
foreach ($products as $p) {
    if (!$p['active']) continue;
    if ($hideOut && stock_state($p) === STOCK_OUT) continue;
    $out[] = product_public($p);
}

$cats = [];
foreach (load_categories($products) as $c) {
    $cats[] = ['tr' => $c['tr'], 'en' => $c['en'], 'subs' => $c['subs']];
}

echo json_encode([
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
