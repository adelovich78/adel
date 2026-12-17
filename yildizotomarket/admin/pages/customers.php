<?php
// Müşteri hesapları: üyelik kayıtları, siparişleri, KVKK silme talepleri, CSV.
defined('YOM_ADMIN') || exit;

function handle_customers(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');

    switch ($do) {

    case 'status':
        $id = (string)($_POST['id'] ?? '');
        $st = (string)($_POST['status'] ?? '');
        if (!in_array($st, ['active', 'blocked'], true)) throw new RuntimeException('Geçersiz durum.');
        if (!acc_find_id($id)) throw new RuntimeException('Hesap bulunamadı.');
        acc_update($id, function (array $a) use ($st) { $a['status'] = $st; return $a; });
        flash($st === 'blocked' ? 'Hesap askıya alındı; müşteri giriş yapamaz.' : 'Hesap yeniden etkinleştirildi.');
        go('p=customers');

    case 'reset':
        $acc = acc_find_id((string)($_POST['id'] ?? ''));
        if (!$acc) throw new RuntimeException('Hesap bulunamadı.');
        $tok = acc_start_reset((string)$acc['id']);
        $ok = mail_account_reset($acc, $tok);
        flash($ok ? 'Şifre sıfırlama bağlantısı müşteriye gönderildi.' : 'E-posta gönderilemedi — hosting e-posta ayarlarını kontrol edin.', $ok ? 'ok' : 'err');
        go('p=customers');

    case 'verify':
        $acc = acc_find_id((string)($_POST['id'] ?? ''));
        if (!$acc) throw new RuntimeException('Hesap bulunamadı.');
        $ok = mail_account_verify($acc);
        flash($ok ? 'Doğrulama e-postası gönderildi.' : 'E-posta gönderilemedi.', $ok ? 'ok' : 'err');
        go('p=customers');

    case 'delete':
        $acc = acc_find_id((string)($_POST['id'] ?? ''));
        if (!$acc) throw new RuntimeException('Hesap bulunamadı.');
        acc_delete((string)$acc['id']);
        log_event('account', $acc['email'] . ' silindi (yönetici / KVKK talebi)');
        flash('Hesap silindi. Fatura ve sipariş kayıtları yasal saklama süresi boyunca durmaya devam eder.');
        go('p=customers');
    }
}

function export_customers(): void
{
    $rows = [['Hesap no', 'E-posta', 'Ad soyad', 'Telefon', 'Fatura tipi', 'Firma', 'Vergi no', 'Durum',
              'E-posta doğrulandı', 'Kayıt tarihi', 'Son giriş', 'Adres sayısı', 'Sipariş sayısı', 'Toplam harcama', 'Pazarlama onayı']];
    foreach (acc_load() as $a) {
        $st = acc_stats($a);
        $rows[] = [
            $a['id'] ?? '', $a['email'] ?? '', $a['name'] ?? '', $a['phone'] ?? '',
            ($a['type'] ?? '') === 'kurumsal' ? 'Kurumsal' : 'Bireysel',
            $a['company'] ?? '', $a['tax_no'] ?? '',
            ($a['status'] ?? 'active') === 'blocked' ? 'Askıda' : 'Etkin',
            trim((string)($a['verified_at'] ?? '')) !== '' ? 'Evet' : 'Hayır',
            !empty($a['created']) ? date('d.m.Y H:i', strtotime((string)$a['created'])) : '',
            !empty($a['last_login']) ? date('d.m.Y H:i', strtotime((string)$a['last_login'])) : '',
            count((array)($a['addresses'] ?? [])),
            $st['count'], money($st['spent']),
            !empty($a['consents']['marketing']) ? 'Evet' : 'Hayır',
        ];
    }
    csv_download('musteriler-' . date('Y-m-d') . '.csv', $rows);
}

function render_customers(array $CFG): void
{
    $all = acc_load();
    $q = trim((string)($_GET['q'] ?? ''));
    $fs = (string)($_GET['s'] ?? '');

    $list = $all;
    if ($q !== '') {
        $needle = mb_strtolower($q);
        $list = array_values(array_filter($list, function ($a) use ($needle) {
            return str_contains(mb_strtolower((string)($a['email'] ?? '')), $needle)
                || str_contains(mb_strtolower((string)($a['name'] ?? '')), $needle)
                || str_contains(mb_strtolower((string)($a['phone'] ?? '')), $needle)
                || str_contains(mb_strtolower((string)($a['company'] ?? '')), $needle);
        }));
    }
    if ($fs === 'blocked')   $list = array_values(array_filter($list, fn($a) => ($a['status'] ?? 'active') === 'blocked'));
    if ($fs === 'unverified')$list = array_values(array_filter($list, fn($a) => trim((string)($a['verified_at'] ?? '')) === ''));
    if ($fs === 'kurumsal')  $list = array_values(array_filter($list, fn($a) => ($a['type'] ?? '') === 'kurumsal'));

    $nUnver = 0; $nBlocked = 0; $nCorp = 0;
    foreach ($all as $a) {
        if (trim((string)($a['verified_at'] ?? '')) === '') $nUnver++;
        if (($a['status'] ?? 'active') === 'blocked') $nBlocked++;
        if (($a['type'] ?? '') === 'kurumsal') $nCorp++;
    }

    echo '<div class="bar"><div><h1>Müşteriler</h1><div class="muted">' . count($all) . ' üyelik hesabı · '
        . $nUnver . ' doğrulanmamış e-posta</div></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap">'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'customers', 'csv' => 1]) . '">CSV indir</a></div></div>';

    echo '<div class="flash info"><a href="' . h(site_url('/hesap/')) . '" target="_blank" rel="noopener">/hesap/</a> '
        . 'adresinden müşteriler kendileri üye olur, siparişlerini takip eder ve adreslerini yönetir. Şifreler burada görünmez; '
        . 'yalnızca müşterinin kendisinin belirleyebileceği şekilde sıfırlama bağlantısı gönderebilirsiniz. '
        . 'Üyelik zorunlu değildir — üye olmadan da sipariş verilebilir.</div>';

    echo '<div class="card" style="padding:14px 16px">'
        . '<form method="get" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px">'
        . '<input type="hidden" name="p" value="customers">'
        . '<input type="search" name="q" value="' . h($q) . '" placeholder="E-posta, ad, telefon veya firma ara…" style="flex:1 1 240px">'
        . '<button class="btn ghost">Ara</button>'
        . ($q !== '' ? '<a class="btn ghost" href="' . admin_url(['p' => 'customers']) . '">Temizle</a>' : '')
        . '</form>'
        . '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">'
        . '<a class="btn ' . ($fs === '' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'customers']) . '">Tümü (' . count($all) . ')</a>'
        . '<a class="btn ' . ($fs === 'unverified' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'customers', 's' => 'unverified']) . '">Doğrulanmamış (' . $nUnver . ')</a>'
        . '<a class="btn ' . ($fs === 'kurumsal' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'customers', 's' => 'kurumsal']) . '">Kurumsal (' . $nCorp . ')</a>'
        . '<a class="btn ' . ($fs === 'blocked' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'customers', 's' => 'blocked']) . '">Askıda (' . $nBlocked . ')</a>'
        . '</div>';

    echo '<div style="overflow-x:auto"><table><thead><tr>'
        . '<th>Müşteri</th><th class="hide-m">Telefon</th><th>Sipariş</th><th class="hide-m">Harcama</th>'
        . '<th>Durum</th><th class="hide-m">Kayıt</th><th>İşlemler</th></tr></thead><tbody>';

    foreach ($list as $a) {
        $st = acc_stats($a);
        $blocked = ($a['status'] ?? 'active') === 'blocked';
        $verified = trim((string)($a['verified_at'] ?? '')) !== '';
        echo '<tr><td><b>' . h((string)($a['name'] ?? '')) . '</b>'
            . (($a['type'] ?? '') === 'kurumsal' ? ' ' . badge('Kurumsal', '#eef1f7', '#22355f') : '')
            . '<div class="muted"><a href="mailto:' . h((string)$a['email']) . '">' . h((string)$a['email']) . '</a></div>'
            . (($a['type'] ?? '') === 'kurumsal' && trim((string)($a['company'] ?? '')) !== ''
                ? '<div class="muted">' . h((string)$a['company']) . (trim((string)($a['tax_no'] ?? '')) !== '' ? ' · VN ' . h((string)$a['tax_no']) : '') . '</div>' : '')
            . '</td>'
            . '<td class="hide-m muted">' . h((string)($a['phone'] ?? '')) . '</td>'
            . '<td>' . (int)$st['count'] . ($st['open'] > 0 ? '<div class="muted">' . (int)$st['open'] . ' açık</div>' : '') . '</td>'
            . '<td class="hide-m">' . h(money_tl((float)$st['spent'])) . '</td>'
            . '<td>' . ($blocked ? badge('Askıda', '#f1f1f1', '#777') : badge('Etkin', '#e8f7ee', '#11602f'))
            . ($verified ? '' : '<div>' . badge('E-posta ?', '#fff1d6', '#92400e') . '</div>') . '</td>'
            . '<td class="hide-m muted">' . h(!empty($a['created']) ? date('d.m.Y', strtotime((string)$a['created'])) : '')
            . (!empty($a['last_login']) ? '<div>Son giriş: ' . h(date('d.m.Y', strtotime((string)$a['last_login']))) . '</div>' : '')
            . '</td>'
            . '<td><div class="row-actions">'
            . '<a class="btn ghost sm" href="' . admin_url(['p' => 'orders', 'q' => (string)$a['email']]) . '">Siparişleri</a>'
            . '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="reset">'
            . '<input type="hidden" name="id" value="' . h((string)$a['id']) . '"><button class="btn ghost sm">Şifre sıfırla</button></form>';
        if (!$verified) {
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="verify">'
                . '<input type="hidden" name="id" value="' . h((string)$a['id']) . '"><button class="btn ghost sm">Doğrulama gönder</button></form>';
        }
        echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="status">'
            . '<input type="hidden" name="id" value="' . h((string)$a['id']) . '">'
            . '<input type="hidden" name="status" value="' . ($blocked ? 'active' : 'blocked') . '">'
            . '<button class="btn ghost sm">' . ($blocked ? 'Etkinleştir' : 'Askıya al') . '</button></form>'
            . '<form method="post" onsubmit="return confirm(\'Hesap tamamen silinsin mi? (KVKK silme talebi) Sipariş kayıtları silinmez.\')">' . csrf_field()
            . '<input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="' . h((string)$a['id']) . '">'
            . '<button class="btn red sm">Sil</button></form>'
            . '</div></td></tr>';
    }
    if (!$list) {
        echo '<tr><td colspan="7" class="muted" style="padding:22px">'
            . ($all ? 'Aramanıza uyan hesap yok.' : 'Henüz üyelik hesabı yok. Müşteriler /hesap/ sayfasından ücretsiz üye olabilir.')
            . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
}
