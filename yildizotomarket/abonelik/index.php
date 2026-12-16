<?php
// Confirmation / désinscription du bülten (lien envoyé par e-mail).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$onay = trim((string)($_GET['onay'] ?? ''));
$cikis = trim((string)($_GET['cikis'] ?? ''));
$title = 'Abonelik';
$msg = '';
$kind = 'info';

if ($onay !== '') {
    $s = sub_find_token($onay);
    if (!$s) { $msg = 'Bağlantı geçersiz veya süresi dolmuş.'; $kind = 'err'; }
    else {
        sub_set_status($onay, 'confirmed');
        log_event('subscribe', $s['email'] . ' · onaylandı');
        $title = 'Aboneliğiniz onaylandı';
        $kind = 'ok';
        $msg = 'Teşekkürler! Kampanya ve yeni ürün duyurularımızı bundan sonra ' . $s['email'] . ' adresine göndereceğiz. '
             . 'Dilediğiniz zaman tek tıkla çıkabilirsiniz.';
    }
} elseif ($cikis !== '') {
    $s = sub_find_token($cikis);
    if (!$s) { $msg = 'Bağlantı geçersiz veya süresi dolmuş.'; $kind = 'err'; }
    else {
        sub_set_status($cikis, 'unsubscribed');
        log_event('subscribe', $s['email'] . ' · çıkış');
        $title = 'Abonelikten çıkarıldınız';
        $kind = 'ok';
        $msg = $s['email'] . ' adresine artık ticari elektronik ileti göndermeyeceğiz. Siparişlerinizle ilgili bilgilendirmeler (sipariş onayı, kargo bildirimi) bu kapsamda değildir.';
    }
} else {
    $msg = 'Bu sayfa, e-posta ile gönderilen onay veya çıkış bağlantıları için kullanılır.';
}

page_head($title, '', true);
echo '<div class="card" style="max-width:620px"><h1>' . e($title) . '</h1>'
    . '<div class="flash ' . e($kind) . '">' . e($msg) . '</div>'
    . '<p class="muted">Ticari elektronik iletilere ilişkin haklarınız: <a href="/yasal/?s=acik-riza">Açık Rıza ve Ticari Elektronik İleti Metni</a> · '
    . '<a href="/yasal/?s=kvkk">KVKK Aydınlatma Metni</a>. İletileri İleti Yönetim Sistemi (iys.org.tr) üzerinden de yönetebilirsiniz.</p>'
    . '<p><a class="btn ghost" href="/">Ana sayfaya dön</a></p></div>';
page_foot();
