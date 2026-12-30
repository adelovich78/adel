<?php
// Envoi des e-mails (confirmation de commande, suivi, bülten) + journal.
defined('YOM_LIB') || exit;

function mail_from(): string
{
    $set = trim((string)cfg('store.mail_from'));
    if ($set !== '') return $set;
    // SMTP ile gönderirken çoğu sunucu, gönderenin doğrulanan kutu ile aynı
    // olmasını ister; bu yüzden boş bırakıldığında SMTP kullanıcısı kullanılır.
    if (smtp_ready()) {
        $user = trim((string)cfg('mail.user'));
        if (valid_email($user)) return $user;
    }
    $host = preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'yildizotomarket.com'));
    return 'no-reply@' . $host;
}

function mail_to_shop(): string
{
    $t = trim((string)cfg('store.order_mail_to'));
    return $t !== '' ? $t : (string)cfg('company.email');
}

function send_mail(string $to, string $subject, string $html, string $replyTo = '', string $extraHeader = ''): bool
{
    if (!valid_email($to)) return false;
    $from = mail_from();
    $brand = (string)cfg('company.brand');
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: ' . mb_encode_mimeheader($brand, 'UTF-8') . ' <' . $from . '>',
        'X-Mailer: YildizOtoMarket/' . YOM_VERSION,
    ];
    if ($replyTo !== '' && valid_email($replyTo)) $headers[] = 'Reply-To: ' . $replyTo;
    if ($extraHeader !== '') $headers[] = $extraHeader;

    $subjectEnc = mb_encode_mimeheader($subject, 'UTF-8');
    $body       = mail_html($subject, $html);

    $ok = false; $via = 'mail()'; $detail = '';
    try {
        if (smtp_ready()) {
            $via = 'SMTP';
            [$ok, $detail] = smtp_send($to, $subjectEnc, $body, $headers, $from);
        } elseif (function_exists('mail')) {
            $ok = @mail($to, $subjectEnc, $body, implode("\r\n", $headers), '-f' . $from);
        } else {
            $detail = 'mail() kapalı ve SMTP yapılandırılmamış.';
        }
    } catch (Throwable $e) { $ok = false; $detail = $e->getMessage(); }

    try {
        ensure_data_dir();
        $line = sprintf("[%s] %s → %s · %s · %s\n", date('c'), $ok ? 'OK ' : 'HATA', $to, $subject, $via);
        if (!$ok && $detail !== '') {
            // Hata ayrıntısı günlüğe girintili eklenir; şifre asla yazılmaz.
            $line .= '    ' . str_replace("\n", "\n    ", smtp_scrub($detail)) . "\n";
        }
        @file_put_contents(MAIL_LOG, $line, FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) { /* journal facultatif */ }
    return $ok;
}

/** Gabarit HTML commun des e-mails. */
function mail_html(string $title, string $body): string
{
    $c = cfg('company');
    $logo = site_url('/icon-192.png');
    return '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;background:#f4f6fa;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#141a2b">'
        . '<div style="max-width:640px;margin:0 auto;padding:24px 16px">'
        . '<div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">'
        . '<img src="' . e($logo) . '" width="44" height="44" alt="" style="border-radius:10px">'
        . '<div><div style="font-weight:800;font-size:18px;letter-spacing:.04em">' . e($c['brand']) . '</div>'
        . '<div style="font-size:12px;color:#6b7590">' . e($c['hours']) . '</div></div></div>'
        . '<div style="background:#fff;border:1px solid #e3e7ef;border-radius:16px;padding:22px">' . $body . '</div>'
        . '<div style="font-size:12px;color:#6b7590;margin-top:16px;line-height:1.6">'
        . e(seller_name()) . '<br>' . e($c['address']) . '<br>'
        . 'Tel: ' . e($c['phone']) . ' · E-posta: ' . e($c['email']) . '<br>'
        . '<a href="' . e(site_url('/yasal/?s=kvkk')) . '" style="color:#2c4178">KVKK Aydınlatma Metni</a> · '
        . '<a href="' . e(site_url('/yasal/?s=mesafeli-satis')) . '" style="color:#2c4178">Mesafeli Satış Sözleşmesi</a> · '
        . '<a href="' . e(site_url('/yasal/?s=iade')) . '" style="color:#2c4178">İptal ve İade</a>'
        . '</div></div></body></html>';
}

function order_items_table(array $o): string
{
    $rows = '';
    foreach ((array)$o['items'] as $it) {
        $rows .= '<tr><td style="padding:8px 0;border-bottom:1px solid #eef1f7">' . e($it['name'])
            . ($it['size'] !== '' ? '<div style="color:#6b7590;font-size:12px">' . e($it['size']) . '</div>' : '')
            . (($dn = depozito_notu((float)($it['deposit'] ?? 0))) !== '' ? '<div style="color:#6b7590;font-size:12px">' . e($dn) . '</div>' : '')
            . '</td><td style="padding:8px 0;border-bottom:1px solid #eef1f7;text-align:center">' . (int)$it['qty']
            . '</td><td style="padding:8px 0;border-bottom:1px solid #eef1f7;text-align:right;white-space:nowrap">' . e(money_tl((float)$it['line'])) . '</td></tr>';
    }
    $t = $o['totals'];
    $sum = fn($l, $v, $b = false) => '<tr><td colspan="2" style="padding:4px 0;' . ($b ? 'font-weight:800;font-size:16px' : 'color:#6b7590') . '">' . $l
        . '</td><td style="padding:4px 0;text-align:right;white-space:nowrap;' . ($b ? 'font-weight:800;font-size:16px' : '') . '">' . e(money_tl((float)$v)) . '</td></tr>';
    $out = '<table style="width:100%;border-collapse:collapse;font-size:14px">'
        . '<tr><th style="text-align:left;font-size:12px;color:#6b7590;padding-bottom:6px">ÜRÜN</th><th style="font-size:12px;color:#6b7590">ADET</th><th style="text-align:right;font-size:12px;color:#6b7590">TUTAR</th></tr>'
        . $rows
        . '<tr><td colspan="3" style="height:10px"></td></tr>'
        . $sum('Ara toplam', ($t['discount'] ?? 0) > 0 ? ($t['items_list'] ?? $t['items']) : $t['items']);
    if (($t['discount'] ?? 0) > 0) $out .= $sum('İndirim', -$t['discount']);
    $out .= $sum('Kargo', $t['shipping']);
    if (($t['cod_fee'] ?? 0) > 0) $out .= $sum('Kapıda ödeme hizmet bedeli', $t['cod_fee']);
    $out .= $sum('Genel toplam (KDV dahil)', $t['total'], true)
        . '<tr><td colspan="3" style="color:#6b7590;font-size:12px;padding-top:4px">İçindeki KDV (%' . (int)$t['kdv_rate'] . '): ' . e(money_tl((float)$t['kdv_amount'])) . '</td></tr>'
        . '</table>';
    return $out;
}

function order_summary_block(array $o): string
{
    $d = $o['delivery']; $p = $o['payment']; $cu = $o['customer'];
    $addr = $d['method'] === 'pickup'
        ? 'Mağazadan teslim alma — ' . (string)cfg('company.address')
        : nl2br(e(adres_satiri($d, "\n")));
    return '<table style="width:100%;font-size:14px;line-height:1.6"><tr>'
        . '<td style="vertical-align:top;width:50%"><b>Teslimat</b><br>' . e(delivery_label($d['method'])) . '<br>' . $addr . '</td>'
        . '<td style="vertical-align:top"><b>Ödeme</b><br>' . e(payment_label($p['method'])) . '<br>'
        . '<b style="display:block;margin-top:10px">Alıcı</b>' . e($cu['name']) . '<br>' . e($cu['phone']) . '<br>' . e($cu['email'])
        . '</td></tr></table>';
}

/** E-mail de confirmation au client : vaut « kalıcı veri saklayıcısı » (art. 5 du règlement). */
function mail_order_customer(array $o): bool
{
    $url = order_public_url($o);
    $pay = '';
    if ($o['payment']['method'] === 'havale') {
        $pay = '<div style="background:#f6f8fc;border:1px solid #e3e7ef;border-radius:12px;padding:14px;margin-top:16px">'
            . '<b>Havale / EFT bilgileri</b><br>' . nl2br(e(trim(
                (string)cfg('payment.bank') . "\n" . (string)cfg('payment.iban_name') . "\nIBAN: " . iban_yaz((string)cfg('payment.iban'))
            ))) . '<br><span style="color:#6b7590;font-size:13px">Açıklama kısmına sipariş numaranızı (' . e($o['no']) . ') yazınız. '
            . 'Ödemesi 3 iş günü içinde ulaşmayan siparişler iptal edilir.</span></div>';
    }
    $body = '<h2 style="margin:0 0 6px;font-size:20px">Siparişiniz alındı</h2>'
        . '<p style="margin:0 0 16px;color:#6b7590">Sipariş numaranız <b style="color:#141a2b">' . e($o['no']) . '</b> · ' . e(date('d.m.Y H:i', strtotime($o['created']))) . '</p>'
        . order_items_table($o)
        . '<div style="height:14px"></div>'
        . order_summary_block($o)
        . $pay
        . '<p style="margin:18px 0 0"><a href="' . e($url) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Siparişimi takip et</a></p>'
        . '<hr style="border:0;border-top:1px solid #eef1f7;margin:20px 0">'
        . '<p style="font-size:13px;color:#6b7590;line-height:1.7;margin:0">'
        . 'Bu e-posta, Mesafeli Sözleşmeler Yönetmeliği uyarınca <b>ön bilgilendirme formu</b> ve <b>mesafeli satış sözleşmesi</b> örneğinin kalıcı veri saklayıcısı ile tarafınıza iletilmesi yerine geçer. '
        . 'Sözleşme metinlerine şu bağlantılardan ulaşabilirsiniz: '
        . '<a href="' . e(site_url('/yasal/?s=on-bilgilendirme')) . '">Ön Bilgilendirme Formu</a>, '
        . '<a href="' . e(site_url('/yasal/?s=mesafeli-satis')) . '">Mesafeli Satış Sözleşmesi</a>. '
        . 'Cayma hakkınızı, teslim tarihinden itibaren <b>' . (int)cfg('legal.return_days', 14) . ' gün</b> içinde kullanabilirsiniz.'
        . '</p>';
    return send_mail((string)$o['customer']['email'], 'Siparişiniz alındı · ' . $o['no'], $body, (string)cfg('company.email'));
}

function mail_order_shop(array $o): bool
{
    $body = '<h2 style="margin:0 0 6px;font-size:20px">Yeni sipariş: ' . e($o['no']) . '</h2>'
        . '<p style="margin:0 0 16px;color:#6b7590">' . e(date('d.m.Y H:i', strtotime($o['created']))) . ' · ' . e(payment_label($o['payment']['method'])) . '</p>'
        . order_items_table($o) . '<div style="height:14px"></div>' . order_summary_block($o)
        . ($o['note'] !== '' ? '<p style="margin-top:14px"><b>Müşteri notu:</b><br>' . nl2br(e($o['note'])) . '</p>' : '')
        . '<p style="margin:18px 0 0"><a href="' . e(site_url('/admin/?p=order&no=' . rawurlencode($o['no']))) . '" style="display:inline-block;background:#1b2a4f;color:#fff;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Yönetim panelinde aç</a></p>';
    return send_mail(mail_to_shop(), 'Yeni sipariş ' . $o['no'] . ' · ' . money($o['totals']['total']) . ' ₺', $body, (string)$o['customer']['email']);
}

function mail_order_status(array $o, string $note = ''): bool
{
    $st = $o['status'];
    $track = trim((string)($o['shipment']['tracking'] ?? ''));
    $link = $track !== '' ? tracking_link($track) : '';
    $texts = [
        'confirmed' => 'Siparişiniz onaylandı ve hazırlanmaya alınıyor.',
        'preparing' => 'Siparişiniz hazırlanıyor.',
        'shipped'   => 'Siparişiniz ' . (string)($o['shipment']['carrier'] ?: cfg('shipping.carrier')) . ' ile kargoya verildi.',
        'delivered' => 'Siparişiniz teslim edildi. Bizi tercih ettiğiniz için teşekkür ederiz.',
        'cancelled' => 'Siparişiniz iptal edildi.',
        'returned'  => 'İade / cayma talebiniz kaydedildi.',
        'refunded'  => 'Sipariş bedeliniz iade edildi. Bankanıza bağlı olarak hesabınıza geçmesi birkaç iş günü sürebilir.',
    ];
    $body = '<h2 style="margin:0 0 6px;font-size:20px">' . e(status_label($st)) . ' · ' . e($o['no']) . '</h2>'
        . '<p style="margin:0 0 14px">' . e($texts[$st] ?? 'Siparişinizin durumu güncellendi.') . '</p>'
        . ($note !== '' ? '<p style="margin:0 0 14px;color:#6b7590">' . nl2br(e($note)) . '</p>' : '')
        . ($track !== '' ? '<p style="margin:0 0 14px"><b>Kargo takip no:</b> ' . e($track)
            . ($link ? '<br><a href="' . e($link) . '" style="color:#2c4178">Gönderiyi sorgula</a>' : '') . '</p>' : '')
        . ($st === 'delivered' ? yorum_daveti($o) : '')
        . order_items_table($o)
        . '<p style="margin:18px 0 0"><a href="' . e(order_public_url($o)) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Sipariş detayı</a></p>';
    return send_mail((string)$o['customer']['email'], status_label($st) . ' · ' . $o['no'], $body, (string)cfg('company.email'));
}

function mail_sub_confirm(array $s): bool
{
    $url = site_url('/abonelik/?onay=' . rawurlencode($s['token']));
    $body = '<h2 style="margin:0 0 10px;font-size:20px">E-posta adresinizi onaylayın</h2>'
        . '<p style="margin:0 0 16px">Kampanya ve yeni ürün duyurularımızı almak için aşağıdaki düğmeye tıklayarak aboneliğinizi onaylayın. '
        . 'Onaylamazsanız size hiçbir ileti göndermeyiz.</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Aboneliğimi onaylıyorum</a></p>'
        . '<p style="font-size:13px;color:#6b7590;margin-top:18px">Bu isteği siz yapmadıysanız bu e-postayı yok sayabilirsiniz. '
        . 'Ticari elektronik iletileri dilediğiniz zaman, iletilerdeki bağlantıdan veya İleti Yönetim Sistemi (İYS) üzerinden reddedebilirsiniz.</p>';
    return send_mail((string)$s['email'], 'Abonelik onayı · ' . (string)cfg('company.brand'), $body);
}

// ---------------------------------------------------------------
//  Comptes clients
// ---------------------------------------------------------------
function mail_account_welcome(array $acc): bool
{
    $url = site_url('/hesap/?p=dogrula&t=' . rawurlencode((string)$acc['verify_token']));
    $body = '<h2 style="margin:0 0 10px;font-size:20px">Hoş geldiniz!</h2>'
        . '<p style="margin:0 0 14px">' . e((string)cfg('company.brand')) . ' üyelik hesabınız oluşturuldu. '
        . 'Artık siparişlerinizi takip edebilir, adreslerinizi kaydedebilir ve geçmiş siparişlerinizi görebilirsiniz.</p>'
        . '<p style="margin:0 0 16px">E-posta adresinizi doğrulamak için:</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">E-postamı doğrula</a></p>'
        . '<p style="font-size:13px;color:#6b7590;margin-top:18px">Hesabınıza giriş: <a href="' . e(site_url('/hesap/')) . '">' . e(site_url('/hesap/')) . '</a><br>'
        . 'Bu hesabı siz oluşturmadıysanız bu e-postayı yok sayın; hesap doğrulanmadan kullanılamaz hale gelir.</p>';
    return send_mail((string)$acc['email'], 'Hesabınız oluşturuldu · ' . (string)cfg('company.brand'), $body);
}

function mail_account_verify(array $acc): bool
{
    $url = site_url('/hesap/?p=dogrula&t=' . rawurlencode((string)$acc['verify_token']));
    $body = '<h2 style="margin:0 0 10px;font-size:20px">E-posta doğrulama</h2>'
        . '<p style="margin:0 0 16px">Hesabınızın e-posta adresini doğrulamak için aşağıdaki düğmeye tıklayın.</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">E-postamı doğrula</a></p>';
    return send_mail((string)$acc['email'], 'E-posta doğrulama · ' . (string)cfg('company.brand'), $body);
}

function mail_account_reset(array $acc, string $token): bool
{
    $url = site_url('/hesap/?p=sifre-sifirla&t=' . rawurlencode($token));
    $body = '<h2 style="margin:0 0 10px;font-size:20px">Şifre sıfırlama</h2>'
        . '<p style="margin:0 0 16px">Hesabınızın şifresini sıfırlamak için aşağıdaki düğmeye tıklayın. '
        . 'Bu bağlantı <b>2 saat</b> geçerlidir ve yalnızca bir kez kullanılabilir.</p>'
        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Yeni şifre belirle</a></p>'
        . '<p style="font-size:13px;color:#6b7590;margin-top:18px">Bu isteği siz yapmadıysanız hiçbir şey yapmanıza gerek yok; '
        . 'mevcut şifreniz değişmez. Hesabınızın güvenliğinden şüpheleniyorsanız bize ulaşın: ' . e((string)cfg('company.phone')) . '</p>';
    return send_mail((string)$acc['email'], 'Şifre sıfırlama · ' . (string)cfg('company.brand'), $body);
}

function mail_account_password_changed(array $acc): bool
{
    $body = '<h2 style="margin:0 0 10px;font-size:20px">Şifreniz değiştirildi</h2>'
        . '<p style="margin:0 0 14px">Hesabınızın şifresi ' . e(date('d.m.Y H:i')) . ' tarihinde değiştirildi.</p>'
        . '<p style="font-size:13px;color:#6b7590">Bu işlemi siz yapmadıysanız hemen bizimle iletişime geçin: '
        . e((string)cfg('company.phone')) . ' · ' . e((string)cfg('company.email')) . '</p>';
    return send_mail((string)$acc['email'], 'Şifreniz değiştirildi · ' . (string)cfg('company.brand'), $body);
}

function mail_account_deleted(array $acc): bool
{
    $body = '<h2 style="margin:0 0 10px;font-size:20px">Hesabınız silindi</h2>'
        . '<p style="margin:0 0 14px">Talebiniz üzerine üyelik hesabınız ve kayıtlı adresleriniz silindi.</p>'
        . '<p style="font-size:13px;color:#6b7590;line-height:1.7">Vergi Usul Kanunu ve Türk Ticaret Kanunu gereği '
        . 'fatura ve sipariş kayıtları yasal saklama süresi boyunca (10 yıl) saklanmak zorundadır; bu kayıtlar '
        . 'yalnızca yasal yükümlülükler için tutulur ve pazarlama amacıyla kullanılmaz. '
        . 'KVKK kapsamındaki haklarınız için: <a href="' . e(site_url('/yasal/?s=basvuru')) . '">Veri Sahibi Başvuru Formu</a></p>';
    return send_mail((string)$acc['email'], 'Hesabınız silindi · ' . (string)cfg('company.brand'), $body);
}
