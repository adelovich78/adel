<?php
// Démarrage du paiement par carte : redirection vers la page 3D Secure de la banque.
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$no = trim((string)($_GET['no'] ?? ''));
$t  = trim((string)($_GET['t'] ?? ''));
$o  = $no !== '' ? order_find($no) : null;

if (!$o || !hash_equals((string)$o['token'], $t)) {
    http_response_code(404);
    page_head('Ödeme', '', true);
    echo '<div class="card"><h1>Ödeme bağlantısı geçersiz</h1><p>Sipariş bulunamadı. <a href="/siparis-takip/">Sipariş takibi</a> sayfasından numaranızla sorgulayabilirsiniz.</p></div>';
    page_foot();
    exit;
}

if (!empty($o['payment']['paid'])) {
    header('Location: /siparis/?tamam=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']), true, 303);
    exit;
}
if (($o['payment']['method'] ?? '') !== 'kart') {
    header('Location: /siparis-takip/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']), true, 303);
    exit;
}
if (!pay_enabled()) {
    page_head('Ödeme', '', true);
    echo '<div class="card"><h1>Kart ile ödeme geçici olarak kapalı</h1>'
        . '<p>Siparişiniz (<b>' . e($o['no']) . '</b>) kaydedildi ancak kart ile ödeme şu anda kullanılamıyor. '
        . 'Lütfen bizi arayın; havale/EFT veya kapıda ödeme ile tamamlayalım.</p>'
        . '<p><a class="btn amber" href="tel:' . e(preg_replace('/\s/', '', (string)cfg('company.phone'))) . '">' . e((string)cfg('company.phone')) . '</a></p></div>';
    page_foot();
    exit;
}

if (!rate_limit('pay', 15, 3600)) {
    page_head('Ödeme', '', true);
    echo '<div class="card"><h1>Çok fazla ödeme denemesi</h1><p>Güvenliğiniz için kısa bir süre beklemeniz gerekiyor. Lütfen bizi arayın: '
        . e((string)cfg('company.phone')) . '</p></div>';
    page_foot();
    exit;
}

$start = pay_start($o);

page_head('Güvenli ödeme', '', true);
echo '<ol class="steps"><li class="done">1 · Sepet</li><li class="done">2 · Bilgiler</li><li class="on">3 · Ödeme</li></ol>';

if (!empty($start['error'])) {
    order_update($o['no'], function (array $x) use ($start) {
        $x['payment']['state'] = 'failed';
        $x['payment']['error'] = mb_substr((string)$start['error'], 0, 300);
        $x['history'][] = ['at' => date('c'), 'status' => $x['status'], 'note' => 'Ödeme sayfası açılamadı: ' . $start['error']];
        return $x;
    });
    echo '<div class="card"><h1>Ödeme sayfası açılamadı</h1>'
        . '<div class="flash err">' . e((string)$start['error']) . '</div>'
        . '<p>Siparişiniz <b>' . e($o['no']) . '</b> numarasıyla kaydedildi, <b>ücret tahsil edilmedi</b>. Tekrar deneyebilir ya da bizi arayarak havale/EFT veya kapıda ödeme ile tamamlayabilirsiniz.</p>'
        . '<p><a class="btn amber" href="/odeme/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode((string)$o['token']) . '">Tekrar dene</a> '
        . '<a class="btn ghost" href="tel:' . e(preg_replace('/\s/', '', (string)cfg('company.phone'))) . '">' . e((string)cfg('company.phone')) . '</a></p></div>';
    page_foot();
    exit;
}

echo '<div class="card"><h1>Bankanın güvenli ödeme sayfasına yönlendiriliyorsunuz…</h1>'
    . '<p class="lead">Sipariş <b>' . e($o['no']) . '</b> · Ödenecek tutar <b>' . e(money_tl(pay_amount($o))) . '</b></p>'
    . '<p class="muted">Kart bilgileriniz doğrudan bankanın 3D Secure sayfasında girilir; sitemize iletilmez ve kaydedilmez. '
    . 'Sayfa birkaç saniye içinde açılmazsa aşağıdaki düğmeyi kullanın.</p>';

if (($start['mode'] ?? '') === 'iframe') {
    echo '<iframe src="' . e((string)$start['url']) . '" id="paytriframe" frameborder="0" scrolling="no" style="width:100%;min-height:720px;border:0;border-radius:14px"></iframe>'
        . '<script src="https://www.paytr.com/js/iframeResizer.min.js"></script>'
        . '<script>try{iFrameResize({},"#paytriframe")}catch(e){}</script>';
} else {
    echo '<form id="payf" method="post" action="' . e((string)$start['url']) . '" accept-charset="UTF-8">';
    foreach ((array)($start['fields'] ?? []) as $k => $v) echo '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    echo '<button class="btn amber" style="font-size:16px;padding:15px 26px">Ödeme sayfasına git</button></form>'
        . '<script>setTimeout(function(){document.getElementById("payf").submit()},900);</script>';
}
echo '<p class="muted" style="margin-top:16px">Ödeme tamamlanmazsa siparişiniz otomatik olarak iptal edilir ve kartınızdan tahsilat yapılmaz.</p></div>';
page_foot();
