<?php
// Ayarlar : işletme ve yasal bilgiler, kargo, ödeme, mağaza seçenekleri.
defined('YOM_ADMIN') || exit;

function handle_settings(array $CFG): void
{
    if (($_POST['do'] ?? '') !== 'save') return;

    $s = settings();
    $txt = fn(string $k, int $max = 300) => mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max);
    $num = fn(string $k) => (float)str_replace(',', '.', (string)($_POST[$k] ?? '0'));

    foreach (['brand', 'legal_name', 'owner', 'address', 'phone', 'whatsapp', 'email', 'web',
              'tax_office', 'tax_no', 'mersis', 'etbis', 'kep', 'chamber', 'hours'] as $k) {
        $s['company'][$k] = $txt('company_' . $k);
    }
    if ($s['company']['brand'] === '') throw new RuntimeException('Marka / işletme adı boş olamaz.');
    if ($s['company']['address'] === '') throw new RuntimeException('İşletme adresi, mesafeli satış mevzuatı gereği zorunludur.');
    if ($s['company']['phone'] === '') throw new RuntimeException('İşletme telefonu zorunludur.');
    if ($s['company']['email'] !== '' && !valid_email($s['company']['email'])) throw new RuntimeException('İşletme e-posta adresi geçersiz.');
    $s['company']['whatsapp'] = preg_replace('/\D/', '', $s['company']['whatsapp']) ?? '';

    $s['shipping']['carrier']      = $txt('ship_carrier', 60) ?: 'Yurtiçi Kargo';
    $s['shipping']['tracking_url'] = $txt('ship_tracking_url', 300);
    $s['shipping']['fee']          = max(0, $num('ship_fee'));
    $s['shipping']['free_over']    = max(0, $num('ship_free_over'));
    $s['shipping']['eta']          = $txt('ship_eta', 80);
    $s['shipping']['cutoff']       = $txt('ship_cutoff', 300);
    $s['shipping']['pickup']       = !empty($_POST['ship_pickup']);
    $s['shipping']['pickup_note']  = $txt('ship_pickup_note', 300);
    $s['shipping']['bulky_note']   = $txt('ship_bulky_note', 400);
    if ($s['shipping']['tracking_url'] !== '' && !str_contains($s['shipping']['tracking_url'], '{code}')) {
        throw new RuntimeException('Kargo takip adresinde {code} yer tutucusu bulunmalı.');
    }

    $s['payment']['transfer']  = !empty($_POST['pay_transfer']);
    $s['payment']['iban']      = strtoupper(preg_replace('/\s+/', '', $txt('pay_iban', 40)) ?? '');
    $s['payment']['iban_name'] = $txt('pay_iban_name', 120);
    $s['payment']['bank']      = $txt('pay_bank', 80);
    $s['payment']['cod']       = !empty($_POST['pay_cod']);
    $s['payment']['cod_fee']   = max(0, $num('pay_cod_fee'));
    $s['payment']['store']     = !empty($_POST['pay_store']);
    $s['payment']['card_note'] = $txt('pay_card_note', 300);
    if ($s['payment']['transfer'] && $s['payment']['iban'] === '') throw new RuntimeException('Havale/EFT açıkken IBAN girilmelidir.');
    if ($s['payment']['iban'] !== '' && !preg_match('/^TR[0-9]{24}$/', $s['payment']['iban'])) throw new RuntimeException('IBAN “TR” ile başlamalı ve 26 karakter olmalıdır.');
    if (!$s['payment']['transfer'] && !$s['payment']['cod'] && !$s['payment']['store']) throw new RuntimeException('En az bir ödeme yöntemi açık olmalı.');

    // ---- Kart ile ödeme (sanal POS) ----
    $keep = fn(string $k) => (string)cfg('card.' . $k);      // boş bırakılan gizli alanlar korunur
    $s['card']['enabled']    = !empty($_POST['card_enabled']);
    $s['card']['gateway']    = isset(pay_gateways()[(string)($_POST['card_gateway'] ?? '')]) ? (string)$_POST['card_gateway'] : 'vakifbank';
    $s['card']['test_mode']  = !empty($_POST['card_test_mode']);
    foreach (['merchant_id', 'terminal_no', 'merchant_type', 'enrollment_url', 'currency', 'success_codes', 'note'] as $k) {
        $s['card'][$k] = $txt('card_' . $k, 300);
    }
    foreach (['merchant_password', 'merchant_key', 'merchant_salt'] as $k) {   // sırlar
        $v = trim((string)($_POST['card_' . $k] ?? ''));
        $s['card'][$k] = ($v === '' || $v === '********') ? $keep($k) : mb_substr($v, 0, 200);
    }
    $s['card']['max_installment'] = max(0, min(12, (int)($_POST['card_max_installment'] ?? 0)));
    if ($s['card']['currency'] === '') $s['card']['currency'] = '949';
    if ($s['card']['success_codes'] === '') $s['card']['success_codes'] = '0000,00';
    if ($s['card']['enrollment_url'] !== '' && !preg_match('#^https://#i', $s['card']['enrollment_url'])) {
        throw new RuntimeException('Banka adresi https:// ile başlamalıdır.');
    }

    $s['store']['open']              = !empty($_POST['store_open']);
    $s['store']['closed_note']       = $txt('store_closed_note', 300);
    $s['store']['min_order']         = max(0, $num('store_min_order'));
    $s['store']['kdv']               = max(0, min(50, (int)($_POST['store_kdv'] ?? 20)));
    $s['store']['low_stock_at']      = max(1, min(50, (int)($_POST['store_low_stock_at'] ?? 3)));
    $s['store']['hide_out_of_stock'] = !empty($_POST['store_hide_out']);
    $s['store']['show_badges']       = !empty($_POST['store_show_badges']);
    $s['store']['marketing_optin']   = !empty($_POST['store_marketing_optin']);
    $s['store']['order_mail_to']     = $txt('store_order_mail_to', 120);
    $s['store']['mail_from']         = $txt('store_mail_from', 120);
    $s['store']['order_prefix']      = mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $txt('store_order_prefix', 8)) ?: 'YOM', 0, 8);
    foreach (['order_mail_to', 'mail_from'] as $k) {
        if ($s['store'][$k] !== '' && !valid_email($s['store'][$k])) throw new RuntimeException('E-posta adresi geçersiz: ' . h($s['store'][$k]));
    }

    $s['legal']['return_days'] = max(14, min(60, (int)($_POST['legal_return_days'] ?? 14)));
    $s['legal']['warranty']    = mb_substr(trim((string)($_POST['legal_warranty'] ?? '')), 0, 1000);
    $s['legal']['updated']     = date('Y-m-d');

    save_settings($s);
    log_event('admin', 'ayarlar güncellendi');
    flash('Ayarlar kaydedildi.');
    go('p=settings');
}

function render_settings(array $CFG): void
{
    $s = settings(true);
    $c = $s['company']; $sh = $s['shipping']; $pay = $s['payment']; $st = $s['store']; $lg = $s['legal'];
    $in = fn(string $name, $val, string $type = 'text', string $ph = '', string $hint = '') =>
        '<div><label>' . h($name) . '</label><input type="' . $type . '" name="' . h($ph) . '" value="' . h((string)$val) . '">'
        . ($hint !== '' ? '<div class="hint">' . $hint . '</div>' : '') . '</div>';

    echo '<h1>Ayarlar</h1><p class="muted" style="margin:0 0 18px">Buradaki bilgiler sipariş sayfasında, e-postalarda ve yasal metinlerde otomatik olarak kullanılır.</p>';
    if (trim((string)$c['legal_name']) === '' || trim((string)$c['tax_no']) === '') {
        echo '<div class="flash err">Mesafeli satış mevzuatı gereği <b>ticaret unvanı, vergi dairesi/numarası ve adres</b> bilgilerinin yayımlanması zorunludur. Lütfen eksikleri doldurun.</div>';
    }

    echo '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="save">';

    echo '<fieldset><legend>İşletme ve yasal bilgiler</legend><div class="grid g2">'
        . $in('Marka / işletme adı *', $c['brand'], 'text', 'company_brand')
        . $in('Ticaret unvanı (fatura unvanı) *', $c['legal_name'], 'text', 'company_legal_name', 'Yasal metinlerde satıcı olarak bu unvan görünür.')
        . $in('Yetkili kişi', $c['owner'], 'text', 'company_owner')
        . $in('Meslek odası', $c['chamber'], 'text', 'company_chamber')
        . '</div>'
        . '<div class="grid g2" style="margin-top:14px">'
        . '<div><label>Adres *</label><textarea name="company_address" maxlength="300" style="min-height:70px">' . h((string)$c['address']) . '</textarea></div>'
        . '<div><label>Çalışma saatleri</label><textarea name="company_hours" maxlength="200" style="min-height:70px">' . h((string)$c['hours']) . '</textarea></div>'
        . '</div>'
        . '<div class="grid g4" style="margin-top:14px">'
        . $in('Telefon', $c['phone'], 'text', 'company_phone')
        . $in('WhatsApp (ülke kodlu)', $c['whatsapp'], 'text', 'company_whatsapp', 'örn. 905xxxxxxxxx')
        . $in('E-posta', $c['email'], 'email', 'company_email')
        . $in('İnternet sitesi', $c['web'], 'text', 'company_web')
        . '</div>'
        . '<div class="grid g4" style="margin-top:14px">'
        . $in('Vergi dairesi *', $c['tax_office'], 'text', 'company_tax_office')
        . $in('Vergi / TC kimlik no *', $c['tax_no'], 'text', 'company_tax_no')
        . $in('MERSİS no', $c['mersis'], 'text', 'company_mersis')
        . $in('KEP adresi', $c['kep'], 'text', 'company_kep')
        . '</div>'
        . '<div style="margin-top:14px">' . $in('ETBİS kayıt / doğrulama bağlantısı', $c['etbis'], 'text', 'company_etbis',
            'E-ticaret yapan işletmelerin ETBİS’e kayıt olması zorunludur (etbis.ticaret.gov.tr). Aldığınız doğrulama bağlantısını buraya yazın.') . '</div>'
        . '</fieldset>';

    echo '<fieldset><legend>Kargo ve teslimat</legend><div class="grid g4">'
        . $in('Kargo firması', $sh['carrier'], 'text', 'ship_carrier')
        . $in('Kargo ücreti (₺)', money((float)$sh['fee']), 'text', 'ship_fee')
        . $in('Ücretsiz kargo limiti (₺)', money((float)$sh['free_over']), 'text', 'ship_free_over', '0 yazarsanız ücretsiz kargo uygulanmaz.')
        . $in('Tahmini teslim süresi', $sh['eta'], 'text', 'ship_eta')
        . '</div>'
        . '<div style="margin-top:14px">' . $in('Kargo takip adresi', $sh['tracking_url'], 'text', 'ship_tracking_url',
            'Takip numarası yerine <code>{code}</code> yazın. Yurtiçi Kargo için: <code>https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}</code>') . '</div>'
        . '<div class="grid g2" style="margin-top:14px">'
        . '<div><label>Kargoya veriliş bilgisi</label><textarea name="ship_cutoff" maxlength="300">' . h((string)$sh['cutoff']) . '</textarea></div>'
        . '<div><label>Ağır / tehlikeli ürün notu</label><textarea name="ship_bulky_note" maxlength="400">' . h((string)$sh['bulky_note']) . '</textarea></div>'
        . '</div>'
        . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="ship_pickup" value="1" ' . ($sh['pickup'] ? 'checked' : '') . '> Mağazadan teslim alma seçeneği açık</label>'
        . '<div>' . $in('Mağazadan teslim notu', $sh['pickup_note'], 'text', 'ship_pickup_note') . '</div>'
        . '</fieldset>';

    echo '<fieldset><legend>Ödeme yöntemleri</legend>'
        . '<label class="chk"><input type="checkbox" name="pay_transfer" value="1" ' . ($pay['transfer'] ? 'checked' : '') . '> Havale / EFT ile ödeme</label>'
        . '<div class="grid g3">'
        . $in('Banka', $pay['bank'], 'text', 'pay_bank')
        . $in('Hesap sahibi (unvan)', $pay['iban_name'], 'text', 'pay_iban_name')
        . $in('IBAN', $pay['iban'], 'text', 'pay_iban', 'TR ile başlayan 26 karakter.')
        . '</div>'
        . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="pay_cod" value="1" ' . ($pay['cod'] ? 'checked' : '') . '> Kapıda ödeme (nakit / kart)</label>'
        . '<div class="grid g3">' . $in('Kapıda ödeme hizmet bedeli (₺)', money((float)$pay['cod_fee']), 'text', 'pay_cod_fee') . '</div>'
        . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="pay_store" value="1" ' . ($pay['store'] ? 'checked' : '') . '> Mağazadan teslim alırken ödeme</label>'
        . '<div style="margin-top:10px">' . $in('Kredi kartı / online ödeme notu', $pay['card_note'], 'text', 'pay_card_note',
            'Sanal POS (iyzico, PayTR, banka POS) eklendiğinde bu not güncellenmelidir.') . '</div>'
        . '</fieldset>';

    // ---- Kart ile ödeme ----
    $cd = $s['card'];
    $mask = fn(string $k) => trim((string)$cd[$k]) !== '' ? '********' : '';
    $missing = pay_config_missing();
    echo '<fieldset><legend>Kart ile ödeme (sanal POS)</legend>';
    if ($cd['enabled'] && $missing) {
        echo '<div class="flash err">Kart ile ödeme açık ama şu bilgiler eksik: <b>' . h(implode(', ', $missing)) . '</b>. Eksikler tamamlanana kadar müşterilere kart seçeneği gösterilmez.</div>';
    } elseif ($cd['enabled'] && $cd['test_mode']) {
        echo '<div class="flash info">Kart ile ödeme <b>TEST modunda</b> çalışıyor. Banka ile testleri tamamladıktan sonra test modunu kapatın; aksi hâlde gerçek tahsilat yapılmaz.</div>';
    } elseif ($cd['enabled']) {
        echo '<div class="flash ok">Kart ile ödeme <b>canlı</b> modda açık.</div>';
    } else {
        echo '<div class="flash info">Banka sanal POS başvurunuz onaylandığında bu bölümü doldurup kutuyu işaretlemeniz yeterli — sipariş sayfasında kart seçeneği otomatik görünür.</div>';
    }
    echo '<label class="chk"><input type="checkbox" name="card_enabled" value="1" ' . ($cd['enabled'] ? 'checked' : '') . '> Kredi / banka kartı ile online ödemeyi aç</label>'
        . '<label class="chk"><input type="checkbox" name="card_test_mode" value="1" ' . ($cd['test_mode'] ? 'checked' : '') . '> Test modu (bankanın test ortamı)</label>'
        . '<div class="grid g3" style="margin-top:12px">'
        . '<div><label>Sanal POS sağlayıcısı</label><select name="card_gateway">';
    foreach (pay_gateways() as $k => $label) echo '<option value="' . h($k) . '"' . ($cd['gateway'] === $k ? ' selected' : '') . '>' . h($label) . '</option>';
    echo '</select></div>'
        . $in('Taksit sınırı (0 = tek çekim)', (string)$cd['max_installment'], 'number', 'card_max_installment')
        . $in('Para birimi kodu', $cd['currency'], 'text', 'card_currency', 'TL için 949.')
        . '</div>'
        . '<h3>VakıfBank bilgileri</h3><div class="grid g4">'
        . $in('MerchantId (üye işyeri no)', $cd['merchant_id'], 'text', 'card_merchant_id')
        . $in('MerchantPassword', $mask('merchant_password'), 'text', 'card_merchant_password', 'Değiştirmeyecekseniz boş bırakın.')
        . $in('TerminalNo', $cd['terminal_no'], 'text', 'card_terminal_no')
        . $in('MerchantType', $cd['merchant_type'], 'text', 'card_merchant_type', 'Bankanın belgesinde belirtilmemişse 0.')
        . '</div>'
        . '<div style="margin-top:12px">' . $in('Banka 3D adresi (Enrollment URL)', $cd['enrollment_url'], 'text', 'card_enrollment_url',
            'Boş bırakın: test modunda <code>3dsecuretest.vakifbank.com.tr</code>, canlıda <code>3dsecure.vakifbank.com.tr</code> kullanılır. Bankanın gönderdiği belgede farklı bir adres varsa buraya yazın.') . '</div>'
        . '<h3>PayTR bilgileri (yalnızca sağlayıcı olarak PayTR seçiliyse)</h3>'
        . '<p class="muted" style="margin:0 0 10px">PayTR’de <code>merchant_id</code> olarak yukarıdaki <b>MerchantId</b> alanı kullanılır.</p>'
        . '<div class="grid g2">'
        . $in('merchant_key', $mask('merchant_key'), 'text', 'card_merchant_key', 'Değiştirmeyecekseniz boş bırakın.')
        . $in('merchant_salt', $mask('merchant_salt'), 'text', 'card_merchant_salt', 'Değiştirmeyecekseniz boş bırakın.')
        . '</div>'
        . '<div class="grid g2" style="margin-top:12px">'
        . $in('Başarılı işlem kodları', $cd['success_codes'], 'text', 'card_success_codes', 'Bankanın başarı kodu farklıysa virgülle ekleyin (varsayılan 0000,00).')
        . $in('Müşteriye gösterilecek güvenlik notu', $cd['note'], 'text', 'card_note')
        . '</div>'
        . '<div class="hint" style="margin-top:12px"><b>Banka ile paylaşmanız gereken adresler:</b><br>'
        . 'Başarılı dönüş (OkUrl / SuccessUrl): <code>' . h(site_url('/odeme/sonuc.php')) . '</code><br>'
        . 'Başarısız dönüş (FailUrl / FailureUrl): <code>' . h(site_url('/odeme/sonuc.php')) . '</code><br>'
        . 'PayTR bildirim URL’si: <code>' . h(site_url('/odeme/bildirim.php')) . '</code><br>'
        . 'Sunucu IP adresinizin bankada tanımlı olması ve sitede SSL’in açık olması gerekir.</div>'
        . '</fieldset>';

    echo '<fieldset><legend>Mağaza</legend>'
        . '<label class="chk"><input type="checkbox" name="store_open" value="1" ' . ($st['open'] ? 'checked' : '') . '> Mağaza sipariş alıyor</label>'
        . '<div>' . $in('Kapalıyken gösterilecek mesaj', $st['closed_note'], 'text', 'store_closed_note') . '</div>'
        . '<div class="grid g4" style="margin-top:14px">'
        . $in('Minimum sipariş tutarı (₺)', money((float)$st['min_order']), 'text', 'store_min_order', '0 = sınır yok')
        . $in('KDV oranı (%)', (string)$st['kdv'], 'number', 'store_kdv')
        . $in('“Stok azaldı” eşiği', (string)$st['low_stock_at'], 'number', 'store_low_stock_at')
        . $in('Sipariş no ön eki', $st['order_prefix'], 'text', 'store_order_prefix')
        . '</div>'
        . '<label class="chk" style="margin-top:12px"><input type="checkbox" name="store_show_badges" value="1" ' . ($st['show_badges'] ? 'checked' : '') . '> Mağazada indirim / stok rozetlerini göster</label>'
        . '<label class="chk"><input type="checkbox" name="store_hide_out" value="1" ' . ($st['hide_out_of_stock'] ? 'checked' : '') . '> Tükenen ürünleri mağazada tamamen gizle</label>'
        . '<label class="chk"><input type="checkbox" name="store_marketing_optin" value="1" ' . ($st['marketing_optin'] ? 'checked' : '') . '> Sipariş formunda bülten onay kutusu göster</label>'
        . '<div class="grid g2" style="margin-top:14px">'
        . $in('Sipariş bildirimlerinin gideceği e-posta', $st['order_mail_to'], 'email', 'store_order_mail_to', 'Boş bırakılırsa işletme e-postası kullanılır.')
        . $in('Gönderen e-posta adresi', $st['mail_from'], 'email', 'store_mail_from', 'Boş bırakılırsa no-reply@alanadiniz kullanılır. Hosting panelinizde bu adresi oluşturmanız e-postaların spam’e düşmesini azaltır.')
        . '</div></fieldset>';

    echo '<fieldset><legend>Yasal</legend><div class="grid g2">'
        . $in('Cayma hakkı süresi (gün)', (string)$lg['return_days'], 'number', 'legal_return_days', 'Kanuni asgari süre 14 gündür; artırabilirsiniz, azaltamazsınız.')
        . '<div><label>Garanti açıklaması</label><textarea name="legal_warranty" maxlength="1000">' . h((string)$lg['warranty']) . '</textarea></div>'
        . '</div><div class="hint">Metinlerin son güncelleme tarihi kaydettiğinizde otomatik yenilenir. Metinlerin kendisini “Yasal metinler” sayfasından inceleyip ek hükümler yazabilirsiniz.</div></fieldset>';

    echo '<div class="sticky-actions"><button class="btn amber">Ayarları kaydet</button>'
        . '<a class="btn ghost" href="/yasal/" target="_blank" rel="noopener">Yasal sayfaları gör ↗</a></div></form>';

    // Diagnostic
    echo '<div class="card"><h2>Sistem durumu</h2><table>'
        . '<tr><th>Veri klasörü</th><td>' . (is_writable(DATA_DIR) ? '✔ yazılabilir' : '✖ yazılamıyor — hosting panelinden 755 izni verin') . ' <span class="muted">' . h(DATA_DIR) . '</span></td></tr>'
        . '<tr><th>Fotoğraf işleme (GD)</th><td>' . (function_exists('imagewebp') ? '✔ WEBP desteği var' : '△ WEBP yok, fotoğraflar orijinal biçimde kaydedilir') . '</td></tr>'
        . '<tr><th>E-posta gönderimi</th><td>' . (function_exists('mail') ? '✔ mail() kullanılabilir' : '✖ mail() kapalı — hosting desteğine yazın') . '</td></tr>'
        . '<tr><th>HTTPS</th><td>' . ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '✔ etkin' : '✖ kapalı — cPanel’de AutoSSL’i açın ve .htaccess’teki yönlendirmeyi etkinleştirin') . '</td></tr>'
        . '<tr><th>Kart ile ödeme</th><td>' . ($cd['enabled'] ? (pay_enabled() ? ('✔ açık · ' . h(pay_gateways()[$cd['gateway']] ?? $cd['gateway']) . ($cd['test_mode'] ? ' · TEST modu' : ' · canlı')) : '✖ açık ama bilgiler eksik') : '○ kapalı') . '</td></tr>'
        . '<tr><th>Ödeme kayıtları</th><td class="muted" style="font-family:ui-monospace,monospace;font-size:12px;white-space:pre-wrap;max-height:200px;overflow:auto">' . h(implode("\n", pay_log_tail(12)) ?: 'kayıt yok') . '</td></tr>'
        . '<tr><th>Son e-posta kayıtları</th><td class="muted">' . h(implode(' · ', array_slice(array_reverse(array_filter(explode("\n", (string)@file_get_contents(MAIL_LOG)))), 0, 3)) ?: 'kayıt yok') . '</td></tr>'
        . '</table></div>';
}
