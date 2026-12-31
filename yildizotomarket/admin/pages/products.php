<?php
// Ürünler : liste, ekleme / düzenleme, stok, indirim, toplu fiyat, CSV.
defined('YOM_ADMIN') || exit;

function handle_products(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');
    $list = load_products();
    $idx = fn(string $id): ?int => product_index($list, $id);

    switch ($do) {

    case 'save':
        $id = (string)($_POST['id'] ?? '');
        $i = $id !== '' ? $idx($id) : null;
        $nameTr = trim((string)($_POST['name_tr'] ?? ''));
        $price = price_in((string)($_POST['price'] ?? ''));
        if ($nameTr === '') throw new RuntimeException('Ürün adı (Türkçe) zorunludur.');
        if ($price === null) throw new RuntimeException('Geçerli bir fiyat girin (örn. 249,90).');

        // Catégorie (existante ou nouvelle) et sous-catégorie
        $catNew = trim((string)($_POST['cat_tr_new'] ?? ''));
        $catTr = $catNew !== '' ? $catNew : trim((string)($_POST['cat_tr'] ?? ''));
        if ($catTr === '') throw new RuntimeException('Bir kategori seçin veya yeni kategori yazın.');
        $catEn = $catNew !== '' ? trim((string)($_POST['cat_en_new'] ?? '')) : '';
        $subNew = trim((string)($_POST['sub_tr_new'] ?? ''));
        $subTr = $subNew !== '' ? $subNew : trim((string)($_POST['sub_tr'] ?? ''));
        $subEn = $subNew !== '' ? trim((string)($_POST['sub_en_new'] ?? '')) : '';
        $cats = load_categories($list);
        // Aynı adı yeniden yazmak yeni raf açmaz: var olan kategori kullanılır.
        if ($catNew !== '') {
            $ayni = ayni_ad($catNew, array_column($cats, 'tr'));
            if ($ayni !== null) { $catTr = $ayni; $catNew = ''; $catEn = ''; }
        }
        if ($subNew !== '') {
            $ayni = ayni_ad($subNew, array_column(subcategories_of($catTr, $cats), 'tr'));
            if ($ayni !== null) { $subTr = $ayni; $subNew = ''; $subEn = ''; }
        }
        if ($catEn === '') $catEn = category_en($catTr, $cats);
        if ($subTr !== '' && $subEn === '') {
            foreach (subcategories_of($catTr, $cats) as $s) if ($s['tr'] === $subTr) $subEn = $s['en'];
        }
        // Aynı şeyin ikinci kez açılmasını önle: çok benzeyen bir ad varsa uyar.
        if ($catNew !== '' && empty($_POST['kat_zorla'])) {
            $b = benzer_ad($catNew, array_column($cats, 'tr'));
            if ($b !== null) {
                throw new RuntimeException('<b>' . h($b) . '</b> kategorisi buna çok benziyor. Listeden onu seçin; '
                    . 'gerçekten yeni bir kategoriyse “Benzeri olsa da aç” kutusunu işaretleyin.');
            }
        }
        if ($subNew !== '' && empty($_POST['kat_zorla'])) {
            $b = benzer_ad($subNew, array_column(subcategories_of($catTr, $cats), 'tr'));
            if ($b !== null) {
                throw new RuntimeException('Bu kategoride <b>' . h($b) . '</b> alt kategorisi buna çok benziyor. Listeden onu seçin; '
                    . 'gerçekten yeni bir alt kategoriyse “Benzeri olsa da aç” kutusunu işaretleyin.');
            }
        }
        if ($catNew !== '' || $subNew !== '') add_category($catTr, $catEn, $subTr, $subEn);

        // Remise
        $sale = price_in((string)($_POST['sale_price'] ?? ''));
        if ($sale !== null && $sale >= $price) throw new RuntimeException('İndirimli fiyat, normal fiyattan düşük olmalı.');
        $dep = price_in((string)($_POST['deposit'] ?? '')) ?? 0.0;
        if ($dep > 0 && $dep >= ($sale ?? $price)) throw new RuntimeException('Depozito, fiyattan düşük olmalı.');
        $saleStart = trim((string)($_POST['sale_start'] ?? ''));
        $saleEnd = trim((string)($_POST['sale_end'] ?? ''));
        foreach ([$saleStart, $saleEnd] as $d) {
            if ($d !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) throw new RuntimeException('İndirim tarihleri GG.AA.YYYY biçiminde seçilmelidir.');
        }
        if ($saleStart !== '' && $saleEnd !== '' && $saleStart > $saleEnd) throw new RuntimeException('İndirim bitiş tarihi, başlangıçtan sonra olmalı.');

        if ($i === null) {                                   // nouvel identifiant unique
            $base = slugify($nameTr); $id = $base; $n = 2;
            while ($idx($id) !== null) $id = $base . '-' . $n++;
        }

        $img = handle_upload($_FILES['photo'] ?? [], $id, (int)$CFG['max_upload_mb'],
            (string)($_POST['photo_b64'] ?? ''));
        if ($i === null && !$img) throw new RuntimeException('Yeni ürün için bir fotoğraf seçin.');

        // Galerie : photos additionnelles
        $gallery = $i !== null ? $list[$i]['gallery'] : [];
        foreach (array_values((array)($_POST['gallery_keep'] ?? [])) as $keep) { /* conservées telles quelles */ }
        $gallery = array_values(array_intersect($gallery, (array)($_POST['gallery_keep'] ?? $gallery)));
        // Tarayıcı dosya alanını boşaltmış olabilir: döngü, dosya ve yedek
        // kopyalardan hangisi daha çoksa ona göre döner.
        $gYedek = array_values((array)($_POST['gallery_b64'] ?? []));
        $gDosya = files_from('gallery');
        $gAdet = max(count($gDosya), count($gYedek));
        for ($k = 0; $k < $gAdet; $k++) {
            if (count($gallery) >= 5) break;
            $u = handle_upload($gDosya[$k] ?? [], $id . '-g' . $k, (int)$CFG['max_upload_mb'],
                (string)($gYedek[$k] ?? ''));
            if ($u) $gallery[] = $u;
        }

        $prod = [
            'id'          => $id,
            'img'         => $img ?? ($i !== null ? $list[$i]['img'] : ''),
            'gallery'     => $gallery,
            'price'       => $price,
            'sale_price'  => $sale,
            'deposit'     => $dep,
            'sale_start'  => $saleStart,
            'sale_end'    => $saleEnd,
            'group'       => trim((string)($_POST['group'] ?? '')),
            'variant'     => [
                'tr' => trim((string)($_POST['variant_tr'] ?? '')),
                'en' => trim((string)($_POST['variant_en'] ?? '')),
            ],
            'size'        => trim((string)($_POST['size'] ?? '')),
            'sku'         => trim((string)($_POST['sku'] ?? '')),
            'brand'       => trim((string)($_POST['brand'] ?? '')),
            'barcode'     => trim((string)($_POST['barcode'] ?? '')),
            'desi'        => (float)str_replace(',', '.', (string)($_POST['desi'] ?? '0')),
            'track_stock' => !empty($_POST['track_stock']),
            'stock'       => max(0, (int)($_POST['stock'] ?? 0)),
            'out_of_stock'=> !empty($_POST['out_of_stock']),
            'free_ship'   => !empty($_POST['free_ship']),
            'featured'    => !empty($_POST['featured']),
            'no_return'   => !empty($_POST['no_return']),
            'cat'         => ['tr' => $catTr, 'en' => $catEn ?: $catTr],
            'sub'         => ['tr' => $subTr, 'en' => $subEn ?: $subTr],
            'name'        => ['tr' => $nameTr, 'en' => trim((string)($_POST['name_en'] ?? '')) ?: $nameTr],
            'desc'        => ['tr' => trim((string)($_POST['desc_tr'] ?? '')), 'en' => trim((string)($_POST['desc_en'] ?? ''))],
            'active'      => !empty($_POST['active']),
            'order'       => $i === null ? -1 : $list[$i]['order'],
            'created'     => $i === null ? date('c') : ($list[$i]['created'] ?: date('c')),
            'updated'     => date('c'),
        ];

        if ($i === null) {
            array_unshift($list, $prod);
            flash('“' . h($nameTr) . '” eklendi.');
        } else {
            $eskiler = [$list[$i]['img'], ...$list[$i]['gallery']];
            $list[$i] = $prod;
            flash('“' . h($nameTr) . '” güncellendi.');
        }
        save_products($list);
        delete_product_uploads($eskiler ?? [], $list);
        // Listeye, süzgeç bozulmadan ve kaydedilen ürünün satırına dönülür.
        go('p=products' . (!empty($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . '#u-' . rawurlencode($id));

    case 'price':                                            // prix et stock modifiés dans la liste
        $hata = false; $son = null;
        foreach ((array)($_POST['prices'] ?? []) as $pid => $val) {
            $i = $idx((string)$pid);
            $v = price_in((string)$val);
            if ($i === null || $v === null) { $hata = true; continue; }
            $list[$i]['price'] = $v; $son = $i;
        }
        foreach ((array)($_POST['stocks'] ?? []) as $pid => $val) {
            $i = $idx((string)$pid);
            $val = trim((string)$val);
            if ($i === null || ($val !== '' && !preg_match('/^\d{1,6}$/', $val))) { $hata = true; continue; }
            $son = $i;
            if ($val === '') { $list[$i]['track_stock'] = false; continue; }   // boş kutu: takip yok
            // Adet yazılınca takip açılır; elde ürün varsa “stokta yok” işareti kalkar.
            if ((int)$val > 0 && (!$list[$i]['track_stock'] || $list[$i]['stock'] !== (int)$val)) $list[$i]['out_of_stock'] = false;
            $list[$i]['track_stock'] = true;
            $list[$i]['stock'] = (int)$val;
        }
        if ($son !== null) save_products($list);
        if (!empty($_POST['anlik'])) {                       // tek kutu, sayfa yenilenmeden
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/json; charset=utf-8');
            $r = ['ok' => !$hata && $son !== null];
            if ($r['ok']) {
                $p = $list[$son];
                [$sinif, $yazi] = stok_rozeti($p);
                $r += ['fiyat' => money($p['price']), 'stok' => $p['track_stock'] ? (string)$p['stock'] : '', 'sinif' => $sinif, 'yazi' => t($yazi)];
            }
            echo json_encode($r, JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash('Fiyat ve stoklar kaydedildi.');
        go('p=products' . (isset($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . satir_capasi());

    // Durum degistirme, sira ve stok islemleri sayfayi yeniden yukler; tarayici
    // islem yapilan satira donsun diye adrese o urunun capasi eklenir.
    // Boylece 270 urunluk listede her tiklamadan sonra basa sicranmaz.
    case 'toggle':
        $i = $idx((string)($_POST['id'] ?? ''));
        if ($i !== null) { $list[$i]['active'] = !$list[$i]['active']; save_products($list); }
        go('p=products' . (isset($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . satir_capasi());

    case 'stockflag':                                        // bascule « stokta yok »
        $i = $idx((string)($_POST['id'] ?? ''));
        if ($i !== null) { $list[$i]['out_of_stock'] = !$list[$i]['out_of_stock']; save_products($list); }
        go('p=products' . (isset($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . satir_capasi());

    case 'move':
        $i   = $idx((string)($_POST['id'] ?? ''));
        $dir = (string)($_POST['dir'] ?? '');
        if ($i !== null) {
            // Taşıma ekranda görünen listeye göre yapılır. Bir kategoriye
            // süzülmüşken “en başa al” ürünü o kategorinin başına taşır,
            // katalogun en başına değil; oklar da bir alttaki/üstteki
            // görünen ürünle yer değiştirir, araya gizli ürün girmez.
            parse_str((string)($_POST['back_q'] ?? ''), $q);
            $gorunen = [];
            $uygun = urun_suzgeci((string)($q['cat'] ?? ''), (string)($q['sub'] ?? ''), (string)($q['f'] ?? ''));
            foreach ($list as $k => $u) if ($uygun($u)) $gorunen[] = $k;

            $yer = array_search($i, $gorunen, true);
            if ($yer !== false && count($gorunen) > 1) {
                $hedef = match ($dir) {
                    'top'    => $gorunen[0],
                    'bottom' => $gorunen[count($gorunen) - 1],
                    'up'     => $gorunen[$yer - 1] ?? null,
                    default  => $gorunen[$yer + 1] ?? null,
                };
                if ($hedef !== null && $hedef !== $i) {
                    if ($dir === 'up' || $dir === 'down') {
                        [$list[$i], $list[$hedef]] = [$list[$hedef], $list[$i]];
                    } else {
                        $urun = $list[$i];
                        array_splice($list, $i, 1);
                        // Ürün çıkınca kendisinden sonraki indisler bir kayar.
                        // Başa alırken hedef ürünün önüne (hedef < i, kaymaz),
                        // sona alırken hedef ürünün arkasına (hedef > i, bir kayıp
                        // tekrar bir artıyor) gelinir: iki durumda da indis $hedef.
                        array_splice($list, $hedef, 0, [$urun]);
                    }
                    save_products($list);
                }
            }
        }
        go('p=products' . (isset($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . satir_capasi());

    case 'duplicate':
        $i = $idx((string)($_POST['id'] ?? ''));
        if ($i !== null) {
            $copy = $list[$i];
            $base = $copy['id'] . '-kopya'; $nid = $base; $n = 2;
            while ($idx($nid) !== null) $nid = $base . '-' . $n++;
            $copy['id'] = $nid;
            $copy['name']['tr'] .= ' (kopya)';
            $copy['active'] = false;
            $copy['created'] = date('c');
            array_splice($list, $i + 1, 0, [$copy]);
            save_products($list);
            flash('Ürün kopyalandı; düzenleyip yayına alabilirsiniz.');
            go('p=product&id=' . urlencode($nid) . (!empty($_POST['back_q']) ? '&b=' . urlencode((string)$_POST['back_q']) : ''));
        }
        go('p=products');

    case 'delete':
        $i = $idx((string)($_POST['id'] ?? ''));
        if ($i !== null) {
            $n = $list[$i]['name']['tr'];
            $eskiler = [$list[$i]['img'], ...$list[$i]['gallery']];
            array_splice($list, $i, 1);
            save_products($list);
            delete_product_uploads($eskiler, $list);
            flash('“' . h($n) . '” silindi.');
        }
        // Silinen satır artık yok: sayfadaki betik önceki kaydırma yerine döner.
        go('p=products' . (isset($_POST['back_q']) ? '&' . (string)$_POST['back_q'] : '') . satir_capasi());

    case 'bulk':                                             // ajustement global des prix
        $pct = (float)str_replace(',', '.', (string)($_POST['pct'] ?? '0'));
        $cat = (string)($_POST['scope'] ?? '');
        $step = (int)($_POST['round'] ?? 0);
        $field = ($_POST['field'] ?? 'price') === 'sale' ? 'sale_price' : 'price';
        if ($pct === 0.0 || $pct < -90 || $pct > 500) throw new RuntimeException('Yüzde -90 ile +500 arasında ve sıfırdan farklı olmalı.');
        $n = 0;
        foreach ($list as &$p) {
            if ($cat !== '' && $p['cat']['tr'] !== $cat) continue;
            if ($field === 'sale_price' && $p['sale_price'] === null) continue;
            $v = (float)$p[$field] * (1 + $pct / 100);
            $p[$field] = $step > 0 ? max($step, round($v / $step) * $step) : round($v, 2);
            if ($field === 'price' && $p['sale_price'] !== null && $p['sale_price'] >= $p['price']) $p['sale_price'] = null;
            $n++;
        }
        unset($p);
        save_products($list);
        flash(sprintf('%d ürünün %s %s%%%s güncellendi.', $n, $field === 'sale_price' ? 'indirimli fiyatı' : 'fiyatı',
            $pct > 0 ? '+' : '', rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',')));
        go('p=products');

    case 'discount':                                         // remise en lot sur une catégorie
        $pct = (int)($_POST['dpct'] ?? 0);
        $cat = (string)($_POST['dscope'] ?? '');
        $end = trim((string)($_POST['dend'] ?? ''));
        if ($pct < 1 || $pct > 90) throw new RuntimeException('İndirim oranı %1 ile %90 arasında olmalı.');
        $n = 0;
        foreach ($list as &$p) {
            if ($cat !== '' && $p['cat']['tr'] !== $cat) continue;
            $p['sale_price'] = round($p['price'] * (1 - $pct / 100), 2);
            $p['sale_start'] = date('Y-m-d');
            $p['sale_end'] = $end !== '' ? $end : '';
            $n++;
        }
        unset($p);
        save_products($list);
        flash($n . ' ürüne %' . $pct . ' indirim uygulandı.');
        go('p=products&f=sale');

    case 'discount_off':
        $cat = (string)($_POST['dscope'] ?? '');
        $n = 0;
        foreach ($list as &$p) {
            if ($cat !== '' && $p['cat']['tr'] !== $cat) continue;
            if ($p['sale_price'] === null) continue;
            $p['sale_price'] = null; $p['sale_start'] = ''; $p['sale_end'] = '';
            $n++;
        }
        unset($p);
        save_products($list);
        flash($n . ' üründe indirim kaldırıldı.');
        go('p=products');
    }
}

/** Export CSV du catalogue (Excel, virgule-point). */
function export_products(): void
{
    $rows = [['Kod', 'Ürün adı (TR)', 'Ürün adı (EN)', 'Marka', 'Kategori', 'Alt kategori', 'Hacim', 'SKU', 'Barkod',
        'Normal fiyat', 'İndirimli fiyat', 'İndirim başlangıç', 'İndirim bitiş', 'Stok takibi', 'Stok', 'Stok durumu',
        'Durum', 'Desi', 'Kargo bedava', 'Cayma hakkı dışı', 'Görsel']];
    foreach (load_products() as $p) {
        $rows[] = [
            $p['id'], $p['name']['tr'], $p['name']['en'], $p['brand'], $p['cat']['tr'], $p['sub']['tr'], $p['size'], $p['sku'], $p['barcode'],
            money((float)$p['price']), $p['sale_price'] !== null ? money((float)$p['sale_price']) : '', $p['sale_start'], $p['sale_end'],
            $p['track_stock'] ? 'evet' : 'hayır', $p['track_stock'] ? (string)$p['stock'] : '',
            ['in' => 'stokta', 'low' => 'azaldı', 'out' => 'stokta yok'][stock_state($p)],
            $p['active'] ? 'sitede' : 'gizli', (string)$p['desi'], $p['free_ship'] ? 'evet' : 'hayır', $p['no_return'] ? 'evet' : 'hayır', $p['img'],
        ];
    }
    csv_download('urunler-' . date('Y-m-d') . '.csv', $rows);
}

/** Listedeki stok rozeti: [sınıf, yazı]. */
function stok_rozeti(array $p): array
{
    return match (stock_state($p)) {
        STOCK_OUT => ['no', '○ Stokta yok'],
        STOCK_LOW => ['on', '◐ Azaldı'],
        default   => ['on', '● Stokta'],
    };
}

function render_products(array $CFG): void
{
    $list = load_products();
    $cats = load_categories($list);
    $used = array_count_values(array_map(fn($p) => $p['cat']['tr'], $list));
    $fcat = (string)($_GET['cat'] ?? '');
    $fsub = (string)($_GET['sub'] ?? '');
    $filter = (string)($_GET['f'] ?? '');
    $backQ = http_build_query(array_filter(['cat' => $fcat, 'sub' => $fsub, 'f' => $filter]));

    $rows = array_values(array_filter($list, urun_suzgeci($fcat, $fsub, $filter)));

    $nOut = count(array_filter($list, fn($p) => stock_state($p) === STOCK_OUT));
    $nSale = count(array_filter($list, fn($p) => pricing($p)['on_sale']));

    echo '<div class="bar"><div><h1>Ürünler</h1><div class="muted">'
        . count($list) . ' ürün · ' . count(array_filter($list, fn($x) => $x['active'])) . ' tanesi sitede · '
        . $nSale . ' indirimli · ' . $nOut . ' stokta yok</div></div>'
        . '<div style="display:flex;gap:8px;flex-wrap:wrap">'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'excel', 'xlsx' => 1]) . '">Excel indir</a>'
        . '<a class="btn ghost" href="' . admin_url(['p' => 'products', 'csv' => 1]) . '">CSV indir</a>'
        . '<a class="btn amber" href="' . admin_url(['p' => 'product']) . '">+ Yeni ürün ekle</a></div></div>';

    if (!is_file(PRODUCTS_FILE)) {
        echo '<div class="flash info">Şu an sitenin başlangıç kataloğu gösteriliyor. İlk değişikliğinizde kendi kataloğunuz oluşturulur.</div>';
    }

    // --- Outils de prix ---
    echo '<div class="grid g2">';
    echo '<form method="post" class="card" onsubmit="return confirm(\'Fiyatlar toplu olarak güncellenecek. Emin misiniz?\')">' . csrf_field()
        . '<input type="hidden" name="do" value="bulk"><h2>Toplu fiyat ayarı</h2>'
        . '<div class="grid g2" style="align-items:end">'
        . '<div><label>Değişim (%)</label><input type="number" name="pct" step="0.5" min="-90" max="500" placeholder="örn. 10 veya -5" required></div>'
        . '<div><label>Hangi fiyat?</label><select name="field"><option value="price">Normal fiyat</option><option value="sale">İndirimli fiyat</option></select></div>'
        . '<div><label>Kapsam</label><select name="scope"><option value="">Tüm ürünler</option>';
    foreach ($cats as $c) { if (empty($used[$c['tr']])) continue; echo '<option value="' . h($c['tr']) . '">' . h($c['tr']) . ' (' . $used[$c['tr']] . ')</option>'; }
    echo '</select></div>'
        . '<div><label>Yuvarlama</label><select name="round"><option value="0">Yok (kuruşlu)</option><option value="1">1 ₺</option><option value="5" selected>5 ₺</option><option value="10">10 ₺</option></select></div>'
        . '</div><button class="btn" style="margin-top:14px">Uygula</button></form>';

    echo '<form method="post" class="card" onsubmit="return confirm(\'Seçilen ürünlere indirim uygulanacak. Emin misiniz?\')">' . csrf_field()
        . '<input type="hidden" name="do" value="discount"><h2>Toplu indirim (kampanya)</h2>'
        . '<div class="grid g3" style="align-items:end">'
        . '<div><label>İndirim oranı (%)</label><input type="number" name="dpct" min="1" max="90" placeholder="örn. 20" required></div>'
        . '<div><label>Kapsam</label><select name="dscope"><option value="">Tüm ürünler</option>';
    foreach ($cats as $c) { if (empty($used[$c['tr']])) continue; echo '<option value="' . h($c['tr']) . '">' . h($c['tr']) . '</option>'; }
    echo '</select></div>'
        . '<div><label>Bitiş tarihi (isteğe bağlı)</label><input type="date" name="dend"></div>'
        . '</div><div style="display:flex;gap:8px;margin-top:14px"><button class="btn amber">İndirimi başlat</button>'
        . '<button class="btn ghost" formaction="' . admin_url(['p' => 'products']) . '" name="do" value="discount_off" formnovalidate onclick="return confirm(\'Seçilen kapsamdaki indirimler kaldırılsın mı?\')">İndirimi kaldır</button></div>'
        . '<div class="hint">İndirimli ürünlerde sitede eski fiyat üstü çizili, yanında “%X indirim” rozeti görünür.</div></form>';
    echo '</div>';

    // --- Filtres ---
    $flt = [
        '' => 'Tümü (' . count($list) . ')', 'live' => 'Sitede', 'hidden' => 'Gizli',
        'sale' => 'İndirimli (' . $nSale . ')', 'low' => 'Stok azaldı', 'out' => 'Stokta yok (' . $nOut . ')',
    ];
    echo '<div class="card" style="padding:14px 16px">'
        . '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px">';
    foreach ($flt as $k => $label) {
        $q = array_filter(['p' => 'products', 'cat' => $fcat, 'sub' => $fsub, 'f' => $k]);
        echo '<a class="btn ' . ($filter === $k ? '' : 'ghost') . ' sm" href="' . admin_url($q) . '">' . h($label) . '</a>';
    }
    echo '</div><div class="grid g3" style="margin-bottom:10px">'
        . '<input type="text" id="q" placeholder="Ürün ara (ad, kategori, stok kodu)…">'
        . '<select onchange="location.href=this.value">';
    echo '<option value="' . admin_url(array_filter(['p' => 'products', 'f' => $filter])) . '">Tüm kategoriler</option>';
    foreach ($cats as $c) {
        if (empty($used[$c['tr']])) continue;
        echo '<option value="' . admin_url(array_filter(['p' => 'products', 'cat' => $c['tr'], 'f' => $filter])) . '"' . ($fcat === $c['tr'] ? ' selected' : '') . '>'
            . h($c['tr']) . ' (' . $used[$c['tr']] . ')</option>';
    }
    echo '</select>';
    if ($fcat !== '') {
        echo '<select onchange="location.href=this.value"><option value="' . admin_url(array_filter(['p' => 'products', 'cat' => $fcat, 'f' => $filter])) . '">Tüm alt kategoriler</option>';
        foreach (subcategories_of($fcat, $cats) as $s) {
            echo '<option value="' . admin_url(array_filter(['p' => 'products', 'cat' => $fcat, 'sub' => $s['tr'], 'f' => $filter])) . '"' . ($fsub === $s['tr'] ? ' selected' : '') . '>' . h($s['tr']) . '</option>';
        }
        echo '</select>';
    }
    echo '</div>';

    echo '<p class="hint" style="margin:0 0 10px">Fiyatı veya stok adedini satırda yazıp Enter’a basın ya da kutudan çıkın: hemen kaydedilir. Stok kutusu boşsa o ürünün adedi takip edilmez.</p>';
    echo '<form method="post" id="pf">' . csrf_field() . '<input type="hidden" name="do" value="price"><input type="hidden" name="back_q" value="' . h($backQ) . '"></form>'
        . '<div style="overflow-x:auto"><table><thead><tr><th></th><th>Ürün</th><th class="hide-m">Kategori</th><th>Fiyat (₺)</th><th>İndirim</th><th>Stok</th><th>Durum</th><th>İşlemler</th></tr></thead><tbody>';

    $sonSatir = count($rows) - 1;
    foreach ($rows as $gorunenSira => $p) {
        $pr = pricing($p); [$rozet, $rozetYazi] = stok_rozeti($p);
        echo '<tr id="u-' . h($p['id']) . '" class="' . ($p['active'] ? '' : 'off') . '" data-q="' . h(mb_strtolower($p['name']['tr'] . ' ' . $p['cat']['tr'] . ' ' . $p['sub']['tr'] . ' ' . $p['sku'] . ' ' . $p['brand'], 'UTF-8')) . '">'
            . '<td class="img"><img src="' . h($p['img']) . '" alt="" loading="lazy"></td>'
            . '<td><b>' . h($p['name']['tr']) . '</b><div class="muted">' . h(trim($p['size'] . ($p['sku'] !== '' ? ' · ' . $p['sku'] : ''), ' ·')) . '</div></td>'
            . '<td class="hide-m">' . badge($p['cat']['tr']) . ($p['sub']['tr'] !== '' ? '<div class="muted">' . h($p['sub']['tr']) . '</div>' : '') . '</td>'
            . '<td><input class="pin" type="text" inputmode="decimal" form="pf" name="prices[' . h($p['id']) . ']" value="' . h(money($p['price'])) . '">'
                . (depozito($p) > 0 ? '<div class="muted">Depozito: ' . h(money(depozito($p))) . ' ₺</div>' : '') . '</td>'
            . '<td>' . ($pr['on_sale']
                ? badge('%' . $pr['pct'] . ' · ' . money($pr['final']) . ' ₺', '#fff1d6', '#92400e')
                    . ($p['sale_end'] !== '' ? '<div class="muted">' . h(date('d.m.Y', strtotime($p['sale_end']))) . '’e kadar</div>' : '')
                : ($p['sale_price'] !== null ? '<span class="muted">planlandı</span>' : '<span class="muted">—</span>')) . '</td>'
            . '<td><input class="pin" style="width:72px!important" type="text" inputmode="numeric" maxlength="6" autocomplete="off" form="pf" name="stocks[' . h($p['id']) . ']" value="' . ($p['track_stock'] ? (int)$p['stock'] : '') . '" placeholder="—" title="Stok adedi (boş: takip yok)">'
            . '<form method="post" style="margin-top:4px">' . csrf_field() . '<input type="hidden" name="do" value="stockflag"><input type="hidden" name="back_q" value="' . h($backQ) . '"><input type="hidden" name="id" value="' . h($p['id']) . '">'
            . '<button class="st ' . $rozet . '" title="Stok durumunu değiştir">' . $rozetYazi . '</button></form></td>'
            . '<td><form method="post">' . csrf_field() . '<input type="hidden" name="do" value="toggle"><input type="hidden" name="back_q" value="' . h($backQ) . '"><input type="hidden" name="id" value="' . h($p['id']) . '">'
            . '<button class="st ' . ($p['active'] ? 'on' : 'no') . '" title="Değiştirmek için tıklayın">' . ($p['active'] ? '● Satışta' : '○ Gizli') . '</button></form></td>'
            . '<td><div class="row-actions">'
            . '<a class="btn ghost sm" href="' . admin_url(array_filter(['p' => 'product', 'id' => $p['id'], 'b' => $backQ])) . '">Düzenle</a>'
            // Pasiflik ekranda görünen listeye göre: süzgeçliyken de
            // “en üstteki” ürünün yukarı okları kapalı görünür.
            . tasi_dugmesi($p['id'], $backQ, 'top',    '⤒', 'En başa al', $gorunenSira === 0)
            . tasi_dugmesi($p['id'], $backQ, 'up',     '↑', 'Yukarı',     $gorunenSira === 0)
            . tasi_dugmesi($p['id'], $backQ, 'down',   '↓', 'Aşağı',      $gorunenSira === $sonSatir)
            . tasi_dugmesi($p['id'], $backQ, 'bottom', '⤓', 'En sona al', $gorunenSira === $sonSatir)
            . '<form method="post">' . csrf_field() . '<input type="hidden" name="do" value="duplicate"><input type="hidden" name="back_q" value="' . h($backQ) . '"><input type="hidden" name="id" value="' . h($p['id']) . '"><button class="btn ghost sm" title="Kopyala">⧉</button></form>'
            . '<form method="post" onsubmit="return confirm(' . h(json_encode($p['name']['tr'] . ' silinsin mi? Bu işlem geri alınamaz.', JSON_UNESCAPED_UNICODE)) . ')">' . csrf_field() . '<input type="hidden" name="do" value="delete"><input type="hidden" name="back_q" value="' . h($backQ) . '"><input type="hidden" name="id" value="' . h($p['id']) . '"><button class="btn red sm">Sil</button></form>'
            . '</div></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="8" class="muted" style="padding:22px">Bu filtreye uyan ürün yok.</td></tr>';
    echo '</tbody></table></div>'
        . '<div style="display:flex;justify-content:flex-end;margin-top:12px"><button class="btn amber" form="pf">Fiyat ve stokları kaydet</button></div></div>'
        . '<script>' . liste_betigi() . '</script>';
}

/** Ürün listesinin betiği: arama, yerinde kayıt, işlemden sonra aynı satıra dönüş. */
function liste_betigi(): string
{
    return <<<'JS'
(function () {
  var q = document.getElementById('q'), f = document.getElementById('pf');
  function oku(k) { try { return sessionStorage.getItem(k) || ''; } catch (e) { return ''; } }
  function yaz(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }

  // --- Arama; bir ürün düzenlenip dönülünce aranan kelime yerinde kalır ---
  function ara() {
    var v = q.value.toLocaleLowerCase('tr');
    document.querySelectorAll('tbody tr[data-q]').forEach(function (r) { r.style.display = r.dataset.q.indexOf(v) > -1 ? '' : 'none'; });
  }
  q.addEventListener('input', function () { yaz('yom-ara', q.value); ara(); });
  var donus = location.hash.indexOf('#u-') === 0;
  if (donus && oku('yom-ara')) { q.value = oku('yom-ara'); ara(); }
  else if (!donus) yaz('yom-ara', '');

  // --- Dönüş: önce ürünün satırı, satır artık listede yoksa eski kaydırma yeri ---
  if (donus) addEventListener('load', function () {
    if (document.getElementById('flash-err')) return;
    var r = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (r) { r.style.display = ''; r.scrollIntoView(); }
    else scrollTo(0, +oku('yom-yer') || 0);
  });
  addEventListener('pagehide', function () { yaz('yom-yer', Math.round(scrollY)); });

  // --- Fiyat ve stok: kutudan çıkınca tek başına kaydedilir, sayfa yenilenmez ---
  function kutular() { return document.querySelectorAll('input.pin[form=pf]'); }
  function renk(k, r) { k.style.borderColor = r; k.style.boxShadow = r ? '0 0 0 2px ' + r : ''; }
  function kaydet(k) {
    var v = new FormData(), gonderilen = k.value;
    v.append('csrf', f.elements.csrf.value);
    v.append('do', 'price'); v.append('anlik', '1'); v.append(k.name, gonderilen);
    renk(k, 'var(--amber)');
    fetch(location.pathname + '?p=products', { method: 'POST', body: v, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r.ok) throw 0;
        var stok = k.name.indexOf('stocks[') === 0, son = stok ? r.stok : r.fiyat;
        k.defaultValue = son;
        if (k.value === gonderilen) k.value = son;        // bu arada yeniden yazılmadıysa
        var d = k.closest('tr').querySelector('[value=stockflag]').form.querySelector('button');
        d.className = 'st ' + r.sinif; d.textContent = r.yazi;
        renk(k, 'var(--green)');
        setTimeout(function () { renk(k, ''); }, 1500);
      })
      .catch(function () {
        renk(k, 'var(--red)');
        alert('Kaydedilemedi. Yazdığınız değeri kontrol edin; doğruysa sayfayı yenileyip tekrar deneyin.');
      });
  }
  kutular().forEach(function (k) {
    k.addEventListener('change', function () { if (k.value.trim() !== k.defaultValue) kaydet(k); else renk(k, ''); });
    k.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); k.blur(); } });
  });
  // Alttaki düğme yalnızca henüz kaydedilmemiş kutuları gönderir: uzun listede
  // sunucunun alan sınırı (max_input_vars) aşılmaz, başka değişiklik ezilmez.
  f.addEventListener('submit', function () {
    kutular().forEach(function (k) { if (k.value.trim() === k.defaultValue) k.disabled = true; });
  });
})();
JS;
}

function render_product(array $CFG): void
{
    $list = load_products();
    $cats = load_categories($list);
    $id = (string)($_GET['id'] ?? '');
    $p = null;
    foreach ($list as $x) if ($x['id'] === $id) $p = $x;
    $isNew = $p === null;
    $backQ = (string)($_GET['b'] ?? '');                     // listenin süzgeci
    $v = fn(string $path, $d = '') => h($p ? (str_contains($path, '.') ? ($p[explode('.', $path)[0]][explode('.', $path)[1]] ?? $d) : ($p[$path] ?? $d)) : $d);

    echo '<h1>' . ($isNew ? 'Yeni ürün ekle' : 'Ürünü düzenle') . '</h1>'
        . '<p class="muted" style="margin:0 0 18px">Kaydettiğiniz anda sitedeki mağazada görünür. Alanların Türkçe olanları zorunludur; İngilizce alanlar boş bırakılırsa Türkçesi kullanılır.</p>'
        . '<form method="post" enctype="multipart/form-data">' . csrf_field()
        . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . h($p['id'] ?? '') . '">'
        . '<input type="hidden" name="back" value="' . ($isNew ? 'p=product' : 'p=product&id=' . h(urlencode((string)$id))) . ($backQ !== '' ? '&amp;b=' . h(urlencode($backQ)) : '') . '">'
        . '<input type="hidden" name="back_q" value="' . h($backQ) . '">';
    if (!$isNew && $id !== '') {
        echo '<p class="hint" style="margin:0 0 14px">Ürün sayfası: <a href="' . h(urun_url((string)$id))
            . '" target="_blank" rel="noopener">sitede nasıl göründüğüne bakın ↗</a></p>';
    }

    // --- Fotoğraflar ---
    echo '<fieldset><legend>Fotoğraflar</legend><div class="grid" style="grid-template-columns:auto 1fr;align-items:start">'
        . '<img id="pv" class="preview" src="' . ($p ? h($p['img']) : 'data:image/gif;base64,R0lGODlhAQABAAAAACw=') . '" alt="">'
        . '<div><label for="photo">Ana fotoğraf ' . ($isNew ? '*' : '(değiştirmek için seçin)') . '</label>'
        . '<input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"' . ($isNew ? ' data-zorunlu="1"' : '') . '>'
        . '<div class="hint">JPG, PNG veya WEBP — en fazla ' . upload_limit_mb((int)$CFG['max_upload_mb']) . ' MB. '
        . 'Beyaz veya şeffaf arka planlı fotoğraf en iyi sonucu verir. Seçtiğiniz her fotoğraf, '
        . 'gönderilmeden önce tarayıcınızda otomatik küçültülüp WEBP’e çevrilir; sizin bir şey yapmanız gerekmez.</div>'
        . '<label style="margin-top:14px" for="gallery">Ek fotoğraflar (en fazla 5)</label>'
        . '<input id="gallery" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>'
        . '<div class="hint">Ek fotoğraflar ürün sayfasında ana fotoğrafın yanında küçük resim olarak görünür; müşteri tıklayınca büyür.</div>';
    if ($p && $p['gallery']) {
        echo '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px">';
        foreach ($p['gallery'] as $g) {
            echo '<label style="text-align:center;font-size:12px"><img src="' . h($g) . '" style="width:72px;height:88px;object-fit:contain;background:#f6f7fa;border-radius:8px;display:block"><input type="checkbox" name="gallery_keep[]" value="' . h($g) . '" checked> sakla</label>';
        }
        echo '</div>';
    }
    echo '</div></div></fieldset>';

    // --- Temel bilgiler ---
    echo '<fieldset><legend>Ürün bilgileri</legend><div class="grid g2">'
        . '<div><label>Ürün adı (Türkçe) *</label><input type="text" name="name_tr" required maxlength="120" value="' . $v('name.tr') . '"></div>'
        . '<div><label>Ürün adı (İngilizce)</label><input type="text" name="name_en" maxlength="120" value="' . $v('name.en') . '"></div>'
        . '</div><div class="grid g4" style="margin-top:14px">'
        . '<div><label>Marka</label><input type="text" name="brand" maxlength="60" value="' . $v('brand') . '"></div>'
        . '<div><label>Hacim / ağırlık</label><input type="text" name="size" maxlength="40" placeholder="400 ml" value="' . $v('size') . '"></div>'
        . '<div><label>Stok kodu (SKU)</label><input type="text" name="sku" maxlength="40" value="' . $v('sku') . '"></div>'
        . '<div><label>Barkod</label><input type="text" name="barcode" maxlength="40" value="' . $v('barcode') . '"></div>'
        . '</div>'
        . '<div class="grid g2" style="margin-top:14px">'
        . '<div><label>Açıklama (Türkçe)</label><textarea name="desc_tr" maxlength="1500">' . $v('desc.tr') . '</textarea></div>'
        . '<div><label>Açıklama (İngilizce)</label><textarea name="desc_en" maxlength="1500">' . $v('desc.en') . '</textarea></div>'
        . '</div></fieldset>';

    // --- Kategori / alt kategori ---
    $curCat = $p['cat']['tr'] ?? '';
    $subsJson = [];
    foreach ($cats as $c) $subsJson[$c['tr']] = array_map(fn($s) => $s['tr'], $c['subs']);
    echo '<fieldset><legend>Kategori (domain) ve alt kategori (alt domain)</legend><div class="grid g2">'
        . '<div><label>Kategori *</label><select name="cat_tr" id="catsel" onchange="syncSubs()"><option value="">— Kategori seçin —</option>';
    foreach ($cats as $c) echo '<option value="' . h($c['tr']) . '"' . ($curCat === $c['tr'] ? ' selected' : '') . '>' . h($c['tr']) . '</option>';
    echo '</select></div>'
        . '<div><label>Alt kategori</label><select name="sub_tr" id="subsel"><option value="">— Yok —</option></select>'
        . '<div class="hint">Alt kategori isteğe bağlıdır (örn. “Akü → AGM akü”).</div></div>'
        . '</div>'
        . '<details style="margin-top:12px"><summary class="muted" style="cursor:pointer">+ Yeni kategori / alt kategori oluştur</summary><div class="grid g4" style="margin-top:10px">'
        . '<div><label>Yeni kategori (TR)</label><input type="text" name="cat_tr_new" maxlength="40" placeholder="örn. Aydınlatma"></div>'
        . '<div><label>Yeni kategori (EN)</label><input type="text" name="cat_en_new" maxlength="40" placeholder="e.g. Lighting"></div>'
        . '<div><label>Yeni alt kategori (TR)</label><input type="text" name="sub_tr_new" maxlength="40" placeholder="örn. LED far"></div>'
        . '<div><label>Yeni alt kategori (EN)</label><input type="text" name="sub_en_new" maxlength="40" placeholder="e.g. LED headlight"></div>'
        . '</div><label style="display:flex;gap:8px;align-items:center;margin-top:10px;font-weight:400">'
        . '<input type="checkbox" name="kat_zorla" value="1" style="width:auto;margin:0"> Benzeri olsa da aç</label>'
        . '<div class="hint">Yeni kategori yazarsanız yukarıdaki seçim yerine o kullanılır. '
        . 'Var olan bir kategoriye çok benzeyen ad uyarı verir: aynı rafın iki kez açılmaması içindir.</div></details></fieldset>';

    // --- Çeşit (varyant) ---
    // Aynı ürünün rengi/amperi/hacmi farklı kayıtları tek grup adıyla birleşir.
    $gruplar = [];
    foreach ($list as $o) {
        $gk = trim((string)($o['group'] ?? ''));
        if ($gk !== '') $gruplar[$gk] = ($gruplar[$gk] ?? 0) + 1;
    }
    ksort($gruplar);
    echo '<fieldset><legend>Çeşit (renk, amper, hacim)</legend><div class="grid g3">'
        . '<div><label>Grup adı</label><input type="text" name="group" list="gruplar" maxlength="60" value="'
        . $v('group') . '" placeholder="örn. dayson-pu-mastik"><datalist id="gruplar">';
    foreach ($gruplar as $gk => $gn) echo '<option value="' . h($gk) . '">' . h($gk . ' (' . $gn . ' ürün)') . '</option>';
    echo '</datalist></div>'
        . '<div><label>Seçenek adı (TR)</label><input type="text" name="variant_tr" maxlength="40" value="'
        . $v('variant.tr') . '" placeholder="örn. Gri"></div>'
        . '<div><label>Seçenek adı (EN)</label><input type="text" name="variant_en" maxlength="40" value="'
        . $v('variant.en') . '" placeholder="e.g. Grey"></div>'
        . '</div><div class="hint">Yalnızca aynı ürünün farklı seçenekleri için doldurun. '
        . 'Aynı grup adını yazan ürünler mağazada tek kart olarak görünür; müşteri ürün sayfasında '
        . 'seçeneği seçer. Her seçenek ayrı ürün olarak kalır: kendi kodu, fiyatı ve stoğu vardır. '
        . 'Seçenek adı boşsa hacim/ölçü kullanılır; İngilizcesi boşsa sık kullanılan renkler kendiliğinden çevrilir.</div>'
        . '</fieldset>';

    // --- Fiyat ve indirim ---
    echo '<fieldset><legend>Fiyat ve indirim</legend><div class="grid g4">'
        . '<div><label>Normal fiyat (₺) *</label><input type="text" name="price" inputmode="decimal" required placeholder="249,90" value="' . ($p ? h(money((float)$p['price'])) : '') . '"></div>'
        . '<div><label>İndirimli fiyat (₺)</label><input type="text" name="sale_price" inputmode="decimal" placeholder="boş = indirim yok" value="' . ($p && $p['sale_price'] !== null ? h(money((float)$p['sale_price'])) : '') . '"></div>'
        . '<div><label>İndirim başlangıcı</label><input type="date" name="sale_start" value="' . $v('sale_start') . '"></div>'
        . '<div><label>İndirim bitişi</label><input type="date" name="sale_end" value="' . $v('sale_end') . '"></div>'
        . '</div><div class="hint">Tarih alanları boş bırakılırsa indirim hemen başlar ve siz kaldırana kadar sürer. Sitede eski fiyat üstü çizili gösterilir.</div>'
        . '<div class="grid g4" style="margin-top:14px"><div><label>Eski akü depozitosu (₺)</label><input type="text" name="deposit" inputmode="decimal" placeholder="boş = depozito yok" value="'
        . ($p && $p['deposit'] > 0 ? h(money((float)$p['deposit'])) : '') . '"></div></div>'
        . '<div class="hint">Yalnızca aküler için. Normal fiyata depozito dâhil yazılır: 3.350 ₺ akü + 750 ₺ depozito = fiyat 4.100, depozito 750. Sitede iki fiyat da görünür.</div></fieldset>';

    // --- Stok ---
    echo '<fieldset><legend>Stok ve kargo</legend><div class="grid g3">'
        . '<div><label class="chk"><input type="checkbox" name="track_stock" value="1" ' . ($p && $p['track_stock'] ? 'checked' : '') . '> Stok adedini takip et</label>'
        . '<label>Stok adedi</label><input type="number" name="stock" min="0" value="' . (int)($p['stock'] ?? 0) . '">'
        . '<div class="hint">Takip açıkken her siparişte stok otomatik düşer; sıfırlanınca ürün “stokta yok” olur.</div></div>'
        . '<div><label class="chk"><input type="checkbox" name="out_of_stock" value="1" ' . ($p && $p['out_of_stock'] ? 'checked' : '') . '> Stokta yok olarak işaretle</label>'
        . '<div class="hint">Stok takibi kullanmıyorsanız ürünü hızlıca tükendi yapmak için bunu işaretleyin. Sitede sipariş verilemez.</div></div>'
        . '<div><label>Desi (kargo hesabı için)</label><input type="text" name="desi" inputmode="decimal" value="' . h(str_replace('.', ',', (string)($p['desi'] ?? 0))) . '">'
        . '<label class="chk" style="margin-top:10px"><input type="checkbox" name="free_ship" value="1" ' . ($p && $p['free_ship'] ? 'checked' : '') . '> Bu üründe kargo ücretsiz</label></div>'
        . '</div></fieldset>';

    // --- Yayın ---
    echo '<fieldset><legend>Yayın ve yasal</legend>'
        . '<label class="chk"><input type="checkbox" name="active" value="1" ' . (!$p || $p['active'] ? 'checked' : '') . '> Sitede göster (satışta)</label>'
        . '<label class="chk"><input type="checkbox" name="featured" value="1" ' . ($p && $p['featured'] ? 'checked' : '') . '> Öne çıkan ürün</label>'
        . '<label class="chk"><input type="checkbox" name="no_return" value="1" ' . ($p && $p['no_return'] ? 'checked' : '') . '> Ambalajı açıldığında cayma hakkı kapsamı dışında (kimyasal ürün, akü vb.)</label>'
        . '<div class="hint">Son seçenek işaretli ürünlerde sipariş sayfasında ve sözleşmelerde tüketiciye bilgilendirme gösterilir (Mesafeli Sözleşmeler Yönetmeliği m.15).</div>'
        . '</fieldset>';

    echo '<div class="sticky-actions"><button class="btn amber">Kaydet</button>'
        . '<a class="btn ghost" href="./?p=products' . ($backQ !== '' ? '&amp;' . h($backQ) : '') . ($isNew ? '' : '#u-' . h(rawurlencode($id))) . '">Vazgeç</a>'
        . ($p ? '<span class="muted" style="margin-left:auto;align-self:center">Son güncelleme: ' . ($p['updated'] ? h(date('d.m.Y H:i', strtotime($p['updated']))) : '—') . '</span>' : '')
        . '</div></form>'
        . '<script>var SUBS=' . json_encode($subsJson, JSON_UNESCAPED_UNICODE) . ',CUR=' . json_encode($p['sub']['tr'] ?? '', JSON_UNESCAPED_UNICODE) . ';'
        . 'function syncSubs(){var c=document.getElementById("catsel").value,s=document.getElementById("subsel");'
        . 's.innerHTML="<option value=\'\'>— Yok —</option>";(SUBS[c]||[]).forEach(function(x){var o=document.createElement("option");o.value=x;o.textContent=x;if(x===CUR)o.selected=true;s.appendChild(o)})}syncSubs();'
        . 'document.getElementById("photo").addEventListener("change",function(e){var f=e.target.files[0];if(f)document.getElementById("pv").src=URL.createObjectURL(f)});</script>'
        . upload_shrink_script();
}
