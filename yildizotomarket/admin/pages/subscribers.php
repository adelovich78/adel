<?php
// Aboneler : bülten kayıtları, onay durumu, KVKK silme talepleri, CSV / İYS aktarımı.
defined('YOM_ADMIN') || exit;

function handle_subscribers(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');

    switch ($do) {

    case 'add':
        $email = trim((string)($_POST['email'] ?? ''));
        if (!valid_email($email)) throw new RuntimeException('Geçerli bir e-posta adresi girin.');
        if (empty($_POST['consent'])) throw new RuntimeException('Onay kaydı olmadan abone eklenemez (6563 sayılı Kanun).');
        $exist = sub_find($email);
        sub_upsert([
            'email' => $email,
            'name' => mb_substr(trim((string)($_POST['name'] ?? '')), 0, 80),
            'phone' => (string)(phone_tr((string)($_POST['phone'] ?? '')) ?? ''),
            'status' => 'confirmed',
            'confirmed_at' => date('c'),
            'source' => trim((string)($_POST['source'] ?? '')) ?: 'mağazada alınan onay',
            'consent' => 'Yönetici tarafından eklendi: ' . (trim((string)($_POST['source'] ?? '')) ?: 'mağazada sözlü/yazılı onay'),
            'consent_at' => date('c'),
            'ip' => 'admin',
            'token' => $exist['token'] ?? new_token(16),
        ]);
        flash('Abone kaydedildi. İYS (İleti Yönetim Sistemi) kaydını da yapmayı unutmayın.');
        go('p=subscribers');

    case 'status':
        $tok = (string)($_POST['token'] ?? '');
        $st = (string)($_POST['status'] ?? '');
        if (!in_array($st, ['pending', 'confirmed', 'unsubscribed'], true)) throw new RuntimeException('Geçersiz durum.');
        sub_set_status($tok, $st);
        flash('Abone durumu güncellendi.');
        go('p=subscribers');

    case 'resend':
        $s = sub_find_token((string)($_POST['token'] ?? ''));
        if (!$s) throw new RuntimeException('Abone bulunamadı.');
        $ok = mail_sub_confirm($s);
        flash($ok ? 'Onay e-postası tekrar gönderildi.' : 'E-posta gönderilemedi — hosting e-posta ayarlarını kontrol edin.', $ok ? 'ok' : 'err');
        go('p=subscribers');

    case 'delete':
        $email = (string)($_POST['email'] ?? '');
        sub_delete($email);
        log_event('subscribe', $email . ' silindi (KVKK talebi / yönetici)');
        flash('Abone kaydı silindi.');
        go('p=subscribers');
    }
}

function export_subscribers(): void
{
    $only = (string)($_GET['only'] ?? '');
    $rows = [['E-posta', 'Ad', 'Telefon', 'Durum', 'Kayıt tarihi', 'Onay tarihi', 'Kaynak', 'Onay metni', 'IP (özet)']];
    foreach (subs_load() as $s) {
        if ($only === 'confirmed' && ($s['status'] ?? '') !== 'confirmed') continue;
        $rows[] = [
            $s['email'] ?? '', $s['name'] ?? '', $s['phone'] ?? '', sub_status_label((string)($s['status'] ?? '')),
            !empty($s['created']) ? date('d.m.Y H:i', strtotime((string)$s['created'])) : '',
            !empty($s['confirmed_at']) ? date('d.m.Y H:i', strtotime((string)$s['confirmed_at'])) : '',
            $s['source'] ?? '', $s['consent'] ?? '', $s['ip'] ?? '',
        ];
    }
    csv_download(($only === 'confirmed' ? 'onayli-aboneler-' : 'aboneler-') . date('Y-m-d') . '.csv', $rows);
}

function render_subscribers(array $CFG): void
{
    $subs = subs_load();
    $fs = (string)($_GET['s'] ?? '');
    $counts = ['confirmed' => 0, 'pending' => 0, 'unsubscribed' => 0];
    foreach ($subs as $s) { $k = (string)($s['status'] ?? 'pending'); $counts[$k] = ($counts[$k] ?? 0) + 1; }
    $rows = $fs === '' ? $subs : array_values(array_filter($subs, fn($s) => ($s['status'] ?? '') === $fs));

    echo '<div class="bar"><div><h1>Aboneler</h1><div class="muted">' . count($subs) . ' kayıt · ' . (int)$counts['confirmed'] . ' onaylı · ' . (int)$counts['pending'] . ' onay bekliyor</div></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap">'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'subscribers', 'csv' => 1, 'only' => 'confirmed']) . '">Onaylı listeyi indir (İYS)</a>'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'subscribers', 'csv' => 1]) . '">Tüm kayıtlar (CSV)</a></div></div>';

    echo '<div class="flash info">Ticari elektronik ileti göndermeden önce onaylı alıcılarınızı <b>İleti Yönetim Sistemi’ne (iys.org.tr)</b> yüklemeniz yasal zorunluluktur. '
        . 'Onay kaydı olmayan adreslere ileti göndermeyin; her iletide çıkış (ret) bağlantısı bulunmalıdır. '
        . 'Abonelerinizin çıkış bağlantısı: <code>' . h(site_url('/abonelik/?cikis=TOKEN')) . '</code></div>';

    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="add"><h2>Elle abone ekle</h2>'
        . '<div class="grid g4" style="align-items:end">'
        . '<div><label>E-posta *</label><input type="email" name="email" required></div>'
        . '<div><label>Ad soyad</label><input type="text" name="name" maxlength="80"></div>'
        . '<div><label>Telefon</label><input type="text" name="phone" maxlength="20" placeholder="0532 123 45 67"></div>'
        . '<div><label>Onay kaynağı</label><input type="text" name="source" maxlength="80" placeholder="örn. mağazada imzalı form"></div>'
        . '</div>'
        . '<label class="chk"><input type="checkbox" name="consent" value="1" required> Bu kişiden ticari elektronik ileti için açık rıza alındığını ve kaydının bulunduğunu beyan ederim.</label>'
        . '<button class="btn amber" style="margin-top:6px">Aboneyi ekle</button></form>';

    echo '<div class="card" style="padding:14px 16px"><div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">'
        . '<a class="btn ' . ($fs === '' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'subscribers']) . '">Tümü (' . count($subs) . ')</a>';
    foreach (['confirmed', 'pending', 'unsubscribed'] as $k) {
        echo '<a class="btn ' . ($fs === $k ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'subscribers', 's' => $k]) . '">' . h(sub_status_label($k)) . ' (' . (int)($counts[$k] ?? 0) . ')</a>';
    }
    echo '</div><div style="overflow-x:auto"><table><thead><tr><th>E-posta</th><th>Ad</th><th class="hide-m">Kaynak</th><th>Durum</th><th class="hide-m">Tarih</th><th>İşlemler</th></tr></thead><tbody>';
    foreach ($rows as $s) {
        $st = (string)($s['status'] ?? 'pending');
        $color = ['confirmed' => '#e8f7ee', 'pending' => '#fff1d6', 'unsubscribed' => '#f1f1f1'][$st] ?? '#eef1f7';
        $fg = ['confirmed' => '#11602f', 'pending' => '#92400e', 'unsubscribed' => '#777'][$st] ?? '#22355f';
        echo '<tr><td><a href="mailto:' . h((string)$s['email']) . '">' . h((string)$s['email']) . '</a>'
            . (!empty($s['phone']) ? '<div class="muted">' . h((string)$s['phone']) . '</div>' : '') . '</td>'
            . '<td>' . h((string)($s['name'] ?? '')) . '</td>'
            . '<td class="hide-m muted">' . h((string)($s['source'] ?? '')) . '</td>'
            . '<td>' . badge(sub_status_label($st), $color, $fg) . '</td>'
            . '<td class="hide-m muted">' . h(!empty($s['created']) ? date('d.m.Y', strtotime((string)$s['created'])) : '') . '</td>'
            . '<td><div class="row-actions">';
        if ($st !== 'confirmed') {
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="status"><input type="hidden" name="token" value="' . h((string)$s['token']) . '"><input type="hidden" name="status" value="confirmed"><button class="btn ghost sm">Onayla</button></form>';
        }
        if ($st === 'pending') {
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="resend"><input type="hidden" name="token" value="' . h((string)$s['token']) . '"><button class="btn ghost sm">Onay e-postası</button></form>';
        }
        if ($st !== 'unsubscribed') {
            echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="status"><input type="hidden" name="token" value="' . h((string)$s['token']) . '"><input type="hidden" name="status" value="unsubscribed"><button class="btn ghost sm">Çıkar</button></form>';
        }
        echo '<form method="post" onsubmit="return confirm(\'Kayıt tamamen silinsin mi? (KVKK silme talebi)\')">' . csrf_field()
            . '<input type="hidden" name="do" value="delete"><input type="hidden" name="email" value="' . h((string)$s['email']) . '"><button class="btn red sm">Sil</button></form>'
            . '</div></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="6" class="muted" style="padding:22px">Henüz abone yok. Sitedeki bülten formu, kayıtları buraya düşürür.</td></tr>';
    echo '</tbody></table></div></div>';
}
