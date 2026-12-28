<?php
// ============================================================
//  Tunnel de commande : panier → informations → confirmation
//  Conforme au règlement turc sur les contrats à distance
//  (information préalable + contrat acceptés avant la commande).
// ============================================================
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

shop_session_start();          // session partagée avec /hesap et /odeme

$_SESSION['cart'] ??= [];
$_SESSION['form'] ??= [];
$csrf = (string)$_SESSION['csrf'];
$me = acc_current();           // client connecté, ou null

function check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}
function redir(string $q = ''): never { header('Location: /siparis/' . $q, true, 303); exit; }

/** Champs du formulaire envoyés par le navigateur. */
function collect_form(): array
{
    return [
        'type'       => ($_POST['type'] ?? 'bireysel') === 'kurumsal' ? 'kurumsal' : 'bireysel',
        'name'       => trim((string)($_POST['name'] ?? '')),
        'phone'      => trim((string)($_POST['phone'] ?? '')),
        'email'      => trim((string)($_POST['email'] ?? '')),
        'company'    => trim((string)($_POST['company'] ?? '')),
        'tax_office' => trim((string)($_POST['tax_office'] ?? '')),
        'tax_no'     => trim((string)($_POST['tax_no'] ?? '')),
        'address'    => trim((string)($_POST['address'] ?? '')),
        'city'       => trim((string)($_POST['city'] ?? '')),
        'district'   => trim((string)($_POST['district'] ?? '')),
        'mahalle'    => trim((string)($_POST['mahalle'] ?? '')),
        'zip'        => trim((string)($_POST['zip'] ?? '')),
        'inv_diff'   => !empty($_POST['inv_diff']),
        'inv_addr'   => trim((string)($_POST['inv_addr'] ?? '')),
        'note'       => trim((string)($_POST['note'] ?? '')),
        'delivery'   => ($_POST['delivery'] ?? '') === 'pickup' ? 'pickup' : 'kargo',
        'payment'    => (string)($_POST['payment'] ?? ''),
        'marketing'  => !empty($_POST['c_marketing']),
    ];
}

$errors = [];
$notices = [];
$do = (string)($_POST['do'] ?? '');

// ---------- Synchronisation du panier depuis le navigateur ----------
if ($do === 'setcart') {
    check();
    $raw = json_decode((string)($_POST['cart'] ?? '[]'), true);
    $cart = [];
    if (is_array($raw)) {
        foreach ($raw as $id => $qty) {
            $id = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$id) ?? '', 0, 120);
            $qty = (int)$qty;
            if ($id !== '' && $qty > 0) $cart[$id] = min(50, $qty);
        }
    }
    $_SESSION['cart'] = $cart;
    $_SESSION['cart_set'] = true;
    redir('');
}

if ($do === 'qty') {
    check();
    $id = (string)($_POST['id'] ?? '');
    $qty = max(0, min(50, (int)($_POST['qty'] ?? 0)));
    if ($qty === 0) unset($_SESSION['cart'][$id]);
    else $_SESSION['cart'][$id] = $qty;
    redir('');
}

if ($do === 'clear') { check(); $_SESSION['cart'] = []; redir(''); }

// Changement de mode de livraison / paiement : on conserve la saisie en cours
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $do === '') {
    check();
    $_SESSION['form'] = collect_form() + ($_SESSION['form'] ?? []);
}

// ---------- Page de confirmation après commande ----------
$doneNo = (string)($_GET['tamam'] ?? '');
if ($doneNo !== '') {
    $o = order_find($doneNo);
    $t = (string)($_GET['t'] ?? '');
    if (!$o || !hash_equals((string)$o['token'], $t)) { http_response_code(404); $o = null; }
    page_head('Siparişiniz alındı', '', true);
    echo '<ol class="steps"><li class="done">1 · Sepet</li><li class="done">2 · Bilgiler</li><li class="on">3 · Onay</li></ol>';
    if ($o) {
        echo '<div class="card"><h1>Teşekkürler, siparişiniz alındı 🎉</h1>'
            . '<p class="lead">Sipariş numaranız <b>' . e($o['no']) . '</b></p>'
            . '<p>Sipariş özetiniz, ön bilgilendirme formu ve mesafeli satış sözleşmesi <b>' . e($o['customer']['email']) . '</b> adresine gönderildi. '
            . 'E-posta birkaç dakika içinde ulaşmazsa gereksiz (spam) klasörünü kontrol edin.</p>';
        if ($o['payment']['method'] === 'havale') {
            echo '<div class="flash info"><b>Havale / EFT bilgileri</b><br>'
                . nl2br(e(trim((string)cfg('payment.bank') . "\n" . (string)cfg('payment.iban_name') . "\nIBAN: " . iban_yaz((string)cfg('payment.iban')))))
                . '<br>Açıklamaya sipariş numaranızı (' . e($o['no']) . ') yazmayı unutmayın.</div>';
        }
        echo '<p><a class="btn amber" href="' . e('/siparis-takip/?no=' . rawurlencode($o['no']) . '&t=' . rawurlencode($o['token'])) . '">Siparişimi takip et</a> '
            . '<a class="btn ghost" href="/#store">Alışverişe devam et</a></p>'
            . '<p class="muted">Sorularınız için: ' . e((string)cfg('company.phone')) . ' · ' . e((string)cfg('company.email')) . '</p></div>';
        if (!acc_current()) {
            echo '<div class="flash info" style="margin-top:4px"><b>Siparişlerinizi tek yerden takip edin.</b><br>'
                . e((string)$o['customer']['email']) . ' adresiyle ücretsiz üyelik oluşturursanız bu sipariş otomatik olarak hesabınıza bağlanır. '
                . '<a href="/hesap/?p=kayit">Üye ol</a></div>';
        }
        echo '<script>try{localStorage.removeItem("yildiz-cart");localStorage.removeItem("yom-cart-son")}catch(e){}</script>';
    } else {
        echo '<div class="card"><h1>Sipariş bulunamadı</h1><p>Bağlantı geçersiz görünüyor. <a href="/siparis-takip/">Sipariş takibi</a> sayfasından numaranızla sorgulayabilirsiniz.</p></div>';
    }
    page_foot();
    exit;
}

// ---------- Panier courant ----------
[$lines, $issues] = cart_lines($_SESSION['cart']);
foreach ($issues as $m) $notices[] = $m;
// Le panier est réaligné sur ce que le serveur accepte réellement
$fixed = [];
foreach ($lines as $l) $fixed[$l['p']['id']] = $l['qty'];
$_SESSION['cart'] = $fixed;

$f = $_SESSION['form'];

// ---------- Client connecté : pré-remplissage ----------
if ($me) {
    // Une adresse enregistrée peut être appliquée d'un clic.
    if ($do === 'useaddr') {
        check();
        $ad = acc_addr_find($me, (string)($_POST['aid'] ?? ''));
        if ($ad) {
            $_SESSION['form'] = ($_SESSION['form'] ?? []) + [];
            $_SESSION['form']['address']  = (string)$ad['address'];
            $_SESSION['form']['city']     = (string)$ad['city'];
            $_SESSION['form']['district'] = (string)$ad['district'];
            $_SESSION['form']['mahalle']  = (string)($ad['mahalle'] ?? '');
            $_SESSION['form']['zip']      = (string)$ad['zip'];
            if (trim((string)$ad['name']) !== '')  $_SESSION['form']['name']  = (string)$ad['name'];
            if (trim((string)$ad['phone']) !== '') $_SESSION['form']['phone'] = (string)$ad['phone'];
            $_SESSION['form']['addr_used'] = (string)$ad['id'];
        }
        redir('');
    }
    // Premier affichage : on part des informations du compte.
    $base = [
        'name'  => (string)$me['name'],
        'phone' => (string)$me['phone'],
        'email' => (string)$me['email'],
        'type'  => (string)($me['type'] ?? 'bireysel'),
        'company' => (string)($me['company'] ?? ''),
        'tax_office' => (string)($me['tax_office'] ?? ''),
        'tax_no' => (string)($me['tax_no'] ?? ''),
    ];
    $def = acc_addr_default($me);
    if ($def && empty($f['address'])) {
        $base['address']  = (string)$def['address'];
        $base['city']     = (string)$def['city'];
        $base['district'] = (string)$def['district'];
        $base['mahalle']  = (string)($def['mahalle'] ?? '');
        $base['zip']      = (string)$def['zip'];
    }
    foreach ($base as $k => $v) {
        if ($v !== '' && trim((string)($f[$k] ?? '')) === '') $f[$k] = $v;
    }
    $_SESSION['form'] = $f;
}

$delivery = (string)($_POST['delivery'] ?? $f['delivery'] ?? (cfg('shipping.pickup') ? 'kargo' : 'kargo'));
if ($delivery !== 'pickup') $delivery = 'kargo';
$methods = payment_methods();
$payment = (string)($_POST['payment'] ?? $f['payment'] ?? array_key_first($methods) ?? 'havale');
if (!isset($methods[$payment])) $payment = (string)array_key_first($methods);
if ($delivery === 'pickup' && $payment === 'kapida') $payment = isset($methods['magaza']) ? 'magaza' : (string)array_key_first($methods);
$totals = order_totals($lines, $delivery, $payment);

// ---------- Création de la commande ----------
if ($do === 'order') {
    check();
    $f = collect_form();
    $f['delivery'] = $delivery;
    $f['payment'] = $payment;
    $_SESSION['form'] = $f;

    if (!cfg('store.open', true)) $errors[] = (string)cfg('store.closed_note');
    if (!$lines) $errors[] = 'Sepetinizde ürün yok.';
    if (trim((string)($_POST['website'] ?? '')) !== '') $errors[] = 'İstek doğrulanamadı.';          // pot de miel
    if (mb_strlen($f['name']) < 3) $errors[] = 'Ad ve soyadınızı yazın.';
    $phone = phone_tr($f['phone']);
    if ($phone === null) $errors[] = 'Geçerli bir cep telefonu girin (örn. 0532 123 45 67).';
    if (!valid_email($f['email'])) $errors[] = 'Geçerli bir e-posta adresi girin.';
    if ($f['type'] === 'kurumsal') {
        if ($f['company'] === '') $errors[] = 'Kurumsal fatura için firma unvanı gerekli.';
        if ($f['tax_no'] === '') $errors[] = 'Kurumsal fatura için vergi numarası gerekli.';
    }
    if ($f['delivery'] === 'kargo') {
        if (mb_strlen($f['address']) < 12) $errors[] = 'Teslimat adresini açık şekilde yazın (mahalle, cadde, no, daire).';
        if ($f['city'] === '') $errors[] = 'İl seçin.';
        if ($f['district'] === '') $errors[] = 'İlçe seçin.';
        elseif (!adres_ilce_gecerli($f['city'], $f['district'])) {
            $errors[] = '“' . $f['district'] . '” ilçesi ' . $f['city'] . ' iline ait değil. Listeden seçin.';
        }
        $f['city'] = adres_il_duzelt($f['city']);
        if ($f['zip'] === '' && $f['mahalle'] !== '') {
            $f['zip'] = adres_posta_kodu($f['city'], $f['district'], $f['mahalle']);   // boşsa kendiliğinden
        }
    }
    if ((float)cfg('store.min_order', 0) > 0 && $totals['items'] < (float)cfg('store.min_order')) {
        $errors[] = 'En az ' . money_tl((float)cfg('store.min_order')) . ' tutarında sipariş verebilirsiniz.';
    }
    foreach (['c_preinfo' => 'ön bilgilendirme formunu', 'c_contract' => 'mesafeli satış sözleşmesini', 'c_kvkk' => 'KVKK aydınlatma metnini'] as $k => $what) {
        if (empty($_POST[$k])) $errors[] = 'Siparişi tamamlamak için ' . $what . ' onaylamanız gerekiyor.';
    }
    if (!rate_limit('order', 6, 3600)) $errors[] = 'Çok fazla sipariş denemesi yapıldı. Lütfen bizi telefonla arayın.';

    if (!$errors) {
        $items = [];
        foreach ($lines as $l) {
            $pr = pricing($l['p']);
            $items[] = [
                'id'   => $l['p']['id'],
                'name' => $l['p']['name']['tr'],
                'sku'  => $l['p']['sku'],
                'size' => $l['p']['size'],
                'qty'  => $l['qty'],
                'unit' => $pr['final'],
                'list' => $pr['base'],
                'line' => round($pr['final'] * $l['qty'], 2),
                'deposit' => depozito($l['p']),
                'no_return' => $l['p']['no_return'],
            ];
        }
        $isCard = $f['payment'] === 'kart';
        $order = order_create([
            'account_id' => $me ? (string)$me['id'] : '',
            'status' => $isCard ? 'payment' : 'new',
            'defer_stock' => $isCard,
            'items'  => $items,
            'totals' => $totals,
            'customer' => [
                'type' => $f['type'], 'name' => $f['name'], 'phone' => $phone, 'email' => mb_strtolower($f['email']),
                'company' => $f['company'], 'tax_office' => $f['tax_office'], 'tax_no' => $f['tax_no'],
                'invoice_address' => $f['inv_diff'] ? $f['inv_addr'] : '',
            ],
            'delivery' => [
                'method' => $f['delivery'], 'address' => $f['address'], 'city' => $f['city'],
                'district' => $f['district'], 'mahalle' => $f['mahalle'], 'zip' => $f['zip'],
            ],
            'payment' => ['method' => $f['payment'], 'paid' => false,
                'gateway' => $f['payment'] === 'kart' ? (string)cfg('card.gateway') : '',
                'state' => $f['payment'] === 'kart' ? 'awaiting' : ''],
            'consents' => [
                'preinfo' => true, 'contract' => true, 'kvkk' => true,
                'marketing' => $f['marketing'],
                'at' => date('c'), 'ip' => client_ip_hash(),
                'ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
                'texts' => ['on-bilgilendirme', 'mesafeli-satis', 'kvkk'],
            ],
            'note' => $f['note'],
        ]);

        if ($f['marketing']) {
            $s = sub_upsert([
                'email' => mb_strtolower($f['email']), 'name' => $f['name'], 'phone' => $phone,
                'status' => 'confirmed', 'confirmed_at' => date('c'), 'source' => 'sipariş formu',
                'ip' => client_ip_hash(), 'consent' => 'Sipariş formunda ticari elektronik ileti onayı verildi.',
                'token' => new_token(16),
            ]);
            log_event('subscribe', $s['email'] . ' (sipariş)');
        }

        // Le client connecté peut enregistrer cette adresse dans son carnet.
        if ($me && !empty($_POST['save_addr']) && $f['delivery'] === 'kargo') {
            acc_addr_save((string)$me['id'], [
                'id' => '', 'label' => mb_substr($f['city'] !== '' ? $f['city'] : 'Adres', 0, 40),
                'name' => $f['name'], 'phone' => (string)$phone, 'address' => $f['address'],
                'city' => $f['city'], 'district' => $f['district'], 'mahalle' => $f['mahalle'], 'zip' => $f['zip'],
                'default' => empty($me['addresses']),
            ]);
        }

        $_SESSION['cart'] = [];
        $_SESSION['form'] = [];
        if ($isCard) {       // la carte est saisie sur la page sécurisée de la banque
            header('Location: /odeme/?no=' . rawurlencode($order['no']) . '&t=' . rawurlencode($order['token']), true, 303);
            exit;
        }
        mail_order_customer($order);
        mail_order_shop($order);
        redir('?tamam=' . rawurlencode($order['no']) . '&t=' . rawurlencode($order['token']));
    }
}

// ---------- Rendu ----------
$c = cfg('company');
$sh = cfg('shipping');
page_head('Sipariş', 'Sepetinizi tamamlayın; siparişiniz Yurtiçi Kargo ile adresinize gelsin ya da Kepez’deki dükkânımızdan teslim alın.', true);
echo '<ol class="steps"><li class="' . ($lines ? 'done' : 'on') . '">1 · Sepet</li><li class="' . ($lines ? 'on' : '') . '">2 · Bilgiler</li><li>3 · Onay</li></ol>';

foreach ($errors as $m) echo '<div class="flash err">' . e($m) . '</div>';
foreach ($notices as $m) echo '<div class="flash info">' . e($m) . '</div>';
if (!cfg('store.open', true)) echo '<div class="flash err">' . e((string)cfg('store.closed_note')) . '</div>';

// Tarayıcıdaki sepet ile oturumdaki sepetin eşitlenmesi.
// "yom-cart-son", iki tarafın en son aynı olduğu hâldir. Tarayıcıdaki sepet o günden
// beri değiştiyse (yeni ürün eklendi) ya da oturum yeni başladıysa tarayıcı esastır;
// değişmediyse sunucu esastır (adet bu sayfada değiştirildi, stok sınırı uygulandı).
echo '<form method="post" id="syncf" style="display:none"><input type="hidden" name="csrf" value="' . e($csrf) . '">'
    . '<input type="hidden" name="do" value="setcart"><input type="hidden" name="cart" id="syncv"></form>'
    . '<script>(function(){try{var raw=localStorage.getItem("yildiz-cart")||"{}";'
    . 'var srv=' . json_encode((object)$_SESSION['cart'], JSON_UNESCAPED_UNICODE) . ';'
    . 'var loc=JSON.parse(raw)||{};'
    . 'var a=JSON.stringify(Object.keys(loc).sort().map(function(k){return k+":"+loc[k]}));'
    . 'var b=JSON.stringify(Object.keys(srv).sort().map(function(k){return k+":"+srv[k]}));'
    . 'var son=localStorage.getItem("yom-cart-son"),bilir=' . (!empty($_SESSION['cart_set']) ? 'true' : 'false') . ';'
    . 'if(a!==b&&(!bilir||a!==son)){localStorage.setItem("yom-cart-son",a);'
    . 'document.getElementById("syncv").value=raw;document.getElementById("syncf").submit();return;}'
    . 'localStorage.setItem("yildiz-cart",JSON.stringify(srv));localStorage.setItem("yom-cart-son",b);}catch(e){}})();</script>';

if (!$lines) {
    echo '<div class="card"><h1>Sepetiniz boş</h1><p>Mağazadan ürün ekledikten sonra bu sayfadan siparişinizi tamamlayabilirsiniz.</p>'
        . '<p><a class="btn amber" href="/#store">Mağazaya git</a></p></div>';
    page_foot();
    exit;
}

// ----- Üyelik bandı -----
if ($me) {
    echo '<div class="flash ok"><b>' . e((string)($me['name'] ?: $me['email'])) . '</b> olarak giriş yaptınız — '
        . 'bilgileriniz aşağıda hazır. <a href="/hesap/">Hesabım</a></div>';
} else {
    echo '<div class="flash info">Üye misiniz? <a href="/hesap/?p=giris&devam=siparis">Giriş yapın</a>, '
        . 'bilgileriniz otomatik dolsun. Üye olmadan da sipariş verebilirsiniz.</div>';
}

// ----- Panier -----
echo '<div class="card"><h1>Sepetiniz</h1><table class="items">';
foreach ($lines as $l) {
    $p = $l['p']; $pr = pricing($p); $st = stock_state($p);
    echo '<tr><td style="width:70px"><img src="' . e($p['img']) . '" alt="" loading="lazy"></td>'
        . '<td><b>' . e($p['name']['tr']) . '</b>'
        . '<div class="muted">' . e(trim($p['size'] . ($p['sku'] !== '' ? ' · ' . $p['sku'] : ''), ' ·')) . '</div>'
        . ($pr['on_sale'] ? '<span class="badge sale">%' . $pr['pct'] . ' indirim</span> ' : '')
        . ($st === STOCK_LOW ? '<span class="badge low">Son ' . (int)$p['stock'] . ' adet</span>' : '')
        . (($dn = depozito_notu(depozito($p))) !== '' ? '<div class="muted">' . e($dn) . '</div>' : '')
        . ($p['no_return'] ? '<div class="muted">Ambalajı açıldığında cayma hakkı kapsamı dışındadır.</div>' : '')
        . '</td>'
        . '<td style="white-space:nowrap">'
        . '<form method="post" style="display:flex;gap:6px;align-items:center">'
        . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="qty">'
        . '<input type="hidden" name="id" value="' . e($p['id']) . '">'
        . '<input type="number" name="qty" value="' . (int)$l['qty'] . '" min="1" max="' . max_qty($p) . '" style="width:78px" onchange="if(!(this.value>=1))this.value=1;this.form.submit()">'
        . '<button class="btn ghost sm" title="Güncelle">↻</button></form></td>'
        . '<td style="text-align:right;white-space:nowrap">'
        . ($pr['on_sale'] ? '<s class="muted">' . e(money_tl($pr['base'] * $l['qty'])) . '</s><br>' : '')
        . '<b>' . e(money_tl($pr['final'] * $l['qty'])) . '</b></td>'
        . '<td style="width:40px;text-align:right"><form method="post"><input type="hidden" name="csrf" value="' . e($csrf) . '">'
        . '<input type="hidden" name="do" value="qty"><input type="hidden" name="id" value="' . e($p['id']) . '"><input type="hidden" name="qty" value="0">'
        . '<button class="btn ghost sm" title="Ürünü çıkar" aria-label="Çıkar">✕</button></form></td></tr>';
}
echo '</table>';
echo '<div style="max-width:380px;margin-left:auto;margin-top:16px">'
    . '<div class="sum"><span>Ara toplam</span><span>' . e(money_tl($totals['discount'] > 0 ? $totals['items_list'] : $totals['items'])) . '</span></div>'
    . ($totals['discount'] > 0 ? '<div class="sum" style="color:#11602f"><span>İndirim</span><span>−' . e(money_tl($totals['discount'])) . '</span></div>' : '')
    . '<div class="sum"><span>Kargo' . ($delivery === 'pickup' ? ' (mağazadan teslim)' : '') . '</span><span>' . ($totals['shipping'] > 0 ? e(money_tl($totals['shipping'])) : 'Ücretsiz') . '</span></div>'
    . ($totals['cod_fee'] > 0 ? '<div class="sum"><span>Kapıda ödeme hizmet bedeli</span><span>' . e(money_tl($totals['cod_fee'])) . '</span></div>' : '')
    . '<div class="sum" style="border-top:1px solid var(--line);margin-top:8px;padding-top:10px"><b>Toplam</b><b>' . e(money_tl($totals['total'])) . '</b></div>'
    . '<div class="muted" style="text-align:right">KDV dahil · içindeki KDV (%' . (int)$totals['kdv_rate'] . '): ' . e(money_tl($totals['kdv_amount'])) . '</div>'
    . '</div>';
if ($delivery !== 'pickup' && $totals['free_missing'] > 0 && $totals['free_over'] > 0) {
    echo '<div class="flash info" style="margin-top:14px">Sepetinize ' . e(money_tl($totals['free_missing'])) . ' daha eklerseniz kargo <b>ücretsiz</b> olur.</div>';
}
echo '<p style="margin-top:14px"><a class="btn ghost sm" href="/#store">+ Alışverişe devam et</a> '
    . '<button class="btn ghost sm" form="clearf">Sepeti boşalt</button></p>'
    . '<form method="post" id="clearf" onsubmit="return confirm(\'Sepetiniz boşaltılsın mı?\')"><input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="clear"></form>'
    . '</div>';

// ----- Formulaire -----
$v = fn(string $k, string $d = '') => e((string)($f[$k] ?? $d));
echo '<form method="post" class="card" id="orderf" novalidate>'
    . '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="do" value="order">'
    . '<div style="position:absolute;left:-9999px"><label>Web sitesi</label><input type="text" name="website" tabindex="-1" autocomplete="off"></div>'
    . '<h2>Teslimat yöntemi</h2><div class="grid g2">';
echo '<label class="chk"><input type="radio" name="delivery" value="kargo" ' . ($delivery === 'kargo' ? 'checked' : '') . ' onchange="this.form.do.value=\'\';this.form.submit()">'
    . '<span><b>' . e((string)$sh['carrier']) . ' ile adrese teslim</b><br><span class="muted">' . e((string)$sh['eta']) . ' · kargo ' . e(money_tl((float)$sh['fee']))
    . ((float)$sh['free_over'] > 0 ? ' · ' . e(money_tl((float)$sh['free_over'])) . ' üzeri ücretsiz' : '') . '</span></span></label>';
if (cfg('shipping.pickup')) {
    echo '<label class="chk"><input type="radio" name="delivery" value="pickup" ' . ($delivery === 'pickup' ? 'checked' : '') . ' onchange="this.form.do.value=\'\';this.form.submit()">'
        . '<span><b>Mağazadan teslim alma</b><br><span class="muted">' . e((string)$sh['pickup_note']) . '</span></span></label>';
}
echo '</div>';

echo '<h2 style="margin-top:22px">İletişim bilgileri</h2><div class="grid g2">'
    . '<div><label for="name">Ad soyad *</label><input id="name" type="text" name="name" required maxlength="80" autocomplete="name" value="' . $v('name') . '"></div>'
    . '<div><label for="phone">Cep telefonu *</label><input id="phone" type="tel" name="phone" required maxlength="20" placeholder="0532 123 45 67" autocomplete="tel" value="' . $v('phone') . '"></div>'
    . '<div><label for="email">E-posta *</label><input id="email" type="email" name="email" required maxlength="120" autocomplete="email" value="' . $v('email') . '"><div class="muted">Sipariş onayı ve sözleşmeler bu adrese gönderilir.</div></div>'
    . '<div><label for="type">Fatura tipi</label><select id="type" name="type" onchange="document.getElementById(\'kur\').style.display=this.value===\'kurumsal\'?\'\':\'none\'">'
    . '<option value="bireysel"' . (($f['type'] ?? '') === 'bireysel' ? ' selected' : '') . '>Bireysel</option>'
    . '<option value="kurumsal"' . (($f['type'] ?? '') === 'kurumsal' ? ' selected' : '') . '>Kurumsal (e-arşiv fatura)</option></select></div>'
    . '</div>'
    . '<div id="kur" class="grid g3" style="margin-top:14px;' . (($f['type'] ?? '') === 'kurumsal' ? '' : 'display:none') . '">'
    . '<div><label>Firma unvanı</label><input type="text" name="company" maxlength="120" value="' . $v('company') . '"></div>'
    . '<div><label>Vergi dairesi</label><input type="text" name="tax_office" maxlength="60" value="' . $v('tax_office') . '"></div>'
    . '<div><label>Vergi no</label><input type="text" name="tax_no" maxlength="20" value="' . $v('tax_no') . '"></div>'
    . '</div>';

echo '<div id="addr" data-adres style="' . ($delivery === 'pickup' ? 'display:none' : '') . '">'
    . '<h2 style="margin-top:22px">Teslimat adresi</h2>';
if ($me && !empty($me['addresses'])) {
    echo '<div class="muted" style="margin-bottom:8px">Kayıtlı adreslerinizden birini seçin:</div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">';
    foreach ((array)$me['addresses'] as $ad) {
        echo '<button type="button" class="btn ghost sm" onclick="yomUseAddr(\'' . e((string)$ad['id']) . '\')">'
            . e((string)$ad['label']) . ' · ' . e((string)$ad['district']) . '</button>';
    }
    echo '<a class="btn ghost sm" href="/hesap/?p=adres">+ Yeni adres</a></div>';
}
echo ''
    . '<div><label for="address">Açık adres *</label><textarea id="address" name="address" maxlength="400" placeholder="Mahalle, cadde/sokak, bina no, daire no" autocomplete="street-address">' . $v('address') . '</textarea></div>'
    . '<div class="grid g2" style="margin-top:14px">'
    . '<div><label for="city">İl *</label><select id="city" name="city" autocomplete="address-level1"><option value="">Seçiniz…</option>';
$selIl = adres_il_duzelt((string)($f['city'] ?? ''));
foreach (tr_cities() as $city) echo '<option value="' . e($city) . '"' . ($selIl === $city ? ' selected' : '') . '>' . e($city) . '</option>';
echo '</select></div>'
    . '<div><label for="district">İlçe *</label><input id="district" type="text" name="district" maxlength="60" autocomplete="address-level2" placeholder="Yazmaya başlayın veya listeden seçin" value="' . $v('district') . '"></div>'
    . '</div>'
    . '<div class="grid g2" style="margin-top:14px">'
    . '<div><label for="mahalle">Mahalle / köy</label><input id="mahalle" type="text" name="mahalle" maxlength="80" placeholder="Listeden seçin — posta kodu kendiliğinden dolar" value="' . $v('mahalle') . '"></div>'
    . '<div><label for="zip">Posta kodu</label><input id="zip" type="text" name="zip" maxlength="10" inputmode="numeric" autocomplete="postal-code" value="' . $v('zip') . '"></div>'
    . '</div>'
    . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="inv_diff" value="1" ' . (!empty($f['inv_diff']) ? 'checked' : '') . ' onchange="document.getElementById(\'invb\').style.display=this.checked?\'\':\'none\'"><span>Fatura adresim teslimat adresimden farklı</span></label>'
    . '<div id="invb" style="' . (!empty($f['inv_diff']) ? '' : 'display:none') . '"><label for="inv_addr">Fatura adresi</label><textarea id="inv_addr" name="inv_addr" maxlength="400">' . $v('inv_addr') . '</textarea></div>'
    . ($me ? '<label class="chk" style="margin-top:12px"><input type="checkbox" name="save_addr" value="1"><span>Bu adresi hesabıma kaydet</span></label>' : '')
    . '</div>';

echo '<h2 style="margin-top:22px">Ödeme yöntemi</h2>';
foreach ($methods as $k => $label) {
    if ($delivery === 'pickup' && $k === 'kapida') continue;
    if ($delivery !== 'pickup' && $k === 'magaza') continue;
    $hint = '';
    if ($k === 'kart')   $hint = (string)cfg('card.note') . ' Ödemeyi onayladıktan sonra bankanızın 3D Secure sayfasına yönlendirilirsiniz.';
    if ($k === 'havale') $hint = 'Sipariş sonrası IBAN bilgilerimiz e-posta ile iletilir. Ödemesi 3 iş günü içinde ulaşmayan siparişler iptal edilir.';
    if ($k === 'kapida') $hint = 'Kargo görevlisine nakit veya kartla ödeme. Hizmet bedeli ' . money_tl((float)cfg('payment.cod_fee')) . '.';
    if ($k === 'magaza') $hint = 'Ürünü dükkânımızda teslim alırken nakit veya kartla ödersiniz.';
    echo '<label class="chk"><input type="radio" name="payment" value="' . e($k) . '" ' . ($payment === $k ? 'checked' : '') . ' onchange="this.form.do.value=\'\';this.form.submit()">'
        . '<span><b>' . e($label) . '</b>' . ($hint ? '<br><span class="muted">' . e($hint) . '</span>' : '') . '</span></label>';
}
if (!pay_enabled() && (string)cfg('payment.card_note') !== '') echo '<p class="muted">' . e((string)cfg('payment.card_note')) . '</p>';

echo '<h2 style="margin-top:22px">Sipariş notu</h2>'
    . '<textarea name="note" maxlength="500" placeholder="Aracınızın marka/model bilgisi, kapı numarası, teslimat saati gibi notlarınız…">' . $v('note') . '</textarea>';

// ----- Consentements obligatoires -----
$pre = legal_html('on-bilgilendirme');
$con = legal_html('mesafeli-satis');
echo '<h2 style="margin-top:24px">Onaylar</h2>'
    . '<details class="card" style="background:#f8fafd;padding:14px;margin-bottom:12px"><summary style="cursor:pointer;font-weight:700">Ön Bilgilendirme Formu’nu oku</summary><div class="doc" style="max-height:340px;overflow:auto;margin-top:12px">' . $pre['html'] . '</div></details>'
    . '<details class="card" style="background:#f8fafd;padding:14px;margin-bottom:12px"><summary style="cursor:pointer;font-weight:700">Mesafeli Satış Sözleşmesi’ni oku</summary><div class="doc" style="max-height:340px;overflow:auto;margin-top:12px">' . $con['html'] . '</div></details>'
    . '<label class="chk"><input type="checkbox" name="c_preinfo" value="1" required><span><a href="/yasal/?s=on-bilgilendirme" target="_blank" rel="noopener">Ön Bilgilendirme Formu</a>’nu okudum ve onaylıyorum. *</span></label>'
    . '<label class="chk"><input type="checkbox" name="c_contract" value="1" required><span><a href="/yasal/?s=mesafeli-satis" target="_blank" rel="noopener">Mesafeli Satış Sözleşmesi</a>’ni okudum ve kabul ediyorum. *</span></label>'
    . '<label class="chk"><input type="checkbox" name="c_kvkk" value="1" required><span><a href="/yasal/?s=kvkk" target="_blank" rel="noopener">KVKK Aydınlatma Metni</a>’ni okudum; siparişimin işlenmesi için kişisel verilerimin işlendiği konusunda bilgilendirildim. *</span></label>';
if (cfg('store.marketing_optin', true)) {
    echo '<label class="chk"><input type="checkbox" name="c_marketing" value="1" ' . (!empty($f['marketing']) ? 'checked' : '') . '><span>Kampanya ve yeni ürün duyurularını e-posta ile almak istiyorum (<a href="/yasal/?s=acik-riza" target="_blank" rel="noopener">açık rıza metni</a>). İsteğe bağlıdır, dilediğiniz zaman çıkabilirsiniz.</span></label>';
}

echo '<div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;align-items:center">'
    . '<button class="btn amber" style="font-size:16px;padding:15px 26px">'
    . ($payment === 'kart' ? 'Ödemeye geç · ' : 'Siparişi onayla · ') . e(money_tl($totals['total'])) . '</button>'
    . '<span class="muted">Bu düğmeye basmanız <b>ödeme yükümlülüğü</b> doğurur.</span></div>'
    . '</form>';

if ($me && !empty($me['addresses'])) {
    echo '<form method="post" id="uaf" style="display:none"><input type="hidden" name="csrf" value="' . e($csrf) . '">'
        . '<input type="hidden" name="do" value="useaddr"><input type="hidden" name="aid" id="uaid"></form>'
        . '<script>function yomUseAddr(id){document.getElementById("uaid").value=id;document.getElementById("uaf").submit();}</script>';
}
// Adres açılır listeleri: il → ilçe → mahalle → posta kodu
echo '<script src="/assets/adres.js?v=' . YOM_VERSION . '" defer></script>';

$infoItems = array_values(array_filter([
    trim((string)$sh['cutoff']),
    'Cayma hakkınız teslim tarihinden itibaren ' . (int)cfg('legal.return_days', 14) . ' gündür. Ambalajı açılmış kimyasal ürünler ve monte edilmiş aküler bu kapsamın dışındadır.',
    trim((string)$sh['bulky_note']),
    'Akü montajı ve oto elektrik işlemleri yalnızca Kepez / Antalya’daki atölyemizde yapılır.',
]));
echo '<div class="card"><h3 style="margin-top:0">Siparişinizle ilgili bilmeniz gerekenler</h3><ul class="muted" style="margin-bottom:0">';
foreach ($infoItems as $li) echo '<li>' . e($li) . '</li>';
echo '</ul></div>';
page_foot();
