<?php
// Giriş yapmış müşterinin sepet formuna yazılacak bilgileri.
// Yalnızca o anki oturumun sahibine, yalnızca sepette gereken alanlar döner:
// ad, telefon ve varsayılan teslimat adresi. E-posta ve sipariş geçmişi dönmez.
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
// Kişiye özel yanıt: hiçbir yerde saklanmamalı.
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex');

// Çerez yoksa oturum hiç başlatılmaz.
$me = acc_current_soft();
if (!$me) {
    echo json_encode(['in' => false]);
    exit;
}

$ad   = acc_addr_default($me);
$satir = $ad ? adres_satiri($ad, ', ') : '';

echo json_encode([
    'in'      => true,
    'name'    => (string)$me['name'],
    'phone'   => (string)$me['phone'],
    'address' => $satir,
], JSON_UNESCAPED_UNICODE);
