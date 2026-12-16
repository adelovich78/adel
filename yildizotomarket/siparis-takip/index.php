<?php
// Suivi de commande : par lien signé (e-mail) ou par numéro + téléphone/e-mail.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$no = trim((string)($_REQUEST['no'] ?? ''));
$tok = trim((string)($_GET['t'] ?? ''));
$ident = trim((string)($_POST['ident'] ?? ''));
$order = null;
$err = '';

if ($no !== '') {
    $o = order_find($no);
    if (!$o) {
        $err = 'Bu numarayla bir sipariş bulunamadı.';
    } elseif ($tok !== '' && hash_equals((string)$o['token'], $tok)) {
        $order = $o;
    } elseif ($ident !== '') {
        if (!rate_limit('track', 20, 3600)) {
            $err = 'Çok fazla sorgulama yapıldı. Lütfen daha sonra tekrar deneyin.';
        } else {
            $ph = phone_tr($ident);
            $okMail = mb_strtolower($ident) === mb_strtolower((string)$o['customer']['email']);
            $okPhone = $ph !== null && preg_replace('/\D/', '', $ph) === preg_replace('/\D/', '', (string)$o['customer']['phone']);
            if ($okMail || $okPhone) $order = $o;
            else $err = 'Sipariş numarası ile e-posta / telefon eşleşmedi.';
        }
    } else {
        $err = 'Siparişi görüntülemek için e-posta adresinizi veya telefon numaranızı girin.';
    }
}

page_head('Sipariş takibi', 'Sipariş numaranız ve telefonunuzla siparişinizin durumunu görün.', true);

if (!$order) {
    echo '<div class="card" style="max-width:520px"><h1>Sipariş takibi</h1>'
        . ($err !== '' ? '<div class="flash err">' . e($err) . '</div>' : '<p class="muted">Sipariş numaranızı ve sipariş sırasında kullandığınız e-posta adresini veya telefon numarasını girin.</p>')
        . '<form method="post">'
        . '<label for="no">Sipariş numarası</label><input id="no" type="text" name="no" required placeholder="YOM-2612-0001" value="' . e($no) . '">'
        . '<label for="ident" style="margin-top:12px">E-posta veya telefon</label><input id="ident" type="text" name="ident" required placeholder="ornek@eposta.com">'
        . '<button class="btn amber" style="margin-top:16px">Siparişi sorgula</button>'
        . '</form>'
        . '<p class="muted" style="margin-top:16px">Sipariş onay e-postanızdaki bağlantıyla doğrudan giriş yapabilirsiniz. Yardım: ' . e((string)cfg('company.phone')) . '</p></div>';
    page_foot();
    exit;
}

$o = $order;
$steps = ['new', 'confirmed', 'preparing', 'shipped', 'delivered'];
$idx = array_search($o['status'], $steps, true);
echo '<div class="card"><h1>Sipariş ' . e($o['no']) . '</h1>'
    . '<p class="muted">' . e(date('d.m.Y H:i', strtotime($o['created']))) . ' · '
    . '<span class="badge" style="background:' . e(status_color($o['status'])) . ';color:#fff">' . e(status_label($o['status'])) . '</span></p>';

if ($idx !== false) {
    echo '<ol class="steps">';
    foreach ($steps as $i => $st) echo '<li class="' . ($i < $idx ? 'done' : ($i === $idx ? 'on' : '')) . '">' . e(status_label($st)) . '</li>';
    echo '</ol>';
}

$track = trim((string)($o['shipment']['tracking'] ?? ''));
if ($track !== '') {
    $link = tracking_link($track);
    echo '<div class="flash info"><b>' . e((string)$o['shipment']['carrier']) . ' takip no:</b> ' . e($track)
        . ($link ? ' · <a href="' . e($link) . '" target="_blank" rel="noopener">Gönderiyi sorgula ↗</a>' : '') . '</div>';
}

echo '<table class="items">';
foreach ((array)$o['items'] as $it) {
    echo '<tr><td><b>' . e($it['name']) . '</b>' . ($it['size'] !== '' ? '<div class="muted">' . e($it['size']) . '</div>' : '') . '</td>'
        . '<td style="text-align:center">' . (int)$it['qty'] . ' adet</td>'
        . '<td style="text-align:right"><b>' . e(money_tl((float)$it['line'])) . '</b></td></tr>';
}
echo '</table>';
$t = $o['totals'];
echo '<div style="max-width:360px;margin-left:auto;margin-top:12px">'
    . '<div class="sum"><span>Ara toplam</span><span>' . e(money_tl((float)((($t['discount'] ?? 0) > 0) ? ($t['items_list'] ?? $t['items']) : $t['items']))) . '</span></div>'
    . ((($t['discount'] ?? 0) > 0) ? '<div class="sum" style="color:#11602f"><span>İndirim</span><span>−' . e(money_tl((float)$t['discount'])) . '</span></div>' : '')
    . '<div class="sum"><span>Kargo</span><span>' . ((float)$t['shipping'] > 0 ? e(money_tl((float)$t['shipping'])) : 'Ücretsiz') . '</span></div>'
    . ((float)($t['cod_fee'] ?? 0) > 0 ? '<div class="sum"><span>Kapıda ödeme</span><span>' . e(money_tl((float)$t['cod_fee'])) . '</span></div>' : '')
    . '<div class="sum" style="border-top:1px solid var(--line);padding-top:10px"><b>Toplam</b><b>' . e(money_tl((float)$t['total'])) . '</b></div></div>';

echo '<div class="grid g2" style="margin-top:20px">'
    . '<div><h3 style="margin-top:0">Teslimat</h3><p class="muted">' . e(delivery_label((string)$o['delivery']['method'])) . '<br>'
    . ($o['delivery']['method'] === 'pickup' ? e((string)cfg('company.address'))
        : e((string)$o['delivery']['address']) . '<br>' . e($o['delivery']['district'] . ' / ' . $o['delivery']['city']))
    . '</p></div>'
    . '<div><h3 style="margin-top:0">Ödeme</h3><p class="muted">' . e(payment_label((string)$o['payment']['method'])) . '</p></div>'
    . '</div>';

echo '<h3>Sipariş geçmişi</h3><ul class="muted">';
foreach (array_reverse((array)$o['history']) as $h) {
    echo '<li>' . e(date('d.m.Y H:i', strtotime((string)$h['at']))) . ' — ' . e(status_label((string)$h['status']))
        . (trim((string)($h['note'] ?? '')) !== '' ? ' · ' . e((string)$h['note']) : '') . '</li>';
}
echo '</ul>';

echo '<p class="muted">Siparişinizle ilgili her konuda ' . e((string)cfg('company.phone')) . ' veya ' . e((string)cfg('company.email')) . ' üzerinden bize ulaşabilirsiniz. '
    . 'İade ve cayma hakkınız için <a href="/yasal/?s=iade">İptal, İade ve Cayma Hakkı</a> sayfasına bakın.</p></div>';
page_foot();
