<?php
// Özet ekranı : günlük durum, dikkat gerektirenler, kısayollar.
defined('YOM_ADMIN') || exit;

function handle_dashboard(array $CFG): void {}

function render_dashboard(array $CFG): void
{
    $products = load_products();
    $orders = orders_load();
    $subs = subs_load();
    $accs = acc_load();

    $open = array_values(array_filter($orders, fn($o) => in_array($o['status'] ?? '', ['new', 'confirmed', 'preparing'], true)));
    $today = array_filter($orders, fn($o) => date('Y-m-d', strtotime((string)$o['created'])) === date('Y-m-d'));
    $month = array_filter($orders, fn($o) => date('Y-m', strtotime((string)$o['created'])) === date('Y-m'));
    $revenue = 0.0;
    foreach ($month as $o) if (!in_array($o['status'], ['cancelled', 'refunded'], true)) $revenue += (float)$o['totals']['total'];
    $outs = array_values(array_filter($products, fn($p) => stock_state($p) === STOCK_OUT));
    $lows = array_values(array_filter($products, fn($p) => stock_state($p) === STOCK_LOW));
    $sales = array_values(array_filter($products, fn($p) => pricing($p)['on_sale']));
    $unpaid = array_values(array_filter($orders, fn($o) => ($o['payment']['method'] ?? '') === 'havale' && empty($o['payment']['paid']) && !in_array($o['status'], ['cancelled', 'refunded'], true)));

    echo '<div class="bar"><div><h1>Özet</h1><div class="muted">' . h(date('d.m.Y')) . ' · ' . h((string)cfg('company.brand')) . '</div></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn amber" href="' . admin_url(['p' => 'product']) . '">+ Yeni ürün</a>'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'orders']) . '">Siparişler</a></div></div>';

    echo '<div class="kpis">'
        . '<div class="kpi"><b>' . count($open) . '</b><span>İşlem bekleyen sipariş</span></div>'
        . '<div class="kpi"><b>' . count($today) . '</b><span>Bugünkü sipariş</span></div>'
        . '<div class="kpi"><b>' . h(money($revenue)) . ' ₺</b><span>Bu ayki ciro</span></div>'
        . '<div class="kpi"><b>' . count($accs) . '</b><span>Üye müşteri</span></div>'
        . '<div class="kpi"><b>' . count(array_filter($subs, fn($s) => ($s['status'] ?? '') === 'confirmed')) . '</b><span>Onaylı abone</span></div>'
        . '</div>';

    if (!cfg('store.open', true)) echo '<div class="flash err">Mağaza şu anda <b>sipariş almıyor</b>. Açmak için Ayarlar → Mağaza bölümüne gidin.</div>';
    if ($unpaid) echo '<div class="flash info">' . count($unpaid) . ' siparişte havale/EFT ödemesi bekleniyor. <a href="' . admin_url(['p' => 'orders']) . '">Listeyi aç</a></div>';
    if ($outs) echo '<div class="flash info">' . count($outs) . ' ürün stokta yok. <a href="' . admin_url(['p' => 'products', 'f' => 'out']) . '">Stokta olmayanları gör</a></div>';

    echo '<div class="grid g2">';

    echo '<div class="card"><h2>Son siparişler</h2><table><tbody>';
    foreach (array_slice($orders, 0, 8) as $o) {
        echo '<tr><td><a href="' . admin_url(['p' => 'order', 'no' => $o['no']]) . '"><b>' . h($o['no']) . '</b></a>'
            . '<div class="muted">' . h($o['customer']['name']) . ' · ' . h(date('d.m H:i', strtotime((string)$o['created']))) . '</div></td>'
            . '<td style="text-align:right">' . h(money((float)$o['totals']['total'])) . ' ₺<div>' . badge(status_label((string)$o['status']), status_color((string)$o['status']), '#fff') . '</div></td></tr>';
    }
    if (!$orders) echo '<tr><td class="muted" style="padding:18px">Henüz sipariş yok. Sipariş geldiğinde buraya düşer ve e-posta ile bildirilir.</td></tr>';
    echo '</tbody></table></div>';

    echo '<div class="card"><h2>Dikkat gerekenler</h2><table><tbody>'
        . '<tr><td>Stokta olmayan ürün</td><td style="text-align:right"><b>' . count($outs) . '</b> <a class="btn ghost sm" href="' . admin_url(['p' => 'products', 'f' => 'out']) . '">Gör</a></td></tr>'
        . '<tr><td>Stoğu azalan ürün</td><td style="text-align:right"><b>' . count($lows) . '</b> <a class="btn ghost sm" href="' . admin_url(['p' => 'products', 'f' => 'low']) . '">Gör</a></td></tr>'
        . '<tr><td>İndirimdeki ürün</td><td style="text-align:right"><b>' . count($sales) . '</b> <a class="btn ghost sm" href="' . admin_url(['p' => 'products', 'f' => 'sale']) . '">Gör</a></td></tr>'
        . '<tr><td>Onay bekleyen abone</td><td style="text-align:right"><b>' . count(array_filter($subs, fn($s) => ($s['status'] ?? '') === 'pending')) . '</b> <a class="btn ghost sm" href="' . admin_url(['p' => 'subscribers', 's' => 'pending']) . '">Gör</a></td></tr>'
        . '<tr><td>Toplam ürün</td><td style="text-align:right"><b>' . count($products) . '</b> <a class="btn ghost sm" href="' . admin_url(['p' => 'products']) . '">Gör</a></td></tr>'
        . '</tbody></table></div>';

    echo '</div>';

    echo '<div class="card"><h2>Nasıl çalışır?</h2><div class="grid g3">'
        . '<div><h3>Ürün ve fiyat</h3><p class="muted">Ürünler sayfasından ürün ekleyin, fiyat ve stok girin, indirim başlatın. Değişiklikler siteye anında yansır.</p></div>'
        . '<div><h3>Sipariş</h3><p class="muted">Müşteri sepetini doldurup <b>/siparis</b> sayfasından sözleşmeleri onaylayarak sipariş verir. Siparişler burada listelenir, kargo takip numarası girdiğinizde müşteriye e-posta gider.</p></div>'
        . '<div><h3>Yasal</h3><p class="muted">KVKK, mesafeli satış, iade ve çerez metinleri Ayarlar’daki bilgilerinizle otomatik üretilir. Ticaret unvanı, vergi ve ETBİS bilgilerini girmeyi unutmayın.</p></div>'
        . '</div></div>';
}
