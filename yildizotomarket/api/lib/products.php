<?php
// Catalogue : produits, catégories / sous-catégories, remises, stock.
defined('YOM_LIB') || exit;

const STOCK_IN = 'in', STOCK_LOW = 'low', STOCK_OUT = 'out';

/** Complète un produit avec tous les champs attendus (compatible ancien format). */
function normalize_product(array $p, int $i = 0): array
{
    $cat = is_array($p['cat'] ?? null) ? $p['cat'] : ['tr' => (string)($p['cat'] ?? ''), 'en' => ''];
    $sub = is_array($p['sub'] ?? null) ? $p['sub'] : ['tr' => (string)($p['sub'] ?? ''), 'en' => ''];
    $name = is_array($p['name'] ?? null) ? $p['name'] : ['tr' => (string)($p['name'] ?? ''), 'en' => ''];
    $desc = is_array($p['desc'] ?? null) ? $p['desc'] : ['tr' => (string)($p['desc'] ?? ''), 'en' => ''];
    // Çeşit (renk, amper, hacim...): aynı ürünün farklı seçenekleri tek kartta toplanır.
    $vr = is_array($p['variant'] ?? null) ? $p['variant'] : ['tr' => (string)($p['variant'] ?? ''), 'en' => ''];

    // Eski akü depozitosu: fiyatın İÇİNDEKİ, eski akü getirilince iade edilen tutar.
    // 27 Aralık'ta bu bilgi açıklamanın ilk paragrafına yazılmıştı; oradan alana
    // taşınır ve paragraf silinir (sitede fiyatın yanında ayrıca gösteriliyor).
    $depozito = max(0.0, round((float)($p['deposit'] ?? 0), 2));
    if (preg_match('/^\s*Eski akü \(depozito\) bilgisi: Bu fiyata ([\d.,]+) TL[^\r\n]*\s*/u', (string)($desc['tr'] ?? ''), $m)) {
        $depozito = price_in($m[1]) ?? $depozito;
        $desc['tr'] = substr((string)$desc['tr'], strlen($m[0]));
        $desc['en'] = preg_replace('/^\s*Old battery deposit: This price includes[^\r\n]*\s*/u', '', (string)($desc['en'] ?? '')) ?? '';
    }

    return [
        'id'          => (string)($p['id'] ?? ''),
        'img'         => (string)($p['img'] ?? ''),
        'gallery'     => array_values(array_filter(array_map('strval', (array)($p['gallery'] ?? [])))),
        'price'       => round((float)($p['price'] ?? 0), 2),
        'sale_price'  => isset($p['sale_price']) && $p['sale_price'] !== '' && $p['sale_price'] !== null ? round((float)$p['sale_price'], 2) : null,
        'deposit'     => $depozito,
        'sale_start'  => (string)($p['sale_start'] ?? ''),
        'sale_end'    => (string)($p['sale_end'] ?? ''),
        'size'        => (string)($p['size'] ?? ''),
        'sku'         => (string)($p['sku'] ?? ''),
        'brand'       => (string)($p['brand'] ?? ''),
        'barcode'     => (string)($p['barcode'] ?? ''),
        'desi'        => (float)($p['desi'] ?? 0),
        'track_stock' => (bool)($p['track_stock'] ?? false),
        'stock'       => (int)($p['stock'] ?? 0),
        'out_of_stock'=> (bool)($p['out_of_stock'] ?? false),   // rupture déclarée manuellement
        'free_ship'   => (bool)($p['free_ship'] ?? false),
        'featured'    => (bool)($p['featured'] ?? false),
        'no_return'   => (bool)($p['no_return'] ?? false),      // hors droit de rétractation (art. 15)
        'cat'         => ['tr' => trim((string)($cat['tr'] ?? '')), 'en' => trim((string)($cat['en'] ?? ''))],
        'sub'         => ['tr' => trim((string)($sub['tr'] ?? '')), 'en' => trim((string)($sub['en'] ?? ''))],
        'name'        => ['tr' => trim((string)($name['tr'] ?? '')), 'en' => trim((string)($name['en'] ?? ''))],
        'desc'        => ['tr' => trim((string)($desc['tr'] ?? '')), 'en' => trim((string)($desc['en'] ?? ''))],
        'active'      => ($p['active'] ?? true) !== false,
        'group'       => trim((string)($p['group'] ?? '')),
        'variant'     => ['tr' => trim((string)($vr['tr'] ?? '')), 'en' => trim((string)($vr['en'] ?? ''))],
        'order'       => (int)($p['order'] ?? $i),
        'created'     => (string)($p['created'] ?? ''),
        'updated'     => (string)($p['updated'] ?? ''),
    ];
}

function load_products(): array
{
    $list = read_json(PRODUCTS_FILE);
    if ($list === null) $list = read_json(SEED_FILE) ?? [];
    $out = [];
    foreach (array_values($list) as $i => $p) if (is_array($p)) $out[] = normalize_product($p, $i);
    usort($out, fn($a, $b) => $a['order'] <=> $b['order']);
    return array_values($out);
}

function save_products(array $list): void
{
    $clean = [];
    foreach (array_values($list) as $i => $p) {
        $p = normalize_product($p, $i);
        $p['order'] = $i;
        $clean[] = $p;
    }
    write_json(PRODUCTS_FILE, $clean);
}

function product_index(array $list, string $id): ?int
{
    foreach ($list as $i => $p) if ($p['id'] === $id) return $i;
    return null;
}

function product_get(string $id): ?array
{
    foreach (load_products() as $p) if ($p['id'] === $id) return $p;
    return null;
}

/** Remise active ? Renvoie prix barré, prix final et pourcentage. */
function pricing(array $p): array
{
    $base = (float)$p['price'];
    $sale = $p['sale_price'];
    $today = date('Y-m-d');
    $on = $sale !== null && $sale > 0 && $sale < $base
        && ($p['sale_start'] === '' || $p['sale_start'] <= $today)
        && ($p['sale_end'] === '' || $p['sale_end'] >= $today);
    $final = $on ? (float)$sale : $base;
    return [
        'base'  => $base,
        'final' => $final,
        'on_sale' => $on,
        'pct'   => $on && $base > 0 ? (int)round((1 - $final / $base) * 100) : 0,
        'save'  => $on ? round($base - $final, 2) : 0.0,
    ];
}

/**
 * Fiyatın içindeki eski akü depozitosu (yoksa 0). Müşteri fiyatın tamamını
 * öder; eski aküsünü getirince bu tutar iade edilir.
 */
function depozito(array $p): float
{
    $d = (float)($p['deposit'] ?? 0);
    return $d > 0 && $d < pricing($p)['final'] ? $d : 0.0;
}

/** Sepet, sipariş ve e-postalarda ürünün altına yazılan depozito notu ('' = depozito yok). */
function depozito_notu(float $d): string
{
    return $d > 0 ? 'Fiyata ' . money_tl($d) . ' eski akü depozitosu dâhildir; eski akünüzü bize ulaştırdığınızda iade edilir.' : '';
}

/**
 * Ürün satın alınabilir mi?
 * Fiyatı girilmemiş (0) ürün sepete atılamaz ve sipariş edilemez: vitrinde
 * görünür, fiyat yerine “Fiyat için arayın” yazar. Fiyat girildiği anda
 * kendiliğinden satışa açılır; ayrıca bir işlem gerekmez.
 */
function satilabilir(array $p): bool
{
    return pricing($p)['final'] > 0;
}

function stock_state(array $p): string
{
    if ($p['out_of_stock']) return STOCK_OUT;
    if (!$p['track_stock']) return STOCK_IN;
    if ($p['stock'] <= 0) return STOCK_OUT;
    return $p['stock'] <= (int)cfg('store.low_stock_at', 3) ? STOCK_LOW : STOCK_IN;
}

/** Quantité maximale commandable (50 = limite du panier côté site). */
function max_qty(array $p): int
{
    if (stock_state($p) === STOCK_OUT) return 0;
    return $p['track_stock'] ? max(0, min(50, $p['stock'])) : 50;
}

function is_orderable(array $p): bool { return $p['active'] && stock_state($p) !== STOCK_OUT; }

// ---------------------------------------------------------------
//  Catégories et sous-catégories
// ---------------------------------------------------------------

/** Liste normalisée : [ ['tr'=>, 'en'=>, 'subs'=>[['tr'=>,'en'=>], ...]], ... ] */
function load_categories(?array $products = null): array
{
    $out = [];
    $addCat = function (string $tr, string $en) use (&$out) {
        $tr = trim($tr);
        if ($tr === '') return null;
        if (!isset($out[$tr])) $out[$tr] = ['tr' => $tr, 'en' => trim($en) ?: $tr, 'subs' => []];
        elseif ($out[$tr]['en'] === $tr && trim($en) !== '') $out[$tr]['en'] = trim($en);
        return $tr;
    };
    $addSub = function (?string $cat, string $tr, string $en) use (&$out) {
        $tr = trim($tr);
        if ($cat === null || $tr === '') return;
        foreach ($out[$cat]['subs'] as $s) if ($s['tr'] === $tr) return;
        $out[$cat]['subs'][] = ['tr' => $tr, 'en' => trim($en) ?: $tr];
    };

    foreach ([read_json(CATEGORIES_FILE) ?? [], read_json(CUSTOM_CATS_FILE) ?? []] as $src) {
        foreach ($src as $c) {
            if (!is_array($c)) continue;
            $k = $addCat((string)($c['tr'] ?? ''), (string)($c['en'] ?? ''));
            foreach ((array)($c['subs'] ?? []) as $s) {
                if (is_array($s)) $addSub($k, (string)($s['tr'] ?? ''), (string)($s['en'] ?? ''));
            }
        }
    }
    // Silinen kategoriler: dosyadan gelenler gizlenir, üründe kullanılanlar geri gelir.
    $gizli = hidden_categories();
    foreach ($gizli['cats'] as $g) unset($out[(string)$g]);
    foreach ($gizli['subs'] as $cat => $liste) {
        if (!isset($out[(string)$cat])) continue;
        $out[(string)$cat]['subs'] = array_values(array_filter(
            $out[(string)$cat]['subs'],
            fn($s) => !in_array($s['tr'], (array)$liste, true)
        ));
    }

    // Catégories / sous-catégories déjà utilisées par des produits
    foreach ($products ?? load_products() as $p) {
        $k = $addCat($p['cat']['tr'], $p['cat']['en']);
        $addSub($k, $p['sub']['tr'], $p['sub']['en']);
    }
    return array_values($out);
}

/** Silinmiş sayılan kategoriler: {"cats":[...], "subs":{"kategori":[...]}} */
function hidden_categories(): array
{
    $h = read_json(HIDDEN_CATS_FILE) ?? [];
    return [
        'cats' => array_values(array_filter((array)($h['cats'] ?? []), 'is_string')),
        'subs' => array_filter((array)($h['subs'] ?? []), 'is_array'),
    ];
}

/** Bir kategoriyi (veya alt kategoriyi) silinmiş say. Üründe kullanılırsa yine görünür. */
function hide_category(string $tr, string $sub = ''): void
{
    $h = hidden_categories();
    if ($sub === '') {
        if (!in_array($tr, $h['cats'], true)) $h['cats'][] = $tr;
    } else {
        $l = array_values((array)($h['subs'][$tr] ?? []));
        if (!in_array($sub, $l, true)) $l[] = $sub;
        $h['subs'][$tr] = $l;
    }
    write_json(HIDDEN_CATS_FILE, $h);
}

/** Yeniden eklenen kategoriyi gizli listesinden çıkar. */
function unhide_category(string $tr, string $sub = ''): void
{
    $h = hidden_categories();
    $v = false;
    if (in_array($tr, $h['cats'], true)) { $h['cats'] = array_values(array_diff($h['cats'], [$tr])); $v = true; }
    if ($sub !== '' && !empty($h['subs'][$tr])) {
        $l = array_values(array_diff((array)$h['subs'][$tr], [$sub]));
        if ($l !== (array)$h['subs'][$tr]) { $v = true; }
        if ($l) $h['subs'][$tr] = $l; else unset($h['subs'][$tr]);
    }
    if ($v) write_json(HIDDEN_CATS_FILE, $h);
}

function save_categories(array $cats): void
{
    $clean = [];
    foreach ($cats as $c) {
        $tr = trim((string)($c['tr'] ?? ''));
        if ($tr === '') continue;
        $subs = [];
        foreach ((array)($c['subs'] ?? []) as $s) {
            $st = trim((string)($s['tr'] ?? ''));
            if ($st === '') continue;
            $subs[] = ['tr' => $st, 'en' => trim((string)($s['en'] ?? '')) ?: $st];
        }
        $clean[] = ['tr' => $tr, 'en' => trim((string)($c['en'] ?? '')) ?: $tr, 'subs' => $subs];
    }
    write_json(CUSTOM_CATS_FILE, $clean);
}

function add_category(string $tr, string $en, string $subTr = '', string $subEn = ''): void
{
    $tr = trim($tr); if ($tr === '') return;
    unhide_category($tr, trim($subTr));
    $cats = load_categories();
    $found = false;
    foreach ($cats as &$c) {
        if ($c['tr'] !== $tr) continue;
        $found = true;
        if ($en !== '') $c['en'] = $en;
        if ($subTr !== '') {
            $has = false;
            foreach ($c['subs'] as $s) if ($s['tr'] === $subTr) $has = true;
            if (!$has) $c['subs'][] = ['tr' => $subTr, 'en' => $subEn ?: $subTr];
        }
    }
    unset($c);
    if (!$found) $cats[] = ['tr' => $tr, 'en' => $en ?: $tr, 'subs' => $subTr !== '' ? [['tr' => $subTr, 'en' => $subEn ?: $subTr]] : []];
    save_categories($cats);
}

function category_en(string $tr, ?array $cats = null): string
{
    foreach ($cats ?? load_categories() as $c) if ($c['tr'] === $tr) return $c['en'];
    return $tr;
}

function subcategories_of(string $catTr, ?array $cats = null): array
{
    foreach ($cats ?? load_categories() as $c) if ($c['tr'] === $catTr) return $c['subs'];
    return [];
}

// ---------------------------------------------------------------
//  Sortie publique (consommée par la boutique du site)
// ---------------------------------------------------------------
function product_public(array $p): array
{
    $pr = pricing($p);
    $st = stock_state($p);
    $badges = [];
    if (cfg('store.show_badges', true)) {
        if ($st === STOCK_OUT) $badges[] = 'Stokta yok';
        elseif ($pr['on_sale']) $badges[] = '%' . $pr['pct'] . ' indirim';
        elseif ($st === STOCK_LOW) $badges[] = 'Son ' . $p['stock'] . ' adet';
    }
    // La vitrine affiche « size » sous le nom : on y ajoute l'information de remise / stock.
    $sizeLine = trim($p['size']);
    if ($badges) $sizeLine = trim($sizeLine === '' ? implode(' · ', $badges) : $sizeLine . ' · ' . implode(' · ', $badges));

    return [
        'id'    => $p['id'],
        'img'   => $p['img'],
        // Ek fotoğraflar: ürün sayfasındaki küçük resimler buradan gelir.
        'gallery' => $p['gallery'],
        'price' => $pr['final'],
        // Fiyatı girilmemiş ürün: vitrine “sepete at” düğmesini kapatması
        // ve fiyat yerine “Fiyat için arayın” yazması için işaretlenir.
        'no_price' => !satilabilir($p),
        'size'  => $sizeLine,
        'cat'   => $p['cat'],
        'name'  => $p['name'],
        'desc'  => $p['desc'],
        'active'=> true,
        'order' => $p['order'],
        // Champs additionnels (ignorés par l'ancienne vitrine, utilisés par /siparis et le script d'enrichissement)
        'sub'        => $p['sub'],
        'size_raw'   => $p['size'],
        'deposit'    => depozito($p),
        'list_price' => $pr['on_sale'] ? $pr['base'] : null,
        'discount'   => $pr['pct'],
        'stock_state'=> $st,
        'max_qty'    => max_qty($p),
        'sku'        => $p['sku'],
        'brand'      => $p['brand'],
        'group'      => $p['group'],
        'variant'    => ['tr' => variant_label($p, false), 'en' => variant_label($p, true)],
        'free_ship'  => $p['free_ship'],
        'no_return'  => $p['no_return'],
    ];
}

// ============================================================
//  Çeşitler (varyantlar)
//  Aynı ürünün rengi, amperi, hacmi farklı olan kayıtları tek
//  kartta toplar. Her çeşit ayrı bir ürün olarak kalır: kendi
//  kodu, fiyatı, stoğu ve fotoğrafı vardır; sepet, sipariş ve
//  Excel tarafında hiçbir şey değişmez. Değişen tek şey,
//  mağaza ızgarasında grubun yalnızca bir kartla görünmesi ve
//  ürün sayfasında seçenek düğmelerinin çıkmasıdır.
// ============================================================

/** Sık kullanılan renk adlarının İngilizcesi; çeşit adı yazarken el emeğini azaltır. */
function variant_label_en(string $tr): string
{
    static $sozluk = [
        'beyaz' => 'White', 'siyah' => 'Black', 'gri' => 'Grey', 'gri̇' => 'Grey',
        'sarı' => 'Yellow', 'kırmızı' => 'Red', 'mavi' => 'Blue', 'yeşil' => 'Green',
        'turuncu' => 'Orange', 'şeffaf' => 'Clear', 'kahverengi' => 'Brown',
        'mor' => 'Purple', 'pembe' => 'Pink', 'gümüş' => 'Silver', 'altın' => 'Gold',
        'bej' => 'Beige', 'lacivert' => 'Navy', 'bordo' => 'Burgundy',
    ];
    $k = mb_strtolower(trim($tr), 'UTF-8');
    if (isset($sozluk[$k])) return $sozluk[$k];
    // "10A", "4 L", "25 mm²" gibi ölçüler iki dilde de aynı yazılır.
    if ($k !== '' && !preg_match('/\p{L}{3}/u', $k)) return trim($tr);
    return '';
}

/** Bir ürünün çeşit adı, istenen dilde. Boşsa hacim/ölçü, o da boşsa ürün adı. */
function variant_label(array $p, bool $en = false): string
{
    $v = $p['variant'] ?? ['tr' => '', 'en' => ''];
    $tr = trim((string)($v['tr'] ?? ''));
    if ($en) {
        $e = trim((string)($v['en'] ?? ''));
        if ($e !== '') return $e;
        $oto = $tr !== '' ? variant_label_en($tr) : '';
        if ($oto !== '') return $oto;
    }
    if ($tr !== '') return $tr;
    $s = trim((string)($p['size'] ?? ''));
    if ($s !== '') return $s;
    return trim((string)($p['name'][$en ? 'en' : 'tr'] ?? '')) ?: (string)$p['id'];
}

/**
 * Ürünleri gruplarına göre toplar: "grup adı" => sıralı ürün listesi.
 * Yalnızca birden fazla üyesi olan gruplar döner; tek başına kalan
 * bir çeşit, çeşit sayılmaz.
 */
function variant_groups(array $list): array
{
    $g = [];
    foreach ($list as $p) {
        $k = trim((string)($p['group'] ?? ''));
        if ($k === '') continue;
        $g[$k][] = $p;
    }
    foreach ($g as $k => $uyeler) {
        if (count($uyeler) < 2) { unset($g[$k]); continue; }
        // Sayı içeren seçenekler doğal sırayla dizilir: 7.5A, 10A, 15A, 20A.
        // (Düz metin sıralamasında 10A, 7.5A'dan önce gelirdi.)
        $sayi = static function (array $p): float {
            $e = variant_label($p, false);
            return preg_match('/\d+(?:[.,]\d+)?/', $e, $m)
                ? (float)str_replace(',', '.', $m[0]) : INF;
        };
        // Sayı önce gelir: 7.5A, 10A, 15A... Renk gibi sayısız seçeneklerde
        // hepsi eşit sayılır ve katalogdaki sıra (order) korunur.
        usort($g[$k], static function (array $a, array $b) use ($sayi): int {
            return [$sayi($a), (int)$a['order'], (float)$a['price'], (string)$a['id']]
                <=> [$sayi($b), (int)$b['order'], (float)$b['price'], (string)$b['id']];
        });
    }
    return $g;
}

/**
 * Grubu ızgarada temsil edecek ürün: stokta olan ilk üye,
 * hepsi tükenmişse ilk üye.
 */
function variant_main(array $uyeler): array
{
    foreach ($uyeler as $p) if (stock_state($p) !== STOCK_OUT) return $p;
    return $uyeler[0];
}
