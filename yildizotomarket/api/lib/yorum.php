<?php
// Ürün yorumları: yalnızca teslim edilmiş siparişin müşterisi yazabilir, yönetici onayından sonra yayımlanır.
// Dayanak: Ticari Reklam ve Haksız Ticari Uygulamalar Yönetmeliği m.28/B (R.G. 1/7/2026-33297):
// satın alma doğrulanır, kurallar yorumların yanında yazar, olumlu/olumsuz ayrımı yapılmaz,
// en az bir yıl yayında kalır, tarihe göre sıralanır, yayımlanmayan yorumun nedeni müşteriye bildirilir.
defined('YOM_LIB') || exit;

const YORUM_UZUNLUK = 1000;

/** Yayımlamama nedenleri. "Düşük puan" bir neden değildir ve eklenemez. */
const YORUM_RED = [
    'hakaret' => 'Hakaret, küfür veya tehdit içeriyor',
    'kisisel' => 'Kişisel bilgi içeriyor (ad, telefon, adres, plaka gibi)',
    'reklam'  => 'Reklam ya da başka bir siteye bağlantı içeriyor',
    'ilgisiz' => 'Ürün, satıcı veya teslimatla ilgisi yok',
    'hukuk'   => 'Mevzuata aykırı içerik barındırıyor',
];

function yorum_durumlari(): array
{
    return ['pending' => ['Onay bekliyor', '#b45309'], 'approved' => ['Yayında', '#16a34a'], 'rejected' => ['Yayımlanmadı', '#6b7280']];
}

function yorumlar_yukle(): array { return array_values(array_filter(read_json(REVIEWS_FILE) ?? [], 'is_array')); }

/** Kayıtları kilit altında değiştirir: $fn listeyi alır, yeni listeyi döndürür. */
function yorumlar_degistir(callable $fn): void
{
    with_lock('reviews', static fn() => write_json(REVIEWS_FILE, array_values($fn(yorumlar_yukle()))));
}

function yorum_bul(string $id): ?array
{
    foreach (yorumlar_yukle() as $y) if ($y['id'] === $id) return $y;
    return null;
}

/** Bir ürünün yayındaki yorumları, en yeni önce. */
function urun_yorumlari(string $urun): array
{
    $l = array_values(array_filter(yorumlar_yukle(), static fn(array $y): bool => $y['product'] === $urun && $y['status'] === 'approved'));
    usort($l, static fn(array $a, array $b): int => strcmp($b['created'], $a['created']));
    return $l;
}

/** Bir siparişin yorumları: [ürün kodu => yorum]. */
function siparis_yorumlari(string $no): array
{
    $l = [];
    foreach (yorumlar_yukle() as $y) if ($y['order'] === $no) $l[$y['product']] = $y;
    return $l;
}

/** Siparişte değerlendirilebilecek ürünler: teslim edilmiş ve hâlâ katalogda olanlar. */
function yorumlanabilir(array $o): array
{
    if (($o['status'] ?? '') !== 'delivered') return [];
    $l = [];
    foreach ((array)$o['items'] as $it) {
        $p = product_get((string)$it['id']);
        if ($p && $p['active']) $l[$p['id']] = $p;
    }
    return $l;
}

function yorum_url(array $o, string $urun = '', int $puan = 0): string
{
    return '/yorum/?no=' . rawurlencode((string)$o['no']) . '&t=' . rawurlencode((string)$o['token'])
        . ($puan ? '&u=' . rawurlencode($urun) . '&p=' . $puan : '') . ($urun !== '' ? '#u-' . rawurlencode($urun) : '');
}

/** "Mehmet Yıldız" → "M*** Y***" : sitede müşterinin adı açık yazılmaz. */
function yorum_adi(string $ad): string
{
    $l = preg_split('/\s+/u', trim($ad), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    if (count($l) > 2) $l = [$l[0], end($l)];
    return implode(' ', array_map(static fn(string $x): string => mb_strtoupper(mb_substr($x, 0, 1)) . '***', $l));
}

/** Müşterinin yorumunu kaydeder. Aynı siparişteki aynı ürün için yeniden yazılırsa eskisinin yerine geçer. */
function yorum_kaydet(array $o, string $urun, int $puan, string $metin): array
{
    if (!isset(yorumlanabilir($o)[$urun])) throw new RuntimeException('Bu ürün için yorum yazılamıyor.');
    if ($puan < 1 || $puan > 5) throw new RuntimeException('Lütfen 1 ile 5 arasında bir puan verin.');
    $metin = trim((string)preg_replace(['/[^\P{C}\n]/u', '/\n{3,}/'], ['', "\n\n"], str_replace("\r\n", "\n", $metin)));
    $y = [
        'id' => new_token(8), 'order' => (string)$o['no'], 'product' => $urun, 'name' => yorum_adi((string)$o['customer']['name']),
        'stars' => $puan, 'text' => mb_substr($metin, 0, YORUM_UZUNLUK), 'created' => date('c'),
        'status' => 'pending', 'reason' => '', 'reply' => '', 'reply_at' => '',
    ];
    yorumlar_degistir(static function (array $l) use ($y): array {
        $l = array_filter($l, static fn(array $x): bool => $x['order'] !== $y['order'] || $x['product'] !== $y['product']);
        array_unshift($l, $y);
        return $l;
    });
    log_event('review', $o['no'] . ' · ' . $urun . ' · ' . $puan . ' yıldız');
    return $y;
}

/** ★★★★☆ — puanı yarım yıldıza kadar gösterir. */
function yildiz(float $puan): string
{
    $en = page_lang() === 'en';
    $y = number_format($puan, fmod($puan, 1.0) ? 1 : 0, $en ? '.' : ',', '');
    return '<span class="yz" role="img" aria-label="' . ($en ? $y . ' out of 5' : '5 üzerinden ' . $y) . '" style="--y:' . round($puan * 20, 1) . '%">★★★★★</span>';
}

const YILDIZ_CSS = '.yz{display:inline-block;letter-spacing:2px;line-height:1;background:linear-gradient(90deg,var(--amber) var(--y),color-mix(in oklab,var(--muted) 45%,transparent) var(--y));-webkit-background-clip:text;background-clip:text;color:transparent}';

function yorum_kurallari(bool $en = false): string
{
    $m = $en ? [
        'Only customers whose order has been delivered can review a product; every review is checked against its order.',
        'Positive and negative reviews are treated alike. Reviews are listed by date, newest first, and stay online for at least one year.',
        'You may write about the product, the seller or the delivery. Insults, personal data, advertising, unrelated or unlawful content is not published; the customer is told why by e-mail and may correct the review.',
        'We give no discount or gift in return for a review.',
    ] : [
        'Yalnızca siparişi teslim edilmiş müşteriler yorum yazabilir; her yorum siparişiyle eşleştirilerek doğrulanır.',
        'Olumlu ve olumsuz yorumlar arasında ayrım yapılmaz. Yorumlar tarihe göre, en yeniden eskiye sıralanır ve en az bir yıl yayında kalır.',
        'Ürün, satıcı ve teslimat hakkında yazabilirsiniz. Hakaret, kişisel bilgi, reklam, alışverişle ilgisiz ya da mevzuata aykırı içerik yayımlanmaz; nedeni müşteriye e-postayla bildirilir ve yorum düzeltilebilir.',
        'Yorum karşılığında indirim ya da hediye verilmez.',
    ];
    return '<details class="yr-kural"><summary>' . ($en ? 'Review rules' : 'Yorum kuralları') . '</summary><ul><li>' . implode('</li><li>', array_map('e', $m)) . '</li></ul></details>';
}

/** Google için puan ortalaması ve yorumlar; yorum yoksa hiçbir şey eklenmez. */
function ld_yorumlar(array $l): array
{
    if (!$l) return [];
    return [
        'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => round(array_sum(array_column($l, 'stars')) / count($l), 1),
            'reviewCount' => count($l), 'bestRating' => 5, 'worstRating' => 1],
        'review' => array_map(static fn(array $y): array => array_filter([
            '@type' => 'Review', 'author' => ['@type' => 'Person', 'name' => $y['name']], 'datePublished' => substr($y['created'], 0, 10),
            'reviewBody' => $y['text'], 'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $y['stars'], 'bestRating' => 5, 'worstRating' => 1],
        ]), array_slice($l, 0, 10)),
    ];
}

// ---------- E-postalar ----------

/** "Teslim edildi" e-postasındaki değerlendirme bölümü: her ürün için beş yıldız. Kampanya içermez. */
function yorum_daveti(array $o): string
{
    $var = siparis_yorumlari((string)$o['no']);
    $h = '';
    foreach (yorumlanabilir($o) as $id => $p) {
        if (isset($var[$id])) continue;
        $y = '';
        for ($i = 1; $i <= 5; $i++) {
            $y .= '<a href="' . e(site_url(yorum_url($o, $id, $i))) . '" title="' . $i . ' yıldız" style="color:#f2a516;text-decoration:none;font-size:30px;line-height:1;padding:0 4px">★</a>';
        }
        $h .= '<tr><td style="padding:12px 0;border-top:1px solid #eef1f7"><b>' . e($p['name']['tr']) . '</b><div style="margin-top:8px">' . $y . '</div></td></tr>';
    }
    return $h === '' ? '' : '<div style="background:#f6f8fc;border:1px solid #e3e7ef;border-radius:12px;padding:16px;margin:0 0 18px">'
        . '<b style="font-size:16px">Ürünlerinizi değerlendirin</b>'
        . '<p style="margin:4px 0 10px;color:#6b7590;font-size:14px">Yıldıza dokunun, isterseniz birkaç cümle yazın. Yorumunuz diğer müşterilere yol gösterir.</p>'
        . '<table style="width:100%;border-collapse:collapse;font-size:14px">' . $h . '</table></div>';
}

function mail_yorum_magaza(array $y): bool
{
    $p = product_get($y['product']);
    return send_mail(mail_to_shop(), 'Yeni yorum onay bekliyor · ' . $y['stars'] . ' yıldız',
        '<h2 style="margin:0 0 10px;font-size:20px">Yeni yorum onay bekliyor</h2><p style="margin:0 0 6px"><b>' . e($p['name']['tr'] ?? $y['product']) . '</b> · ' . $y['stars'] . ' / 5 · ' . e($y['order']) . '</p>'
        . ($y['text'] !== '' ? '<p style="margin:0 0 16px">' . nl2br(e($y['text'])) . '</p>' : '')
        . '<p><a href="' . e(site_url('/admin/?p=reviews')) . '" style="display:inline-block;background:#1b2a4f;color:#fff;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Yönetim panelinde aç</a></p>');
}

/** Yayımlanmayan yorumun nedeni müşteriye bildirilir (m.28/B-4). */
function mail_yorum_red(array $y): bool
{
    $o = order_find($y['order']);
    if (!$o) return false;
    $p = product_get($y['product']);
    return send_mail((string)$o['customer']['email'], 'Yorumunuz yayımlanamadı · ' . (string)cfg('company.brand'),
        '<h2 style="margin:0 0 10px;font-size:20px">Yorumunuz yayımlanamadı</h2>'
        . '<p style="margin:0 0 12px"><b>' . e($p['name']['tr'] ?? $y['product']) . '</b> için yazdığınız yorum, yorum kurallarımıza uymadığı için yayımlanmadı.</p>'
        . '<p style="margin:0 0 12px"><b>Neden:</b> ' . e(YORUM_RED[$y['reason']] ?? '') . '</p>'
        . '<p style="margin:0 0 16px">Verdiğiniz puanın bu kararda etkisi yoktur. Metni düzeltip yeniden gönderebilirsiniz.</p>'
        . '<p><a href="' . e(site_url(yorum_url($o, $y['product']))) . '" style="display:inline-block;background:#f2a516;color:#1b1300;font-weight:700;text-decoration:none;padding:12px 18px;border-radius:10px">Yorumumu düzenle</a></p>',
        (string)cfg('company.email'));
}
