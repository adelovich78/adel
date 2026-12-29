<?php
// Ana sayfa: index.html'i alır, içine güncel ürünleri, kategori bağlantılarını ve mağaza
// verisini yerleştirir. Böylece Google ve yapay zekâ botları (çoğu JavaScript çalıştırmaz)
// doğru fiyatları ve bütün bağlantıları görür; ziyaretçide de eski liste görünmez.
//
// DİKKAT: Buradaki kart kalıbı assets/routes-yom927.js içindeki "pl" bileşeniyle birebir
// aynı olmalıdır; farklı olursa React sayfayı baştan çizer.
declare(strict_types=1);
require __DIR__ . '/api/lib.php';

const YOM_ILK = 24;   // ilk ekranda çizilen kart sayısı (vitrindekiyle aynı)

header('Content-Type: text/html; charset=utf-8');
$kaynak = [__DIR__ . '/index.html', PRODUCTS_FILE, SETTINGS_FILE, CATEGORIES_FILE, CUSTOM_CATS_FILE, DATA_DIR];
$iz = md5(YOM_VERSION . date('Ymd') . site_url('/') . implode('|', array_map(static fn($f) => (string)@filemtime($f), $kaynak)));
header('ETag: "' . $iz . '"');
if (str_contains((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''), $iz)) { http_response_code(304); exit; }

$h = (string)file_get_contents(__DIR__ . '/index.html');

// ---------- İlk ürünler: vitrinin sırasıyla (kategori sırası, sonra ürün sırası) ----------
$kat = array_map(static fn($c) => ['tr' => $c['tr'], 'en' => $c['en']], load_categories(load_products()));
$sira = array_flip(array_column($kat, 'tr'));
$l = acik_urunler();
usort($l, static fn($a, $b) => [$sira[$a['cat']['tr']] ?? 999, $a['order']] <=> [$sira[$b['cat']['tr']] ?? 999, $b['order']]);
$say = [];
foreach ($l as $p) $say[$p['cat']['tr']] = ($say[$p['cat']['tr']] ?? 0) + 1;

$gruplar = variant_groups($l);
$ilk = [];
foreach ($l as $p) {
    if (count($ilk) >= YOM_ILK) break;
    if (!satilabilir($p)) continue;                          // "0 ₺" yazan kart olmasın
    $g = $gruplar[$p['group']] ?? null;
    if ($p['group'] !== '' && $g && variant_main($g)['id'] !== $p['id']) continue;
    $u = product_public($p);
    if ($p['group'] !== '' && $g) $u['size'] = trim(($u['size'] === '' ? '' : $u['size'] . ' · ') . count($g) . ' seçenek');
    $ilk[] = array_intersect_key($u, array_flip(['id', 'img', 'price', 'size', 'cat', 'name', 'order']));
}

$yer = '<div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4 lg:gap-6">';
$cb  = '<button type="button" class="flex shrink-0 items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition-colors ';
$b   = strpos($h, $cb . 'border-transparent bg-gold');
$s   = $b === false ? false : strpos($h, $yer, $b);
if ($ilk && $s !== false) {
    $cip = static fn(string $ad, int $n, bool $on): string => $cb
        . ($on ? 'border-transparent bg-gold text-primary-foreground' : 'border-border bg-card text-muted-foreground hover:border-accent/50 hover:text-foreground')
        . '" aria-pressed="' . ($on ? 'true' : 'false') . '">' . e($ad) . '<!-- --> <span class="opacity-70">' . $n . '</span></button>';
    $ic = $cip('Tümü', count($l), true);
    foreach ($kat as $c) if (isset($say[$c['tr']])) $ic .= $cip($c['tr'], $say[$c['tr']], false);
    $ic .= '</div>' . $yer;
    foreach ($ilk as $u) {
        $ad = e($u['name']['tr']);
        $img = e($u['img']);
        $k1 = kucuk_url($u['img'], '320'); $k2 = kucuk_url($u['img'], '560');
        $f = (float)$u['price'];
        $ic .= '<article class="yom-kart group flex flex-col overflow-hidden rounded-2xl border border-border bg-card transition-all hover:-translate-y-1 hover:border-accent/50 hover:shadow-blue">'
            . '<button type="button" class="relative block aspect-square overflow-hidden bg-surface" aria-label="' . $ad . ' — Detay">'
            . '<img' . ($k1 !== $u['img'] ? ' srcSet="' . e($k1) . ' 320w, ' . e($k2) . ' 560w"' : '')
            . ' sizes="(min-width: 1024px) 260px, (min-width: 768px) 28vw, 40vw" src="' . $img . '" alt="' . $ad . '" loading="lazy" decoding="async" class="h-full w-full object-contain p-4 transition-transform duration-300 group-hover:scale-105"/>'
            . '<span class="absolute left-3 top-3 rounded-full bg-background/90 px-2.5 py-1 text-[11px] font-bold text-accent">' . e($u['cat']['tr'] ?: 'Diğer') . '</span></button>'
            . '<div class="flex flex-1 flex-col p-4"><h3 class="line-clamp-2 min-h-11 text-[0.95rem] font-semibold leading-snug">'
            . '<a href="' . e(urun_url($u['id'])) . '" class="text-left hover:text-accent">' . $ad . '</a></h3>'
            . '<div class="mt-3 flex items-end justify-between gap-2"><p class="font-display text-2xl font-bold text-primary">'
            . number_format($f, floor($f) === $f ? 0 : 2, ',', '.') . '<!-- --> <span class="text-base">₺</span></p>'
            . ($u['size'] !== '' ? '<p class="text-xs font-semibold text-muted-foreground">' . e($u['size']) . '</p>' : '') . '</div>'
            . '<div class="mt-4"><button class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm cursor-pointer transition-colors focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 disabled:cursor-not-allowed [&amp;_svg]:pointer-events-none [&amp;_svg]:size-4 [&amp;_svg]:shrink-0 bg-gold text-primary-foreground font-bold shadow-gold hover:brightness-105 active:translate-y-px px-4 py-2 h-10 w-full">'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart" aria-hidden="true"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>Sepete ekle</button></div></div></article>';
    }
    $h = substr($h, 0, $b) . $ic . substr($h, $s + strlen($yer));
    // Vitrin aynı listeyle başlar, tam katalog hemen ardından gelir.
    $veri = json_encode(['products' => $ilk, 'categories' => $kat, 'say' => (object)$say, 'toplam' => count($l)],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    $h = str_replace('<!--yom-ilk-->', '<script>window.yomIlk=' . $veri . '</script>', $h);
}

// ---------- Yapılandırılmış veri ----------
$sss = [];
foreach (SSS as [$q, $a]) $sss[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
$ld = ld_yaz(['@graph' => [
    array_filter(ld_magaza()),
    ['@type' => 'WebSite', '@id' => site_url('/#site'), 'name' => (string)cfg('company.brand'), 'alternateName' => 'Yıldız Oto Elektrik',
        'url' => site_url('/'), 'inLanguage' => 'tr', 'publisher' => ['@id' => site_url('/#magaza')]],
    ['@type' => 'FAQPage', '@id' => site_url('/#sss'), 'mainEntity' => $sss],
]]);
$h = preg_replace_callback('~<script type="application/ld\+json">.*?</script>~s', static fn() => $ld, $h, 1);

// ---------- Kategori ve marka bağlantıları ----------
$h = str_replace('</body>', '<nav id="yom-dizin" aria-label="Kategoriler ve markalar"><div>'
    . '<h3 data-en="Categories">Kategoriler</h3><p>' . dizin_baglantilari(false) . '</p>'
    . '<h3 data-en="Brands">Markalar</h3><p>' . implode('', array_map(static fn($k, $b) => '<a href="' . e(marka_url((string)$k)) . '">' . e($b['ad']) . '</a>', array_keys(marka_dizini()), marka_dizini())) . '</p>'
    . '<h3 data-en="Search by car">Araca göre arama</h3><p><a href="/silecek/" data-en="Wiper finder">Silecek bulucu</a><a href="/aku/" data-en="Battery finder">Akü bulucu</a></p>'
    . '</div></nav></body>', $h);
echo $h;
