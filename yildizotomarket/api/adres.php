<?php
// Adres seçim listeleri: il → ilçe → mahalle/köy (posta kodlu).
// Sipariş ve hesap formlarındaki açılır listeler bu adresi çağırır.
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
// Veri yılda birkaç kez değişir; tarayıcı ve ara sunucular uzun süre tutabilir.
header('Cache-Control: public, max-age=604800');

$il   = mb_substr(trim((string)($_GET['il'] ?? '')), 0, 60);
$ilce = mb_substr(trim((string)($_GET['ilce'] ?? '')), 0, 60);

if ($il === '') {
    echo json_encode(['iller' => array_map(fn($x) => (string)$x[1], adres_iller())], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($ilce === '') {
    echo json_encode(['il' => adres_il_duzelt($il), 'ilceler' => adres_ilceler($il)], JSON_UNESCAPED_UNICODE);
    exit;
}
echo json_encode([
    'il'         => adres_il_duzelt($il),
    'ilce'       => $ilce,
    'mahalleler' => adres_mahalleler($il, $ilce),
], JSON_UNESCAPED_UNICODE);
