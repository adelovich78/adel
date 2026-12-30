<?php
// Siparişler : liste, detay, durum güncelleme, Yurtiçi Kargo takip no, iade/iptal.
defined('YOM_ADMIN') || exit;

function handle_orders(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');
    $no = trim((string)($_POST['no'] ?? ''));
    if ($no === '' && in_array($do, ['status', 'ship', 'note', 'paid', 'delete'], true)) throw new RuntimeException('Sipariş bulunamadı.');

    switch ($do) {

    case 'status':
        $st = (string)($_POST['status'] ?? '');
        $note = trim((string)($_POST['note'] ?? ''));
        if (!isset(order_statuses()[$st])) throw new RuntimeException('Geçersiz sipariş durumu.');
        $o = order_set_status($no, $st, $note);
        if (!$o) throw new RuntimeException('Sipariş bulunamadı.');
        if (in_array($st, ['cancelled', 'returned'], true) && !empty($_POST['restock'])) {
            order_restock($no);
            $o = order_find($no);
        }
        $sent = false;
        if (!empty($_POST['notify'])) $sent = mail_order_status($o, $note);
        flash('Durum “' . h(status_label($st)) . '” olarak güncellendi.' . (!empty($_POST['notify']) ? ($sent ? ' Müşteriye e-posta gönderildi.' : ' <b>E-posta gönderilemedi</b> — hosting e-posta ayarlarını kontrol edin.') : ''), !empty($_POST['notify']) && !$sent ? 'err' : 'ok');
        go('p=order&no=' . urlencode($no));

    case 'ship':
        $track = trim((string)($_POST['tracking'] ?? ''));
        $carrier = trim((string)($_POST['carrier'] ?? '')) ?: (string)cfg('shipping.carrier');
        if ($track === '') throw new RuntimeException('Kargo takip numarasını girin.');
        if (!preg_match('/^[A-Za-z0-9\-\/ ]{4,40}$/', $track)) throw new RuntimeException('Takip numarası yalnızca harf, rakam ve tire içerebilir.');
        $o = order_update($no, function (array $o) use ($track, $carrier) {
            $o['shipment'] = ['carrier' => $carrier, 'tracking' => $track, 'sent_at' => date('c')];
            $o['status'] = 'shipped';
            $o['history'][] = ['at' => date('c'), 'status' => 'shipped', 'note' => $carrier . ' · takip no ' . $track];
            return $o;
        });
        if (!$o) throw new RuntimeException('Sipariş bulunamadı.');
        $sent = !empty($_POST['notify']) ? mail_order_status($o) : false;
        flash('Kargo bilgisi kaydedildi.' . (!empty($_POST['notify']) ? ($sent ? ' Takip numarası müşteriye e-posta ile gönderildi.' : ' <b>E-posta gönderilemedi.</b>') : ''), !empty($_POST['notify']) && !$sent ? 'err' : 'ok');
        go('p=order&no=' . urlencode($no));

    case 'note':
        order_update($no, function (array $o) { $o['admin_note'] = mb_substr(trim((string)($_POST['admin_note'] ?? '')), 0, 2000); return $o; });
        flash('Not kaydedildi.');
        go('p=order&no=' . urlencode($no));

    case 'paid':
        $o = order_update($no, function (array $o) {
            $o['payment']['paid'] = empty($o['payment']['paid']);
            $o['history'][] = ['at' => date('c'), 'status' => $o['status'], 'note' => $o['payment']['paid'] ? 'Ödeme alındı olarak işaretlendi.' : 'Ödeme işareti kaldırıldı.'];
            return $o;
        });
        flash($o && !empty($o['payment']['paid']) ? 'Sipariş “ödendi” olarak işaretlendi.' : 'Ödeme işareti kaldırıldı.');
        go('p=order&no=' . urlencode($no));

    case 'delete':
        with_lock('orders', function () use ($no) {
            $list = array_values(array_filter(orders_load(), fn($o) => ($o['no'] ?? '') !== $no));
            orders_save($list);
        });
        log_event('order', $no . ' silindi (yönetici)');
        flash('Sipariş kaydı silindi. Yasal saklama yükümlülüğünüzü (fatura ve ticari defterler) unutmayın.');
        go('p=orders');
    }
}

function export_orders(): void
{
    $rows = [['Sipariş no', 'Tarih', 'Durum', 'Müşteri', 'Telefon', 'E-posta', 'Teslimat', 'İl', 'İlçe', 'Adres',
        'Ödeme', 'Ödendi', 'Ara toplam', 'İndirim', 'Kargo', 'Kapıda ödeme', 'Toplam', 'KDV', 'Kargo firması', 'Takip no', 'Ürünler', 'Müşteri notu']];
    foreach (orders_load() as $o) {
        $items = [];
        foreach ((array)$o['items'] as $it) $items[] = $it['qty'] . ' × ' . $it['name'];
        $t = $o['totals'];
        $rows[] = [
            $o['no'], date('d.m.Y H:i', strtotime((string)$o['created'])), status_label((string)$o['status']),
            $o['customer']['name'], $o['customer']['phone'], $o['customer']['email'],
            delivery_label((string)$o['delivery']['method']), $o['delivery']['city'] ?? '', $o['delivery']['district'] ?? '', $o['delivery']['address'] ?? '',
            payment_label((string)$o['payment']['method']), !empty($o['payment']['paid']) ? 'evet' : 'hayır',
            money((float)$t['items']), money((float)($t['discount'] ?? 0)), money((float)$t['shipping']), money((float)($t['cod_fee'] ?? 0)),
            money((float)$t['total']), money((float)($t['kdv_amount'] ?? 0)),
            $o['shipment']['carrier'] ?? '', $o['shipment']['tracking'] ?? '', implode(' | ', $items), $o['note'] ?? '',
        ];
    }
    csv_download('siparisler-' . date('Y-m-d') . '.csv', $rows);
}

function render_orders(array $CFG): void
{
    $all = orders_load();
    $fs = (string)($_GET['s'] ?? '');
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')), 'UTF-8');
    $counts = [];
    foreach ($all as $o) $counts[$o['status']] = ($counts[$o['status']] ?? 0) + 1;

    $rows = array_values(array_filter($all, function ($o) use ($fs, $q) {
        if ($fs !== '' && ($o['status'] ?? '') !== $fs) return false;
        if ($q === '') return true;
        $hay = mb_strtolower($o['no'] . ' ' . $o['customer']['name'] . ' ' . $o['customer']['phone'] . ' ' . $o['customer']['email'] . ' ' . ($o['shipment']['tracking'] ?? ''), 'UTF-8');
        return str_contains($hay, $q);
    }));

    $today = array_filter($all, fn($o) => date('Y-m-d', strtotime((string)$o['created'])) === date('Y-m-d'));
    $open = array_filter($all, fn($o) => in_array($o['status'], ['new', 'confirmed', 'preparing'], true));
    $revenue = 0.0;
    foreach ($all as $o) if (!in_array($o['status'], ['cancelled', 'refunded'], true)) $revenue += (float)$o['totals']['total'];

    echo '<div class="bar"><div><h1>Siparişler</h1><div class="muted">' . count($all) . ' sipariş · bugün ' . count($today) . ' · işlem bekleyen ' . count($open) . '</div></div>'
        . '<div style="display:flex;gap:8px"><a class="btn ghost" href="' . admin_url(['p' => 'orders', 'csv' => 1]) . '">CSV indir</a></div></div>';

    echo '<div class="kpis">'
        . '<div class="kpi"><b>' . count($open) . '</b><span>İşlem bekleyen sipariş</span></div>'
        . '<div class="kpi"><b>' . h(money($revenue)) . ' ₺</b><span>Toplam ciro (iptaller hariç)</span></div>'
        . '<div class="kpi"><b>' . count(array_filter($all, fn($o) => $o['status'] === 'shipped')) . '</b><span>Kargoda</span></div>'
        . '<div class="kpi"><b>' . count(array_filter($all, fn($o) => $o['status'] === 'delivered')) . '</b><span>Teslim edildi</span></div>'
        . '</div>';

    echo '<div class="card" style="padding:14px 16px"><div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">'
        . '<a class="btn ' . ($fs === '' ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'orders']) . '">Tümü (' . count($all) . ')</a>';
    foreach (order_statuses() as $k => [$label, $color]) {
        echo '<a class="btn ' . ($fs === $k ? '' : 'ghost') . ' sm" href="' . admin_url(['p' => 'orders', 's' => $k]) . '">' . h($label) . ' (' . (int)($counts[$k] ?? 0) . ')</a>';
    }
    echo '</div>'
        . '<form method="get" style="margin-bottom:10px;display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="p" value="orders">'
        . ($fs !== '' ? '<input type="hidden" name="s" value="' . h($fs) . '">' : '')
        . '<input type="text" name="q" value="' . h((string)($_GET['q'] ?? '')) . '" placeholder="Sipariş no, ad, telefon, e-posta veya takip no…" style="max-width:420px">'
        . '<button class="btn ghost sm">Ara</button></form>';

    echo '<div style="overflow-x:auto"><table><thead><tr><th>Sipariş</th><th>Müşteri</th><th class="hide-m">Teslimat</th><th>Tutar</th><th>Ödeme</th><th>Durum</th><th></th></tr></thead><tbody>';
    foreach ($rows as $o) {
        $st = (string)$o['status'];
        echo '<tr><td><b>' . h($o['no']) . '</b><div class="muted">' . h(date('d.m.Y H:i', strtotime((string)$o['created']))) . '</div></td>'
            . '<td>' . h($o['customer']['name']) . '<div class="muted">' . h($o['customer']['phone']) . '</div></td>'
            . '<td class="hide-m">' . h($o['delivery']['method'] === 'pickup' ? 'Mağazadan teslim' : (($o['delivery']['city'] ?? '') . ' / ' . ($o['delivery']['district'] ?? ''))) . '</td>'
            . '<td><b>' . h(money((float)$o['totals']['total'])) . ' ₺</b></td>'
            . '<td>' . h(payment_label((string)$o['payment']['method'])) . '<div class="muted">' . (!empty($o['payment']['paid']) ? '✔ ödendi' : 'bekliyor') . '</div></td>'
            . '<td>' . badge(status_label($st), status_color($st), '#fff') . '</td>'
            . '<td><a class="btn ghost sm" href="' . admin_url(['p' => 'order', 'no' => $o['no']]) . '">Aç</a></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="7" class="muted" style="padding:22px">Bu filtreye uyan sipariş yok.</td></tr>';
    echo '</tbody></table></div></div>';
}

function render_order(array $CFG): void
{
    $no = (string)($_GET['no'] ?? '');
    $o = order_find($no);
    if (!$o) { echo '<div class="card"><h1>Sipariş bulunamadı</h1><p><a class="btn ghost" href="' . admin_url(['p' => 'orders']) . '">Siparişlere dön</a></p></div>'; return; }

    $st = (string)$o['status'];
    $cu = $o['customer']; $d = $o['delivery']; $t = $o['totals'];
    echo '<div class="bar"><div><h1>' . h($o['no']) . ' ' . badge(status_label($st), status_color($st), '#fff') . '</h1>'
        . '<div class="muted">' . h(date('d.m.Y H:i', strtotime((string)$o['created']))) . ' · ' . h(payment_label((string)$o['payment']['method']))
        . ' · ' . (!empty($o['payment']['paid']) ? 'ödendi' : 'ödeme bekliyor') . '</div></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap">'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'orders']) . '">← Siparişler</a>'
        . '<a class="btn ghost" href="/siparis-takip/?no=' . urlencode($o['no']) . '&t=' . urlencode((string)$o['token']) . '" target="_blank" rel="noopener">Müşteri görünümü ↗</a>'
        . '<a class="btn" href="#" onclick="window.print();return false">Yazdır</a></div></div>';

    echo '<div class="grid" style="grid-template-columns:1.6fr 1fr">';

    // ----- Colonne principale -----
    echo '<div>';
    echo '<div class="card"><h2>Ürünler</h2><table><thead><tr><th>Ürün</th><th>Adet</th><th>Birim</th><th style="text-align:right">Tutar</th></tr></thead><tbody>';
    foreach ((array)$o['items'] as $it) {
        echo '<tr><td><b>' . h($it['name']) . '</b><div class="muted">' . h(trim(($it['size'] ?? '') . ($it['sku'] ? ' · ' . $it['sku'] : ''), ' ·'))
            . (!empty($it['no_return']) ? ' · <i>cayma hakkı dışı</i>' : '') . '</div>'
            . (($it['deposit'] ?? 0) > 0 ? '<div class="muted">Depozito: ' . h(money((float)$it['deposit'])) . ' ₺ (eski akü gelince iade)</div>' : '') . '</td>'
            . '<td>' . (int)$it['qty'] . '</td>'
            . '<td>' . h(money((float)$it['unit'])) . ' ₺' . (($it['list'] ?? 0) > ($it['unit'] ?? 0) ? '<div class="muted"><s>' . h(money((float)$it['list'])) . ' ₺</s></div>' : '') . '</td>'
            . '<td style="text-align:right"><b>' . h(money((float)$it['line'])) . ' ₺</b></td></tr>';
    }
    echo '</tbody></table>'
        . '<div style="max-width:340px;margin-left:auto;margin-top:14px">'
        . '<div class="bar" style="margin:0"><span class="muted">Ara toplam</span><span>' . h(money((float)(($t['discount'] ?? 0) > 0 ? ($t['items_list'] ?? $t['items']) : $t['items']))) . ' ₺</span></div>'
        . (($t['discount'] ?? 0) > 0 ? '<div class="bar" style="margin:0"><span class="muted">İndirim</span><span>−' . h(money((float)$t['discount'])) . ' ₺</span></div>' : '')
        . '<div class="bar" style="margin:0"><span class="muted">Kargo</span><span>' . h(money((float)$t['shipping'])) . ' ₺</span></div>'
        . (($t['cod_fee'] ?? 0) > 0 ? '<div class="bar" style="margin:0"><span class="muted">Kapıda ödeme</span><span>' . h(money((float)$t['cod_fee'])) . ' ₺</span></div>' : '')
        . '<div class="bar" style="margin:6px 0 0;border-top:1px solid var(--line);padding-top:8px"><b>Toplam</b><b>' . h(money((float)$t['total'])) . ' ₺</b></div>'
        . '<div class="muted" style="text-align:right">İçindeki KDV (%' . (int)($t['kdv_rate'] ?? 20) . '): ' . h(money((float)($t['kdv_amount'] ?? 0))) . ' ₺</div>'
        . '</div></div>';

    // Kargo
    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="ship"><input type="hidden" name="no" value="' . h($o['no']) . '">'
        . '<h2>Kargo bilgisi</h2><div class="grid g3" style="align-items:end">'
        . '<div><label>Kargo firması</label><input type="text" name="carrier" value="' . h($o['shipment']['carrier'] ?: (string)cfg('shipping.carrier')) . '"></div>'
        . '<div><label>Takip numarası</label><input type="text" name="tracking" value="' . h($o['shipment']['tracking'] ?? '') . '" placeholder="örn. 1234567890"></div>'
        . '<div><button class="btn amber">Kaydet ve kargoya verildi yap</button></div></div>'
        . '<label class="chk"><input type="checkbox" name="notify" value="1" checked> Müşteriye takip numarasını e-posta ile gönder</label>';
    if (trim((string)($o['shipment']['tracking'] ?? '')) !== '') {
        $link = tracking_link((string)$o['shipment']['tracking']);
        if ($link) echo '<p class="muted">Takip bağlantısı: <a href="' . h($link) . '" target="_blank" rel="noopener">' . h($link) . '</a></p>';
    }
    echo '</form>';

    // Durum
    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="status"><input type="hidden" name="no" value="' . h($o['no']) . '">'
        . '<h2>Durumu güncelle</h2><div class="grid g2" style="align-items:end">'
        . '<div><label>Yeni durum</label><select name="status">';
    foreach (order_statuses() as $k => [$label]) echo '<option value="' . h($k) . '"' . ($k === $st ? ' selected' : '') . '>' . h($label) . '</option>';
    echo '</select></div>'
        . '<div><label>Müşteriye not (isteğe bağlı)</label><input type="text" name="note" maxlength="300" placeholder="örn. Ürününüz yarın kargoya verilecek."></div>'
        . '</div>'
        . '<label class="chk"><input type="checkbox" name="notify" value="1" checked> Müşteriye bilgilendirme e-postası gönder</label>'
        . '<p class="muted" style="margin:2px 0 6px">“Teslim edildi” e-postasında müşteriden aldığı ürünleri değerlendirmesi de istenir.</p>'
        . '<label class="chk"><input type="checkbox" name="restock" value="1"> İptal / iade durumunda ürünleri stoğa geri ekle</label>'
        . '<button class="btn" style="margin-top:8px">Durumu kaydet</button></form>';

    // Note interne
    echo '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="do" value="note"><input type="hidden" name="no" value="' . h($o['no']) . '">'
        . '<h2>Dahili not</h2><textarea name="admin_note" maxlength="2000" placeholder="Sadece sizin göreceğiniz notlar…">' . h($o['admin_note'] ?? '') . '</textarea>'
        . '<button class="btn ghost" style="margin-top:10px">Notu kaydet</button></form>';
    echo '</div>';

    // ----- Colonne latérale -----
    echo '<div>';
    echo '<div class="card"><h2>Müşteri</h2>'
        . '<p><b>' . h($cu['name']) . '</b>' . (($cu['type'] ?? '') === 'kurumsal' ? ' ' . badge('Kurumsal') : '') . '<br>'
        . '<a href="tel:' . h(preg_replace('/\s/', '', (string)$cu['phone'])) . '">' . h($cu['phone']) . '</a><br>'
        . '<a href="mailto:' . h($cu['email']) . '">' . h($cu['email']) . '</a></p>'
        . (($cu['type'] ?? '') === 'kurumsal' ? '<p class="muted">' . h($cu['company'] ?? '') . '<br>' . h(trim(($cu['tax_office'] ?? '') . ' / ' . ($cu['tax_no'] ?? ''), ' /')) . '</p>' : '')
        . '<p><a class="btn ghost sm" href="https://wa.me/' . h(preg_replace('/\D/', '', '90' . ltrim(preg_replace('/\D/', '', (string)$cu['phone']), '0'))) . '?text=' . rawurlencode('Merhaba, ' . $o['no'] . ' numaralı siparişiniz hakkında bilgi vermek istiyoruz.') . '" target="_blank" rel="noopener">WhatsApp’tan yaz</a></p>'
        . '</div>';

    echo '<div class="card"><h2>Teslimat</h2><p>' . h(delivery_label((string)$d['method'])) . '<br>'
        . ($d['method'] === 'pickup' ? h((string)cfg('company.address'))
            : nl2br(h((string)$d['address'])) . '<br>' . h(($d['district'] ?? '') . ' / ' . ($d['city'] ?? '') . ' ' . ($d['zip'] ?? '')))
        . '</p>'
        . (trim((string)($cu['invoice_address'] ?? '')) !== '' ? '<p class="muted"><b>Fatura adresi</b><br>' . nl2br(h((string)$cu['invoice_address'])) . '</p>' : '')
        . (trim((string)($o['note'] ?? '')) !== '' ? '<p><b>Müşteri notu</b><br>' . nl2br(h((string)$o['note'])) . '</p>' : '')
        . '</div>';

    $pm = (array)$o['payment'];
    echo '<div class="card"><h2>Ödeme</h2><p>' . h(payment_label((string)$pm['method']))
        . ' · ' . (!empty($pm['paid']) ? '<b style="color:#11602f">ödendi</b>' : '<b style="color:#b45309">bekliyor</b>') . '</p>';
    if (($pm['method'] ?? '') === 'kart') {              // sanal POS ayrıntıları
        $states = ['awaiting' => 'banka sayfasına yönlendirildi', 'paid' => 'tahsil edildi', 'failed' => 'başarısız'];
        echo '<table><tbody>'
            . '<tr><th>Sağlayıcı</th><td>' . h(pay_gateways()[(string)($pm['gateway'] ?? '')] ?? (string)($pm['gateway'] ?? '—')) . '</td></tr>'
            . '<tr><th>Durum</th><td>' . h($states[(string)($pm['state'] ?? '')] ?? (string)($pm['state'] ?? '—')) . '</td></tr>'
            . (trim((string)($pm['txn'] ?? '')) !== '' ? '<tr><th>İşlem no</th><td>' . h((string)$pm['txn']) . '</td></tr>' : '')
            . (trim((string)($pm['auth'] ?? '')) !== '' ? '<tr><th>Onay kodu</th><td>' . h((string)$pm['auth']) . '</td></tr>' : '')
            . (trim((string)($pm['code'] ?? '')) !== '' ? '<tr><th>Banka kodu</th><td>' . h((string)$pm['code']) . '</td></tr>' : '')
            . (trim((string)($pm['at'] ?? '')) !== '' ? '<tr><th>Tahsilat zamanı</th><td>' . h(date('d.m.Y H:i', strtotime((string)$pm['at']))) . '</td></tr>' : '')
            . (trim((string)($pm['error'] ?? '')) !== '' ? '<tr><th>Hata</th><td style="color:#9b1c1c">' . h((string)$pm['error']) . '</td></tr>' : '')
            . '</tbody></table>';
        if (($o['status'] ?? '') === 'payment') {
            echo '<p class="muted">Müşteri banka sayfasında ödemeyi tamamlamadı. Bu siparişte <b>stok düşülmemiştir</b> ve müşteriye onay e-postası gönderilmemiştir; ödeme tamamlanırsa her ikisi de otomatik yapılır.</p>';
        }
    }
    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="paid"><input type="hidden" name="no" value="' . h($o['no']) . '">'
        . '<button class="btn ' . (!empty($pm['paid']) ? 'ghost' : 'amber') . ' sm">' . (!empty($pm['paid']) ? 'Ödeme işaretini kaldır' : 'Ödeme alındı olarak işaretle') . '</button></form></div>';

    $cs = (array)($o['consents'] ?? []);
    echo '<div class="card"><h2>Onay kayıtları</h2><p class="muted">Mesafeli Sözleşmeler Yönetmeliği ve KVKK uyarınca ispat amacıyla saklanır.</p><ul class="muted">'
        . '<li>Ön bilgilendirme formu: ' . (!empty($cs['preinfo']) ? '✔ onaylandı' : '—') . '</li>'
        . '<li>Mesafeli satış sözleşmesi: ' . (!empty($cs['contract']) ? '✔ kabul edildi' : '—') . '</li>'
        . '<li>KVKK aydınlatma metni: ' . (!empty($cs['kvkk']) ? '✔ okundu' : '—') . '</li>'
        . '<li>Ticari elektronik ileti (açık rıza): ' . (!empty($cs['marketing']) ? '✔ verildi' : 'verilmedi') . '</li>'
        . '<li>Tarih: ' . h(!empty($cs['at']) ? date('d.m.Y H:i', strtotime((string)$cs['at'])) : '—') . '</li>'
        . '<li>IP (özet): ' . h($cs['ip'] ?? '—') . '</li>'
        . '</ul>'
        . '<p><a class="btn ghost sm" href="/yasal/?s=mesafeli-satis" target="_blank" rel="noopener">Sözleşme metni</a> '
        . '<a class="btn ghost sm" href="/yasal/?s=on-bilgilendirme" target="_blank" rel="noopener">Ön bilgilendirme</a></p></div>';

    echo '<div class="card"><h2>Geçmiş</h2><ul class="muted">';
    foreach (array_reverse((array)$o['history']) as $hh) {
        echo '<li>' . h(date('d.m.Y H:i', strtotime((string)$hh['at']))) . ' — ' . h(status_label((string)$hh['status']))
            . (trim((string)($hh['note'] ?? '')) !== '' ? '<br><i>' . h((string)$hh['note']) . '</i>' : '') . '</li>';
    }
    echo '</ul></div>';

    echo '<form method="post" class="card" onsubmit="return confirm(\'Sipariş kaydı tamamen silinsin mi? Bu işlem geri alınamaz.\')">' . csrf_field()
        . '<input type="hidden" name="do" value="delete"><input type="hidden" name="no" value="' . h($o['no']) . '">'
        . '<h2>Kaydı sil</h2><p class="muted">Yalnızca KVKK silme talebi gibi zorunlu hâllerde kullanın. Fatura ve ticari defter saklama yükümlülüğü devam eder.</p>'
        . '<button class="btn red sm">Siparişi sil</button></form>';
    echo '</div></div>';
}
