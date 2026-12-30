<?php
// Commandes : création, statuts, expédition (Yurtiçi Kargo), stock.
defined('YOM_LIB') || exit;

function order_statuses(): array
{
    return [
        'payment'   => ['Ödeme bekleniyor',    '#b45309'],
        'new'       => ['Yeni sipariş',        '#2c4178'],
        'confirmed' => ['Onaylandı',           '#1d4ed8'],
        'preparing' => ['Hazırlanıyor',        '#b45309'],
        'shipped'   => ['Kargoya verildi',     '#0e7490'],
        'delivered' => ['Teslim edildi',       '#16a34a'],
        'cancelled' => ['İptal edildi',        '#6b7280'],
        'returned'  => ['İade / cayma',        '#9333ea'],
        'refunded'  => ['Ücret iade edildi',   '#be185d'],
    ];
}
function status_label(string $s): string { return order_statuses()[$s][0] ?? $s; }
function status_color(string $s): string { return order_statuses()[$s][1] ?? '#6b7280'; }

function payment_methods(): array
{
    $p = cfg('payment');
    $out = [];
    if (pay_enabled())          $out['kart']   = 'Kredi / banka kartı ile online ödeme (3D Secure)';
    if (!empty($p['transfer'])) $out['havale'] = 'Havale / EFT ile ödeme';
    if (!empty($p['cod']))      $out['kapida'] = 'Kapıda ödeme (nakit / kart)';
    if (!empty($p['store']))    $out['magaza'] = 'Mağazadan teslim alırken ödeme';
    return $out;
}
function payment_label(string $m): string
{
    $known = ['kart' => 'Kredi / banka kartı (3D Secure)', 'havale' => 'Havale / EFT', 'kapida' => 'Kapıda ödeme', 'magaza' => 'Mağazada ödeme'];
    return payment_methods()[$m] ?? ($known[$m] ?? $m);
}
function delivery_label(string $m): string { return $m === 'pickup' ? 'Mağazadan teslim alma (Kepez / Antalya)' : (string)cfg('shipping.carrier') . ' ile adrese teslim'; }

function orders_load(): array
{
    $l = read_json(ORDERS_FILE) ?? [];
    return array_values(array_filter($l, 'is_array'));
}
function orders_save(array $list): void { write_json(ORDERS_FILE, array_values($list)); }

function order_find(string $no): ?array
{
    foreach (orders_load() as $o) if (($o['no'] ?? '') === $no) return $o;
    return null;
}

function order_new_no(): string
{
    $prefix = (string)cfg('store.order_prefix', 'YOM');
    $period = date('ym');
    $n = next_counter('order', $period);
    return sprintf('%s-%s-%04d', $prefix, $period, $n);
}

/**
 * Calcule le total d'une commande.
 * $lines : [['p' => produit normalisé, 'qty' => int], ...]
 */
function order_totals(array $lines, string $delivery, string $payment): array
{
    $sub = 0.0; $listSub = 0.0; $freeShipAll = count($lines) > 0;
    foreach ($lines as $l) {
        $pr = pricing($l['p']);
        $sub += $pr['final'] * $l['qty'];
        $listSub += $pr['base'] * $l['qty'];
        if (!$l['p']['free_ship']) $freeShipAll = false;
    }
    $ship = 0.0;
    if ($delivery !== 'pickup') {
        $fee = (float)cfg('shipping.fee', 0);
        $freeOver = (float)cfg('shipping.free_over', 0);
        $ship = ($freeShipAll || ($freeOver > 0 && $sub >= $freeOver)) ? 0.0 : $fee;
    }
    $cod = ($payment === 'kapida') ? (float)cfg('payment.cod_fee', 0) : 0.0;
    $total = round($sub + $ship + $cod, 2);
    $kdv = (int)cfg('store.kdv', 20);
    return [
        'items_list'  => round($listSub, 2),
        'items'       => round($sub, 2),
        'discount'    => round($listSub - $sub, 2),
        'shipping'    => round($ship, 2),
        'cod_fee'     => round($cod, 2),
        'total'       => $total,
        'kdv_rate'    => $kdv,
        'kdv_amount'  => round($total - $total / (1 + $kdv / 100), 2),
        'free_over'   => (float)cfg('shipping.free_over', 0),
        'free_missing'=> max(0.0, round((float)cfg('shipping.free_over', 0) - $sub, 2)),
    ];
}

/** Transforme un panier [id => qty] en lignes valides + problèmes rencontrés. */
function cart_lines(array $cart): array
{
    $products = load_products();
    $byId = [];
    foreach ($products as $p) $byId[$p['id']] = $p;
    $lines = []; $issues = [];
    foreach ($cart as $id => $qty) {
        $id = (string)$id; $qty = (int)$qty;
        if ($qty <= 0) continue;
        $p = $byId[$id] ?? null;
        if (!$p || !$p['active']) { $issues[] = 'Ürün artık satışta değil ve sepetten çıkarıldı.'; continue; }
        if (!satilabilir($p)) {
            // Fiyatı girilmemiş ürün sipariş edilemez; sepete elle eklenmiş olsa bile çıkarılır.
            $issues[] = '“' . $p['name']['tr'] . '” için fiyat girilmemiş; sipariş vermek yerine bizi arayın.';
            continue;
        }
        $max = max_qty($p);
        if ($max <= 0) { $issues[] = '“' . $p['name']['tr'] . '” stokta kalmadı, sepetten çıkarıldı.'; continue; }
        if ($qty > $max) { $issues[] = '“' . $p['name']['tr'] . '” için en fazla ' . $max . ' adet sipariş verebilirsiniz.'; $qty = $max; }
        $lines[] = ['p' => $p, 'qty' => $qty];
    }
    return [$lines, $issues];
}

/** Enregistre la commande, décrémente le stock, renvoie la commande créée. */
function order_create(array $data): array
{
    return with_lock('orders', function () use ($data) {
        $order = [
            'no'        => order_new_no(),
            'token'     => new_token(16),
            'created'   => date('c'),
            'account_id'=> (string)($data['account_id'] ?? ''),
            'status'    => (string)($data['status'] ?? 'new'),
            'items'     => $data['items'],
            'totals'    => $data['totals'],
            'customer'  => $data['customer'],
            'delivery'  => $data['delivery'],
            'payment'   => $data['payment'],
            'shipment'  => ['carrier' => (string)cfg('shipping.carrier'), 'tracking' => '', 'sent_at' => ''],
            'stock_done'=> empty($data['defer_stock']),
            'consents'  => $data['consents'],
            'note'      => (string)($data['note'] ?? ''),
            'admin_note'=> '',
            'history'   => [['at' => date('c'), 'status' => (string)($data['status'] ?? 'new'), 'note' => 'Sipariş internet sitesinden alındı.']],
        ];
        $list = orders_load();
        array_unshift($list, $order);
        orders_save($list);

        if (!empty($data['defer_stock'])) {      // carte : le stock est décrémenté après paiement
            log_event('order', $order['no'] . ' · kart ödemesi bekleniyor');
            return $order;
        }

        // Décrémentation du stock suivi
        $products = load_products();
        $changed = false;
        foreach ($order['items'] as $it) {
            $i = product_index($products, (string)$it['id']);
            if ($i === null || !$products[$i]['track_stock']) continue;
            $products[$i]['stock'] = max(0, $products[$i]['stock'] - (int)$it['qty']);
            $changed = true;
        }
        if ($changed) save_products($products);

        log_event('order', $order['no'] . ' · ' . money($order['totals']['total']) . ' ₺ · ' . $order['customer']['name']);
        return $order;
    });
}

function order_update(string $no, callable $fn): ?array
{
    return with_lock('orders', function () use ($no, $fn) {
        $list = orders_load();
        foreach ($list as $i => $o) {
            if (($o['no'] ?? '') !== $no) continue;
            $list[$i] = $fn($o);
            orders_save($list);
            return $list[$i];
        }
        return null;
    });
}

function order_set_status(string $no, string $status, string $note = ''): ?array
{
    if (!isset(order_statuses()[$status])) return null;
    return order_update($no, function (array $o) use ($status, $note) {
        $o['status'] = $status;
        $o['history'][] = ['at' => date('c'), 'status' => $status, 'note' => $note];
        return $o;
    });
}

/** Remet en stock les articles d'une commande annulée / retournée. */
function order_restock(string $no): void
{
    $o = order_find($no);
    if (!$o || !empty($o['restocked']) || ($o['stock_done'] ?? true) === false) return;
    $products = load_products();
    $changed = false;
    foreach ((array)($o['items'] ?? []) as $it) {
        $i = product_index($products, (string)$it['id']);
        if ($i === null || !$products[$i]['track_stock']) continue;
        $products[$i]['stock'] += (int)$it['qty'];
        $changed = true;
    }
    if ($changed) save_products($products);
    order_update($no, function (array $x) { $x['restocked'] = true; return $x; });
}

function order_public_url(array $o): string
{
    return site_url('/siparis-takip/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode($o['token']));
}

/** Validation d'un numéro de téléphone turc → format 05XX XXX XX XX. */
function phone_tr(string $s): ?string
{
    $d = preg_replace('/\D+/', '', $s) ?? '';
    if (str_starts_with($d, '90')) $d = substr($d, 2);
    if (strlen($d) === 10 && $d[0] === '5') $d = '0' . $d;
    if (strlen($d) !== 11 || !str_starts_with($d, '05')) return null;
    return substr($d, 0, 4) . ' ' . substr($d, 4, 3) . ' ' . substr($d, 7, 2) . ' ' . substr($d, 9, 2);
}

function tr_cities(): array
{
    // Tek kaynak: api/adres/iller.json (PTT). Dosya okunamazsa boş döner ve
    // il alanı serbest metin gibi davranır.
    $out = array_map(fn($x) => (string)$x[1], adres_iller());
    return $out;
}

/**
 * Détail complet d'une commande (carte HTML).
 * Partagé par /siparis-takip/ et par l'espace client /hesap/.
 */
function order_detail_html(array $o): string
{
    $steps = ['new', 'confirmed', 'preparing', 'shipped', 'delivered'];
    $idx = array_search((string)$o['status'], $steps, true);
    $h = '<div class="card"><h1>Sipariş ' . e((string)$o['no']) . '</h1>'
        . '<p class="muted">' . e(date('d.m.Y H:i', strtotime((string)$o['created']))) . ' · '
        . '<span class="badge" style="background:' . e(status_color((string)$o['status'])) . ';color:#fff">' . e(status_label((string)$o['status'])) . '</span></p>';

    if ($idx !== false) {
        $h .= '<ol class="steps">';
        foreach ($steps as $i => $st) $h .= '<li class="' . ($i < $idx ? 'done' : ($i === $idx ? 'on' : '')) . '">' . e(status_label($st)) . '</li>';
        $h .= '</ol>';
    }

    $track = trim((string)($o['shipment']['tracking'] ?? ''));
    if ($track !== '') {
        $link = tracking_link($track);
        $h .= '<div class="flash info"><b>' . e((string)$o['shipment']['carrier']) . ' takip no:</b> ' . e($track)
            . ($link ? ' · <a href="' . e($link) . '" target="_blank" rel="noopener">Gönderiyi sorgula ↗</a>' : '') . '</div>';
    }

    $yazilir = yorumlanabilir($o);
    $yazilan = $yazilir ? siparis_yorumlari((string)$o['no']) : [];
    $h .= '<table class="items">';
    foreach ((array)$o['items'] as $it) {
        $h .= '<tr><td><b>' . e((string)$it['name']) . '</b>' . ((string)$it['size'] !== '' ? '<div class="muted">' . e((string)$it['size']) . '</div>' : '')
            . (($dn = depozito_notu((float)($it['deposit'] ?? 0))) !== '' ? '<div class="muted">' . e($dn) . '</div>' : '')
            . (isset($yazilir[(string)$it['id']]) ? '<div style="margin-top:8px"><a class="btn ' . (isset($yazilan[(string)$it['id']]) ? 'ghost' : 'amber') . ' sm" href="' . e(yorum_url($o, (string)$it['id'])) . '">'
                . (isset($yazilan[(string)$it['id']]) ? 'Yorumunuzu görün' : '★ Ürünü değerlendir') . '</a></div>' : '') . '</td>'
            . '<td style="text-align:center">' . (int)$it['qty'] . ' adet</td>'
            . '<td style="text-align:right"><b>' . e(money_tl((float)$it['line'])) . '</b></td></tr>';
    }
    $h .= '</table>';

    $t = $o['totals'];
    $h .= '<div style="max-width:360px;margin-left:auto;margin-top:12px">'
        . '<div class="sum"><span>Ara toplam</span><span>' . e(money_tl((float)((($t['discount'] ?? 0) > 0) ? ($t['items_list'] ?? $t['items']) : $t['items']))) . '</span></div>'
        . ((($t['discount'] ?? 0) > 0) ? '<div class="sum" style="color:#11602f"><span>İndirim</span><span>−' . e(money_tl((float)$t['discount'])) . '</span></div>' : '')
        . '<div class="sum"><span>Kargo</span><span>' . ((float)$t['shipping'] > 0 ? e(money_tl((float)$t['shipping'])) : 'Ücretsiz') . '</span></div>'
        . ((float)($t['cod_fee'] ?? 0) > 0 ? '<div class="sum"><span>Kapıda ödeme</span><span>' . e(money_tl((float)$t['cod_fee'])) . '</span></div>' : '')
        . '<div class="sum" style="border-top:1px solid var(--line);padding-top:10px"><b>Toplam</b><b>' . e(money_tl((float)$t['total'])) . '</b></div></div>';

    $h .= '<div class="grid g2" style="margin-top:20px">'
        . '<div><h3 style="margin-top:0">Teslimat</h3><p class="muted">' . e(delivery_label((string)$o['delivery']['method'])) . '<br>'
        . ((string)$o['delivery']['method'] === 'pickup' ? e((string)cfg('company.address'))
            : nl2br(e(adres_satiri((array)$o['delivery'], "\n"))))
        . '</p></div>'
        . '<div><h3 style="margin-top:0">Ödeme</h3><p class="muted">' . e(payment_label((string)$o['payment']['method'])) . '</p></div>'
        . '</div>';

    $h .= '<h3>Sipariş geçmişi</h3><ul class="muted">';
    foreach (array_reverse((array)$o['history']) as $hi) {
        $h .= '<li>' . e(date('d.m.Y H:i', strtotime((string)$hi['at']))) . ' — ' . e(status_label((string)$hi['status']))
            . (trim((string)($hi['note'] ?? '')) !== '' ? ' · ' . e((string)$hi['note']) : '') . '</li>';
    }
    $h .= '</ul>';

    $h .= '<p class="muted">Siparişinizle ilgili her konuda ' . e((string)cfg('company.phone')) . ' veya ' . e((string)cfg('company.email')) . ' üzerinden bize ulaşabilirsiniz. '
        . 'İade ve cayma hakkınız için <a href="/yasal/?s=iade">İptal, İade ve Cayma Hakkı</a> sayfasına bakın.</p></div>';
    return $h;
}
