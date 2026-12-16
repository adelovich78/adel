<?php
// Retour de la banque après 3D Secure : vérification puis mise à jour de la commande.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$no = trim((string)($_REQUEST['no'] ?? ''));
$t  = trim((string)($_REQUEST['t'] ?? ''));
$r  = (string)($_REQUEST['r'] ?? '');
$o  = $no !== '' ? order_find($no) : null;

if (!$o || !hash_equals((string)$o['token'], $t)) {
    pay_log('sonuc: sipariş doğrulanamadı', ['no' => $no]);
    http_response_code(404);
    page_head('Ödeme sonucu', '', true);
    echo '<div class="card"><h1>Sipariş bulunamadı</h1><p>Ödeme sonucu doğrulanamadı. Lütfen bizi arayın: ' . e((string)cfg('company.phone')) . '</p></div>';
    page_foot();
    exit;
}

$post = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$gateway = (string)cfg('card.gateway', 'vakifbank');

if (empty($o['payment']['paid'])) {
    if ($gateway === 'paytr') {
        // La notification serveur de PayTR fait foi : on attend qu'elle arrive.
        for ($i = 0; $i < 6 && empty($o['payment']['paid']); $i++) {
            sleep(1);
            $o = order_find($no) ?? $o;
        }
        if (empty($o['payment']['paid']) && $r === 'fail') {
            pay_apply_result($no, ['ok' => false, 'code' => 'FAIL', 'message' => 'Ödeme tamamlanmadı.', 'txn' => '', 'auth' => '']);
            $o = order_find($no) ?? $o;
        }
    } else {
        $v = pay_verify($o, $post);
        if ($r === 'fail') $v['ok'] = false;
        $o = pay_apply_result($no, $v) ?? $o;
        if ($v['ok']) $o = pay_finalize($o);
    }
} 

$paid = !empty($o['payment']['paid']);
if ($paid) {
    if (empty($o['stock_done'])) $o = pay_finalize($o);
    header('Location: /siparis/?tamam=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']), true, 303);
    exit;
}

page_head('Ödeme tamamlanamadı', '', true);
$err = trim((string)($o['payment']['error'] ?? ''));
$code = trim((string)($o['payment']['code'] ?? ''));
echo '<ol class="steps"><li class="done">1 · Sepet</li><li class="done">2 · Bilgiler</li><li class="on">3 · Ödeme</li></ol>'
    . '<div class="card"><h1>Ödeme tamamlanamadı</h1>'
    . '<div class="flash err">Kartınızdan <b>tahsilat yapılmadı</b>.' . ($err !== '' ? ' ' . e($err) : '') . ($code !== '' ? ' <span class="muted">(kod ' . e($code) . ')</span>' : '') . '</div>'
    . '<p>Siparişiniz <b>' . e($o['no']) . '</b> numarasıyla bekletiliyor. Tekrar deneyebilir, dilerseniz havale/EFT veya kapıda ödeme için bizi arayabilirsiniz.</p>'
    . '<p class="muted">Sık karşılaşılan nedenler: 3D Secure şifresinin girilmemesi, kartın internetten alışverişe kapalı olması, limit yetersizliği.</p>'
    . '<p><a class="btn amber" href="/odeme/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']) . '">Ödemeyi tekrar dene</a> '
    . '<a class="btn ghost" href="tel:' . e(preg_replace('/\s/', '', (string)cfg('company.phone'))) . '">' . e((string)cfg('company.phone')) . '</a> '
    . '<a class="btn ghost" href="/siparis-takip/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']) . '">Siparişi gör</a></p></div>';
page_foot();
