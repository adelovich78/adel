<?php
// Paramètres de la boutique (shop-data/settings.json), modifiables depuis l'admin.
defined('YOM_LIB') || exit;

function default_settings(): array
{
    return [
        'company' => [
            'brand'      => 'Yıldız Oto Market',
            'legal_name' => 'Yıldız Ticaret',                     // Ticaret unvanı (vergi levhasındaki)
            'owner'      => 'Mehmet Yıldız',                      // Yetkili kişi
            'address'    => 'Kanal Mah. Ahmet Vefik Paşa Cd. No: 26/A, 07080 Kepez / Antalya',
            'phone'      => '0242 332 00 55',
            'whatsapp'   => '902423320055',
            'email'      => 'info@yildizotomarket.com',
            'web'        => 'https://www.yildizotomarket.com',
            'tax_office' => 'Düden',                              // Vergi dairesi
            // Vergi kimlik numarası. TC kimlik numarası buraya YAZILMAZ:
            // yasal metinlerde yayımlanır ve kimlik numarası herkese açılmamalıdır.
            'tax_no'     => '9630015154',
            'mersis'     => '',
            // Ticaret sicil numarası (fişte "TİC SİC NO" olarak yazar).
            'trade_reg'  => '07/171532',
            'etbis'      => '',                                   // ETBİS kayıt / doğrulama bağlantısı
            'kep'        => '',
            'chamber'    => 'Antalya Esnaf ve Sanatkârlar Odaları Birliği',
            'hours'      => 'Pazartesi – Cumartesi 08:00 – 20:00 · Pazar kapalı',
        ],
        'shipping' => [
            'carrier'      => 'Yurtiçi Kargo',
            'tracking_url' => 'https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code={code}',
            'fee'          => 149.0,
            'free_over'    => 2500.0,
            'eta'          => '1–3 iş günü',
            'cutoff'       => 'Hafta içi saat 15:00’e kadar verilen siparişler aynı gün kargoya teslim edilir.',
            'pickup'       => true,
            'pickup_note'  => 'Siparişinizi Kepez’deki dükkânımızdan ücretsiz teslim alabilirsiniz.',
            'bulky_note'   => 'Akü, antifriz ve benzeri ağır/tehlikeli ürünlerde kargo ücreti desiye göre değişebilir; farkı sipariş onayında bildiririz.',
        ],
        'payment' => [
            'transfer'      => true,
            'iban'          => 'TR840001500158007312492422',
            'iban_name'     => 'Mehmet Yıldız',
            'bank'          => 'VakıfBank',
            'cod'           => true,          // Kapıda ödeme
            'cod_fee'       => 60.0,
            'store'         => true,          // Mağazada ödeme
            'card_note'     => 'Kredi kartı ile online ödeme yakında eklenecektir.',
        ],
        'card' => [
            'enabled'          => false,                       // Kredi/banka kartı ile ödeme
            'gateway'          => 'vakifbank',
            'test_mode'        => true,
            'merchant_id'      => '',                          // VakıfBank MerchantId / PayTR merchant_id
            'merchant_password'=> '',                          // VakıfBank MerchantPassword
            'terminal_no'      => '',                          // VakıfBank TerminalNo
            'merchant_type'    => '0',
            'merchant_key'     => '',                          // PayTR
            'merchant_salt'    => '',                          // PayTR
            'enrollment_url'   => '',                          // boş = VakıfBank varsayılan adresi
            'currency'         => '949',
            'max_installment'  => 0,
            'success_codes'    => '0000,00',
            'note'             => 'Kartınız bankanın güvenli 3D Secure sayfasında işlenir; kart bilgileriniz sitemize hiçbir zaman kaydedilmez.',
        ],
        'store' => [
            'open'            => true,
            'closed_note'     => 'Mağaza geçici olarak sipariş almıyor. Lütfen bizi telefonla arayın.',
            'min_order'       => 0.0,
            'kdv'             => 20,
            'low_stock_at'    => 3,
            'hide_out_of_stock' => false,
            'show_badges'     => true,
            'order_mail_to'   => '',          // boş ise company.email
            'mail_from'       => '',          // boş ise no-reply@<host>
            'order_prefix'    => 'YOM',
            'marketing_optin' => true,
        ],
        'mail' => [
            'transport' => 'php',          // 'php' = sunucunun mail() fonksiyonu, 'smtp' = dış posta sunucusu
            'host'      => '',             // ör. mail.yildizotomarket.com
            'port'      => 587,            // 587 = STARTTLS, 465 = SSL
            'secure'    => 'tls',          // tls | ssl | none
            'user'      => '',             // tam e-posta adresi
            'pass'      => '',             // posta kutusu şifresi (sadece shop-data içinde tutulur)
            'verify'    => true,           // sunucu sertifikasını doğrula (sertifika adı uyuşmuyorsa kapatılabilir)
            'timeout'   => 15,
        ],
        'legal' => [
            'updated'       => '',
            'return_days'   => 14,
            'warranty'      => 'Satılan ürünler, üretici/ithalatçı garantisi kapsamındadır. Akülerde üretici firmanın belirlediği garanti süresi geçerlidir.',
            'complaint'     => 'Tüketici Hakem Heyetleri ve Tüketici Mahkemeleri',
        ],
    ];
}

/**
 * Yasal olarak yayımlanması zorunlu alanlar. Kayıtlı ayarlarda boş
 * bırakılmışlarsa varsayılan değer kullanılır: site bu bilgiler olmadan
 * mevzuata uygun olmaz ve eski kurulumlarda bu alanlar boş kalmıştı.
 */
function settings_fallback_keys(): array
{
    return [
        'company' => ['legal_name', 'owner', 'tax_office', 'tax_no', 'trade_reg'],
        'payment' => ['iban', 'iban_name', 'bank'],
    ];
}

/** Varsayılanı değişen, kullanıcının elle değiştirmediği metinler. */
function settings_migrations(): array
{
    return [
        // İşyeri adresi vergi levhasına göre düzeltildi (26/7 → 26/A).
        'company.address' => [
            'Kanal Mah. Ahmet Vefik Paşa Cd. No: 26/7, 07080 Kepez / Antalya'
                => 'Kanal Mah. Ahmet Vefik Paşa Cd. No: 26/A, 07080 Kepez / Antalya',
        ],
    ];
}

function settings(bool $fresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$fresh) return $cache;
    $saved = read_json(SETTINGS_FILE) ?? [];
    $out = default_settings();
    $fb  = settings_fallback_keys();
    $mig = settings_migrations();
    foreach ($out as $grp => $vals) {
        foreach ($vals as $k => $def) {
            if (!array_key_exists($k, (array)($saved[$grp] ?? []))) continue;   // non enregistré : on garde le défaut
            $v = $saved[$grp][$k];
            if (is_bool($def))      { $out[$grp][$k] = (bool)$v; continue; }
            if (is_float($def))     { $out[$grp][$k] = (float)$v; continue; }
            if (is_int($def))       { $out[$grp][$k] = (int)$v; continue; }
            $v = is_scalar($v) ? (string)$v : $def;
            // Zorunlu alan boş kaydedilmişse varsayılana düşülür.
            if (trim($v) === '' && (string)$def !== '' && in_array($k, $fb[$grp] ?? [], true)) $v = (string)$def;
            // Eski varsayılan aynen duruyorsa yenisiyle değiştirilir.
            $map = $mig[$grp . '.' . $k] ?? null;
            if ($map && isset($map[$v])) $v = $map[$v];
            $out[$grp][$k] = $v;
        }
    }
    return $cache = $out;
}

function save_settings(array $new): void
{
    write_json(SETTINGS_FILE, $new);
    settings(true);
}

function cfg(string $path, $default = null)
{
    [$g, $k] = array_pad(explode('.', $path, 2), 2, null);
    $s = settings();
    if ($k === null) return $s[$g] ?? $default;
    return $s[$g][$k] ?? $default;
}

/** Nom affiché du vendeur dans les documents légaux. */
function seller_name(): string
{
    $c = cfg('company');
    return trim((string)($c['legal_name'] ?: $c['brand']));
}

function site_url(string $path = '/'): string
{
    $host = $_SERVER['HTTP_HOST'] ?? parse_url((string)cfg('company.web'), PHP_URL_HOST) ?? 'localhost';
    // Alan adının her yazımı (www'li, http'li) tek adrese bağlanır; test sunucuları kendi adresinde kalır.
    if (preg_match('/^(www\.)?yildizotomarket\.com$/i', $host)) return 'https://yildizotomarket.com' . $path;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https://' : 'http://') . $host . $path;
}

function tracking_link(string $code): string
{
    $tpl = (string)cfg('shipping.tracking_url');
    if ($tpl === '' || $code === '') return '';
    return str_replace('{code}', rawurlencode($code), $tpl);
}
