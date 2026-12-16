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
echo order_detail_html($o);

// Raccourci vers l'espace client : les commandes y sont rassemblées.
if (!acc_current_soft()) {
    echo '<div class="card"><h3 style="margin-top:0">Tüm siparişleriniz tek yerde</h3>'
        . '<p class="muted">Ücretsiz üyelik oluşturursanız bu ve önceki siparişlerinizi (aynı e-posta adresiyle verilenleri) '
        . 'tek sayfadan takip eder, adreslerinizi kaydeder ve daha hızlı sipariş verirsiniz.</p>'
        . '<p><a class="btn amber" href="/hesap/?p=kayit">Ücretsiz üye ol</a> '
        . '<a class="btn ghost" href="/hesap/?p=giris">Giriş yap</a></p></div>';
}
page_foot();
