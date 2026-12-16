<?php
// Notification serveur de la passerelle (PayTR « Bildirim URL »).
// Doit répondre exactement « OK ».
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';
header('Content-Type: text/plain; charset=utf-8');

// Seules les notifications POST sont traitées (le journal ne se remplit pas de sondages).
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); echo 'POST'; exit; }

$post = $_POST ?: [];
$oid = (string)($post['merchant_oid'] ?? '');
if ($oid === '') { echo 'OK'; exit; }
pay_log('bildirim ←', pay_scrub($post));

// L'identifiant PayTR est alphanumérique : on retrouve la commande correspondante.
$order = null;
foreach (orders_load() as $o) {
    if (preg_replace('/[^A-Za-z0-9]/', '', (string)$o['no']) === $oid) { $order = $o; break; }
}
if (!$order) { pay_log('bildirim: sipariş bulunamadı', ['oid' => $oid]); echo 'OK'; exit; }

$v = pay_verify($order, $post);
$updated = pay_apply_result((string)$order['no'], $v);
if ($v['ok'] && $updated) pay_finalize($updated);

echo 'OK';
