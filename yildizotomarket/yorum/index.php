<?php
// Müşterinin aldığı ürünleri değerlendirdiği sayfa. Siparişin gizli bağlantısıyla açılır
// ("Teslim edildi" e-postası, sipariş takibi ve Hesabım sayfası bu bağlantıyı verir).
declare(strict_types=1);
require dirname(__DIR__) . '/api/lib.php';

$al = static fn(string $k): string => is_string($_REQUEST[$k] ?? null) ? trim($_REQUEST[$k]) : '';
$o = order_find($al('no'));
if ($o && !hash_equals((string)$o['token'], $al('t'))) $o = null;
header('Cache-Control: no-store, private');

$hata = '';
$secili = $al('u');                                   // e-postada dokunulan ürün ve yıldız
$puan = max(0, min(5, (int)$al('p')));
if ($o && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!rate_limit('review', 30, 3600)) throw new RuntimeException('Çok fazla deneme yapıldı. Lütfen daha sonra tekrar deneyin.');
        mail_yorum_magaza(yorum_kaydet($o, $secili, $puan, $al('metin')));
        header('Location: ' . yorum_url($o, $secili), true, 303);
        exit;
    } catch (RuntimeException $ex) { $hata = $ex->getMessage(); }
}

page_head('Ürün değerlendirme', '', true, YILDIZ_CSS . <<<'CSS'
.yr-u{display:flex;gap:18px;align-items:flex-start;scroll-margin-top:110px}
.yr-u>img{width:96px;height:96px;object-fit:contain;background:var(--img-bg);border:1px solid var(--line);border-radius:12px;padding:6px;flex:none}
.yr-u>div{flex:1;min-width:0}
.yr-u h2{margin:0 0 6px;font-size:17px;line-height:1.35}
.yr-p{border:0;margin:0 0 10px;padding:0;display:flex}
.yr-p legend{padding:0;font-size:14px;font-weight:700;margin-bottom:2px}
.yr-p label{position:relative;margin:0;padding:0 6px 0 0;font-size:38px;line-height:1.15;cursor:pointer;color:color-mix(in oklab,var(--muted) 45%,transparent)}
.yr-p input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.yr-p label:has(input:checked),.yr-p label:has(~ label input:checked){color:var(--amber)}
.yr-p label:has(input:focus-visible){outline:2px solid var(--primary);border-radius:6px}
.yr-u textarea{min-height:96px}
.yr-m{margin:8px 0 0;white-space:pre-line;overflow-wrap:anywhere}
.yr-kural{margin:18px 0;color:var(--muted);font-size:14px}.yr-kural summary{cursor:pointer;font-weight:700}.yr-kural li{margin:0 0 6px}
@media(max-width:560px){.yr-u{gap:12px}.yr-u>img{width:64px;height:64px}}
CSS);

$urunler = $o ? yorumlanabilir($o) : [];
if (!$urunler) {
    echo '<div class="card" style="max-width:560px"><h1>Ürün değerlendirme</h1><p>'
        . ($o ? ($o['status'] === 'delivered' ? 'Bu siparişteki ürünler artık satışta olmadığı için değerlendirilemiyor.' : 'Ürünlerinizi siparişiniz teslim edildikten sonra değerlendirebilirsiniz.')
              : 'Bu bağlantı geçerli değil. Siparişinizi bulup oradan değerlendirebilirsiniz.')
        . '</p><p><a class="btn amber" href="' . e($o ? order_public_url($o) : '/siparis-takip/') . '">' . ($o ? 'Siparişime dön' : 'Siparişimi bul') . '</a></p></div>';
    page_foot();
    exit;
}

echo '<h1>Ürünlerinizi değerlendirin</h1><p class="muted">Sipariş ' . e((string)$o['no']) . ' · Adınız sitede “' . e(yorum_adi((string)$o['customer']['name'])) . '” olarak görünür.</p>';
$var = siparis_yorumlari((string)$o['no']);
foreach ($urunler as $id => $p) {
    $y = $var[$id] ?? null;
    $bu = $secili === $id;
    $form = !$y || $y['status'] === 'rejected' || $bu;
    echo '<div class="card yr-u" id="u-' . e($id) . '">' . ($p['img'] !== '' ? '<img src="' . e(kucuk_url($p['img'], '320')) . '" alt="" width="96" height="96">' : '')
        . '<div><h2>' . e($p['name']['tr']) . '</h2>';
    if ($bu && $hata !== '') echo '<div class="flash err" role="alert">' . e($hata) . '</div>';
    if ($y && $y['status'] === 'rejected') echo '<div class="flash err">Yorumunuz yayımlanmadı. Neden: ' . e(YORUM_RED[$y['reason']] ?? '') . '. Düzeltip yeniden gönderebilirsiniz.</div>';
    if (!$form) {
        echo '<p style="margin:0">' . yildiz((float)$y['stars']) . '</p>' . ($y['text'] !== '' ? '<p class="yr-m">' . e($y['text']) . '</p>' : '')
            . '<p class="muted" style="margin:8px 0 0">' . ($y['status'] === 'approved' ? 'Yorumunuz yayında. Teşekkür ederiz.' : 'Teşekkür ederiz. Yorumunuz incelendikten sonra yayımlanacak.')
            . ' <a href="' . e(str_replace('#', '&u=' . rawurlencode($id) . '#', yorum_url($o, $id))) . '">Değiştir</a></p>';
    } else {
        $n = $bu && $puan ? $puan : (int)($y['stars'] ?? 0);
        echo '<form method="post" action="/yorum/#u-' . e(rawurlencode($id)) . '"><input type="hidden" name="no" value="' . e((string)$o['no']) . '"><input type="hidden" name="t" value="' . e((string)$o['token']) . '">'
            . '<input type="hidden" name="u" value="' . e($id) . '"><fieldset class="yr-p"><legend>Puanınız</legend>';
        for ($i = 1; $i <= 5; $i++) echo '<label>★<input type="radio" name="p" value="' . $i . '" aria-label="' . $i . ' yıldız" required' . ($i === $n ? ' checked' : '') . '></label>';
        echo '</fieldset><label for="m-' . e($id) . '">Yorumunuz (isteğe bağlı)</label>'
            . '<textarea id="m-' . e($id) . '" name="metin" maxlength="' . YORUM_UZUNLUK . '" placeholder="Ürün, paketleme ve teslimat nasıldı?">' . e($bu && $hata !== '' ? $al('metin') : ($y['text'] ?? '')) . '</textarea>'
            . '<button class="btn amber" style="margin-top:12px">Gönder</button></form>';
    }
    echo '</div></div>';
}
echo yorum_kurallari() . '<p><a class="btn ghost sm" href="' . e(order_public_url($o)) . '">← Siparişime dön</a></p>';
page_foot();
