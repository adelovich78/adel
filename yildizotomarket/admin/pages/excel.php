<?php
// ============================================================
//  Excel ile toplu güncelleme
//  1) Katalogu Excel olarak indir  →  kâğıda bas, sayımı yap
//  2) Dosyayı doldurup geri yükle  →  önce DEĞİŞİKLİK LİSTESİ gösterilir
//  3) "Uygula" denince değişiklikler siteye yazılır
//  Hiçbir şey onay görülmeden kaydedilmez; ürün silinmez, eklenmez.
// ============================================================
defined('YOM_LIB') || exit;

const EXCEL_MAX_SATIR = 20000;

/** Dışa aktarma kancası: ?p=excel&xlsx=1 */
function export_xlsx_excel(): void { urunler_excel_indir(); }

/** "evet / hayır" türü hücreleri okur. Boşsa null (= dokunma). */
function excel_bool(string $v): ?bool
{
    $v = mb_strtolower(trim($v), 'UTF-8');
    if ($v === '') return null;
    if (in_array($v, ['evet', 'var', 'e', '1', 'x', 'true', 'doğru', 'dogru', 'yes', 'açık', 'acik', 'aktif', 'sitede'], true)) return true;
    if (in_array($v, ['hayır', 'hayir', 'yok', 'h', '0', 'false', 'yanlış', 'yanlis', 'no', 'kapalı', 'kapali', 'pasif', 'gizli'], true)) return false;
    return null;
}

/** Tarih hücresi: Excel tarihi sayıya çevirmişse geri çevirir. */
function excel_tarih(string $v): string
{
    $v = trim($v);
    if ($v === '') return '';
    if (preg_match('/^\d{5}(\.\d+)?$/', $v)) {           // Excel seri tarihi
        $gun = (int)floor((float)$v);
        if ($gun > 20000 && $gun < 80000) return date('Y-m-d', ($gun - 25569) * 86400);
    }
    if (preg_match('~^(\d{1,2})[./](\d{1,2})[./](\d{4})~', $v, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
    }
    if (preg_match('~^(\d{4})-(\d{1,2})-(\d{1,2})~', $v, $m)) {
        return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
    }
    return '';
}

/** Tam sayı hücresi. Boşsa null (= dokunma). */
function excel_sayi(string $v): ?int
{
    $v = trim(str_replace([' ', "\xc2\xa0", '.'], '', $v));
    if ($v === '') return null;
    $v = str_replace(',', '.', $v);
    if (!is_numeric($v)) return null;
    $n = (int)round((float)$v);
    return ($n >= 0 && $n <= 1000000) ? $n : null;
}

/** Başlık satırını sütun tanımlarıyla eşler: "alan" => sütun numarası. */
function excel_basliklari_esle(array $basliklar): array
{
    $sade = static function (string $s): string {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = strtr($s, ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'ğ' => 'g', 'ü' => 'u', 'ö' => 'o', 'ç' => 'c']);
        return preg_replace('/[^a-z0-9]+/', '', $s) ?? $s;
    };
    $harita = [];
    foreach (urun_sutunlari() as $i => $c) {
        if ($c['alan'] === '') continue;
        $harita[$sade($c['baslik'])] = $c['alan'];
    }
    $out = [];
    foreach ($basliklar as $i => $b) {
        $k = $sade((string)$b);
        if ($k !== '' && isset($harita[$k])) $out[$harita[$k]] = $i;
    }
    return $out;
}

/** Yüklenen tablodan değişiklik listesi çıkarır (hiçbir şey kaydetmez). */
function excel_degisiklikleri_bul(array $rows): array
{
    if (count($rows) < 2) throw new RuntimeException('Dosyada hiç satır yok. Önce “Excel indir” ile katalogu alın.');
    if (count($rows) > EXCEL_MAX_SATIR) throw new RuntimeException('Dosya çok büyük (' . count($rows) . ' satır).');

    $sutun = excel_basliklari_esle($rows[0]);
    if (!isset($sutun['id'])) {
        throw new RuntimeException('Başlık satırı bulunamadı. İlk satırda “Kod (değiştirmeyin)” sütunu olmalı. '
            . 'Dosyayı “Excel indir” ile alıp başlıkları silmeden doldurun.');
    }
    $etiket = [];
    // Sütun başlığından kısa etiket: yalnızca açıklama parantezi atılır,
    // "(TR)" ve "(EN)" kalır (yoksa iki ad sütunu aynı etiketi alırdı).
    foreach (urun_sutunlari() as $c) {
        if ($c['alan'] === '') continue;
        $etiket[$c['alan']] = rtrim(preg_replace(
            '/\s*\((?:evet\/hayır|değiştirmeyin|sayımdan sonra yazın|bilgi[^)]*)\)$/u', '', $c['baslik']
        ) ?? $c['baslik']);
    }

    $urunler = load_products();
    $index = [];
    foreach ($urunler as $i => $p) $index[$p['id']] = $i;

    $deg = [];          // uygulanacak değişiklikler
    $bilinmeyen = [];   // katalogda olmayan, adı da olmayan kodlar
    $hatali = [];       // okunamayan hücreler
    $yeniler = [];      // dosyadan açılacak yeni ürünler
    $satirSayisi = 0;

    $oku = static fn(array $r, ?int $i): string => $i === null ? '' : trim((string)($r[$i] ?? ''));

    foreach (array_slice($rows, 1) as $n => $r) {
        $id = $oku($r, $sutun['id'] ?? null);
        if ($id === '' && count(array_filter($r, fn($v) => trim((string)$v) !== '')) === 0) continue;
        $satirNo = $n + 2;

        // Katalogda olmayan kod: satırda ürün adı ve kategori varsa yeni ürün
        // açılır, yoksa (yanlış yazılmış kod) uyarı olarak bildirilir.
        $yeniMi = false;
        if ($id === '' || !isset($index[$id])) {
            $ad  = $oku($r, $sutun['name.tr'] ?? null);
            $kat = $oku($r, $sutun['cat.tr'] ?? null);
            $kod = $id === '' ? slugify($ad) : slugify($id);
            if ($ad === '' || $kat === '' || isset($index[$kod])) {
                $bilinmeyen[] = [
                    'satir' => $satirNo,
                    'kod'   => $id,
                    'neden' => $ad === '' ? 'ad yok' : ($kat === '' ? 'kategori yok' : 'kod zaten var'),
                ];
                continue;
            }
            $yeniMi = true;
            $id = $kod;
            $yeniler[$id] = ['satir' => $satirNo, 'ad' => $ad, 'kat' => $kat];
            // Boş bir ürün şablonuyla karşılaştırılır: dolu her hücre değişiklik sayılır.
            $p = normalize_product(['id' => $id]);
            $index[$id] = -1;   // aynı dosyada ikinci kez açılmasın
        } else {
            $p = $urunler[$index[$id]];
        }
        $satirSayisi++;
        $yeni = [];

        // --- metin alanları ---
        foreach (['name.tr', 'name.en', 'brand', 'cat.tr', 'sub.tr', 'size', 'group', 'variant.tr',
                  'variant.en', 'sku', 'barcode', 'desc.tr', 'desc.en'] as $alan) {
            if (!isset($sutun[$alan])) continue;
            $v = $oku($r, $sutun[$alan]);
            $eski = str_contains($alan, '.')
                ? (string)$p[explode('.', $alan)[0]][explode('.', $alan)[1]]
                : (string)$p[$alan];
            // Ürün adı (TR) ve kategori boş bırakılamaz: boşsa eskisi korunur.
            if ($v === '' && in_array($alan, ['name.tr', 'cat.tr'], true)) continue;
            // Yeni üründe boş hücre yazılmaz; şablonun varsayılanı kalır.
            if ($yeniMi && $v === '') continue;
            if ($v !== $eski) $yeni[$alan] = $v;
        }

        // --- fotoğraf ---
        // Sitede duran bir dosyanın yolu yazılabilir: aynı görseli yüzlerce
        // ürüne tek dosyada vermek için. Dosya yoksa hücre atlanır.
        if (isset($sutun['img'])) {
            $v = $oku($r, $sutun['img']);
            if ($v !== '' && $v !== (string)$p['img']) {
                if (foto_yolu_gecerli($v)) $yeni['img'] = $v;
                else $hatali[] = ['satir' => $satirNo, 'kod' => $id, 'ne' => 'Fotoğraf', 'deger' => $v];
            }
        }

        // --- fiyatlar ---
        if (isset($sutun['price'])) {
            $v = $oku($r, $sutun['price']);
            if ($v !== '') {
                $f = price_in($v);
                if ($f === null) $hatali[] = ['satir' => $satirNo, 'kod' => $id, 'ne' => 'Normal fiyat', 'deger' => $v];
                elseif (abs($f - (float)$p['price']) > 0.001) $yeni['price'] = $f;
            }
        }
        if (isset($sutun['deposit'])) {   // boş = değişiklik yok, 0 = depozitoyu kaldır
            $v = $oku($r, $sutun['deposit']);
            if ($v !== '') {
                $f = price_in($v);
                if ($f === null) $hatali[] = ['satir' => $satirNo, 'kod' => $id, 'ne' => 'Eski akü depozitosu', 'deger' => $v];
                elseif (abs($f - (float)$p['deposit']) > 0.001) $yeni['deposit'] = $f;
            }
        }
        if (isset($sutun['sale_price'])) {
            $v = $oku($r, $sutun['sale_price']);
            if ($v === '') {
                if ($p['sale_price'] !== null) $yeni['sale_price'] = null;
            } else {
                $f = price_in($v);
                if ($f === null) $hatali[] = ['satir' => $satirNo, 'kod' => $id, 'ne' => 'İndirimli fiyat', 'deger' => $v];
                elseif ($p['sale_price'] === null || abs($f - (float)$p['sale_price']) > 0.001) $yeni['sale_price'] = $f;
            }
        }
        if (isset($sutun['desi'])) {
            $v = $oku($r, $sutun['desi']);
            $f = $v === '' ? 0.0 : price_in($v);
            if ($f !== null && abs($f - (float)$p['desi']) > 0.001) $yeni['desi'] = $f;
        }

        // --- tarihler ---
        foreach (['sale_start', 'sale_end'] as $alan) {
            if (!isset($sutun[$alan])) continue;
            $v = excel_tarih($oku($r, $sutun[$alan]));
            if ($v !== (string)$p[$alan]) $yeni[$alan] = $v;
        }

        // --- stok: "Sayılan adet" doluysa stok onunla değişir ---
        $sayim = isset($sutun['sayim']) ? excel_sayi($oku($r, $sutun['sayim'])) : null;
        $stok  = isset($sutun['stock']) ? excel_sayi($oku($r, $sutun['stock'])) : null;
        $hedef = $sayim ?? $stok;
        if ($hedef !== null && $hedef !== (int)$p['stock']) $yeni['stock'] = $hedef;
        // Sayım yazıldıysa stok takibi açılır ve "Stok takibi" sütunu dikkate
        // alınmaz: sayılan adet, takip kapalıyken anlamsız olurdu.
        if ($sayim !== null && !$p['track_stock']) $yeni['track_stock'] = true;

        // --- evet / hayır alanları ---
        foreach (['track_stock', 'out_of_stock', 'active', 'featured', 'free_ship', 'no_return'] as $alan) {
            if (!isset($sutun[$alan])) continue;
            if ($alan === 'track_stock' && $sayim !== null) continue;
            $v = $oku($r, $sutun[$alan]);
            if ($v === '') continue;
            $b = excel_bool($v);
            if ($b === null) { $hatali[] = ['satir' => $satirNo, 'kod' => $id, 'ne' => $etiket[$alan] ?? $alan, 'deger' => $v]; continue; }
            if ($b !== (bool)$p[$alan]) $yeni[$alan] = $b;
        }

        foreach ($yeni as $alan => $v) {
            $eski = str_contains($alan, '.') ? $p[explode('.', $alan)[0]][explode('.', $alan)[1]] : $p[$alan];
            $deg[] = [
                'id'    => $id,
                'ad'    => $p['name']['tr'],
                'alan'  => $alan,
                'ne'    => $etiket[$alan] ?? $alan,
                'eski'  => excel_goster($alan, $eski),
                'yeni'  => excel_goster($alan, $v),
                'deger' => $v,
            ];
        }
    }

    return ['deg' => $deg, 'bilinmeyen' => $bilinmeyen, 'hatali' => $hatali,
            'yeniler' => $yeniler, 'satir' => $satirSayisi];
}

/** Bir değeri listede okunur biçimde gösterir. */
function excel_goster(string $alan, $v): string
{
    if (is_bool($v)) return $v ? 'evet' : 'hayır';
    if ($v === null || $v === '') return '—';
    if (in_array($alan, ['price', 'sale_price', 'deposit'], true)) return money((float)$v) . ' ₺';
    if (in_array($alan, ['desc.tr', 'desc.en'], true)) return mb_strimwidth((string)$v, 0, 60, '…', 'UTF-8');
    return (string)$v;
}

/**
 * Onaylanan değişiklikleri kataloga yazar.
 * $yeniler: dosyadan açılacak yeni ürünler (kod => ['ad' => ..., 'kat' => ...]).
 * Yeni ürünler önce boş kayıt olarak açılır, sonra satırdaki hücreler
 * var olan ürünlerle aynı yoldan üzerlerine yazılır.
 */
function excel_uygula(array $deg, array $yeniler = []): int
{
    if (!$deg && !$yeniler) return 0;
    $urunler = load_products();
    $index = [];
    foreach ($urunler as $i => $p) $index[$p['id']] = $i;

    if ($yeniler) {
        $sira = 0;
        foreach ($urunler as $p) $sira = max($sira, (int)$p['order']);
        foreach ($yeniler as $kod => $bilgi) {
            $kod = (string)$kod;
            if (isset($index[$kod])) continue;   // arada eklenmişse dokunma
            $urunler[] = normalize_product([
                'id'      => $kod,
                'name'    => ['tr' => (string)$bilgi['ad'], 'en' => ''],
                'cat'     => ['tr' => (string)$bilgi['kat'], 'en' => ''],
                'active'  => false,              // önce kapalı: fotoğraf ve fiyat eklenmeden yayına girmesin
                'order'   => ++$sira,
                'created' => date('c'),
            ]);
            $index[$kod] = count($urunler) - 1;
        }
    }
    $sayac = 0;
    $dokunulan = [];
    $tasinan = [];
    $katDegisti = false;
    foreach ($deg as $d) {
        $id = (string)($d['id'] ?? '');
        if (!isset($index[$id])) continue;
        $i = $index[$id];
        $alan = (string)($d['alan'] ?? '');
        $v = $d['deger'] ?? null;
        if (str_contains($alan, '.')) {
            [$a, $b] = explode('.', $alan, 2);
            if (!isset($urunler[$i][$a][$b])) { $urunler[$i][$a][$b] = ''; }
            $urunler[$i][$a][$b] = (string)$v;
        } else {
            if (!array_key_exists($alan, $urunler[$i])) continue;
            $urunler[$i][$alan] = $v;
        }
        if ($alan === 'cat.tr' || $alan === 'sub.tr') {
            $katDegisti = true;
            $tasinan[$id][$alan === 'cat.tr' ? 'cat' : 'sub'] = true;
        }
        $dokunulan[$id] = true;
        $sayac++;
    }

    // Kategorisi değişen ürünün İngilizcesi de hedefin İngilizcesi olmalı,
    // yoksa ürün Türkçe rafa girer ama İngilizce sayfada eski rafta görünür.
    if ($tasinan) {
        $cats = load_categories($urunler);
        foreach (array_keys($tasinan) as $id) {
            $i = $index[$id];
            $cTr = (string)$urunler[$i]['cat']['tr'];
            $sTr = (string)$urunler[$i]['sub']['tr'];
            $cEn = null;
            $sEn = null;
            foreach ($cats as $c) {
                if ($c['tr'] !== $cTr) continue;
                $cEn = (string)($c['en'] ?? '');
                foreach ($c['subs'] as $sx) if ($sx['tr'] === $sTr) { $sEn = (string)($sx['en'] ?? ''); break; }
                break;
            }
            // Hedef listedeyse onun İngilizcesi alınır. Listede yoksa: Türkçe ad da
            // değiştiyse İngilizcesi boşaltılır (site o zaman Türkçesini gösterir,
            // yanlış bir ad göstermez); Türkçe ad aynı kaldıysa İngilizcesi korunur,
            // böylece bir rafı başka kategoriye taşırken İngilizcesi kaybolmaz.
            if ($cEn !== null) $urunler[$i]['cat']['en'] = $cEn;
            elseif (!empty($tasinan[$id]['cat'])) $urunler[$i]['cat']['en'] = '';
            if ($sTr === '') $urunler[$i]['sub']['en'] = '';
            elseif ($sEn !== null) $urunler[$i]['sub']['en'] = $sEn;
            elseif (!empty($tasinan[$id]['sub'])) $urunler[$i]['sub']['en'] = '';
        }
    }
    // Kategori yazımı dosyaya erişir: aynı kategoriyi binlerce kez yazmamak
    // için önce benzersiz çiftler toplanır, sonra bir kez eklenir.
    $yeniKat = [];
    foreach (array_keys($dokunulan) as $id) {
        $urunler[$index[$id]]['updated'] = date('c');
        $p = $urunler[$index[$id]];
        if (trim((string)$p['cat']['tr']) !== '') {
            $yeniKat[$p['cat']['tr'] . "\0" . $p['sub']['tr']] = [$p['cat']['tr'], $p['cat']['en'], $p['sub']['tr'], $p['sub']['en']];
        }
    }
    save_products($urunler);
    if ($katDegisti) foreach ($yeniKat as $k) add_category($k[0], $k[1], $k[2], $k[3]);
    log_event('ürün', 'Excel ile ' . $sayac . ' alan güncellendi (' . count($dokunulan) . ' ürün)');
    return $sayac;
}

function handle_excel(array $CFG): void
{
    $do = (string)($_POST['do'] ?? '');

    if ($do === 'vazgec') {
        unset($_SESSION['excel_onizleme']);
        flash('Yükleme iptal edildi, hiçbir şey değişmedi.', 'info');
        go('p=excel');
    }

    if ($do === 'onizle') {
        $f = $_FILES['dosya'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Önce bir dosya seçin.');
        }
        if (($f['error'] ?? 0) === UPLOAD_ERR_INI_SIZE || ($f['error'] ?? 0) === UPLOAD_ERR_FORM_SIZE) {
            throw new RuntimeException('Dosya sunucunun izin verdiği boyutu aştı (en fazla '
                . upload_limit_mb((int)$CFG['max_upload_mb']) . ' MB).');
        }
        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$f['tmp_name'])) {
            throw new RuntimeException('Dosya yüklenemedi (hata ' . (int)($f['error'] ?? -1) . ').');
        }
        $ad = (string)($f['name'] ?? '');
        $uz = strtolower(pathinfo($ad, PATHINFO_EXTENSION));
        if (!in_array($uz, ['xlsx', 'csv', 'txt'], true)) {
            throw new RuntimeException('Yalnızca .xlsx veya .csv dosyası yükleyebilirsiniz. '
                . ($uz === 'xls' ? 'Eski .xls dosyasını Excel’de açıp “.xlsx” olarak kaydedin.' : ''));
        }
        $sonuc = excel_degisiklikleri_bul(sheet_read((string)$f['tmp_name'], $ad));
        $sonuc['dosya'] = mb_substr($ad, 0, 80);
        $_SESSION['excel_onizleme'] = $sonuc;
        if (!$sonuc['deg']) {
            flash('Dosya okundu ama değişiklik bulunamadı: ' . $sonuc['satir'] . ' ürün satırı, hepsi sitedeki bilgiyle aynı.', 'info');
        }
        go('p=excel');
    }

    if ($do === 'uygula') {
        $on = $_SESSION['excel_onizleme'] ?? null;
        $yeniler = is_array($on) ? ($on['yeniler'] ?? []) : [];
        if (!is_array($on) || (!($on['deg'] ?? []) && !$yeniler)) {
            throw new RuntimeException('Uygulanacak değişiklik yok. Dosyayı yeniden yükleyin.');
        }
        $n = excel_uygula($on['deg'], $yeniler);
        $yeniSayi = count($yeniler);
        $urun = count(array_diff(array_unique(array_column($on['deg'], 'id')), array_keys($yeniler)));
        unset($_SESSION['excel_onizleme']);
        // Sayılar ve uyarı ayrı metin düğümlerinde tutulur: İngilizce sözlük
        // sayılı kalıpları ayrı, sabit cümleyi ayrı çevirir (bkz. admin/lang/en.php).
        $mesaj = [];
        if ($urun)     $mesaj[] = $urun . ' ürün güncellendi';
        if ($yeniSayi) $mesaj[] = $yeniSayi . ' yeni ürün açıldı';
        $son = implode(', ', $mesaj) . ' (' . $n . ' alan).';
        $son .= $yeniSayi
            ? ' <b>Yeni ürünler sitede değil: fotoğraf ve fiyat ekledikten sonra yayına alın.</b>'
            : ' Değişiklikler sitede yayında.';
        flash($son, 'ok');
        go('p=excel');
    }
}

function render_excel(array $CFG): void
{
    $on = $_SESSION['excel_onizleme'] ?? null;
    $toplam = count(load_products());

    echo '<div class="bar"><div><h1>Excel ile güncelle</h1>'
        . '<div class="muted">Katalogu Excel olarak indirin, sayım veya fiyat çalışmanızı yapın, dosyayı geri yükleyin.</div></div>'
        . '<a class="btn amber" href="' . admin_url(['p' => 'excel', 'xlsx' => 1]) . '">Excel indir (' . $toplam . ' ürün)</a></div>';

    // ---------- Önizleme (onay bekleyen değişiklikler) ----------
    if (is_array($on) && ($on['deg'] ?? [])) {
        $deg = $on['deg'];
        $urun = count(array_unique(array_column($deg, 'id')));
        echo '<form method="post" class="card" style="border:2px solid var(--amber,#f0b429)">' . csrf_field()
            . '<h2 style="margin-top:0">Onay bekliyor: ' . $urun . ' üründe ' . count($deg) . ' değişiklik</h2>'
            . '<p class="muted">Dosya: <b>' . h((string)($on['dosya'] ?? '')) . '</b> · '
            . (int)($on['satir'] ?? 0) . ' ürün satırı okundu. Aşağıdaki liste <b>henüz siteye yazılmadı</b>.</p>'
            . excel_yeni_uyarisi($on)
            . '<div style="overflow:auto;max-height:60vh;border:1px solid var(--line,#e6e9f0);border-radius:10px">'
            . '<table><thead><tr><th>Ürün</th><th>Alan</th><th>Eski</th><th>Yeni</th></tr></thead><tbody>';
        $yeniler = $on['yeniler'] ?? [];
        // Çok uzun listelerde sayfa ağırlaşmasın: ilk 400 satır gösterilir,
        // uygulanırken hepsi yazılır.
        foreach (array_slice($deg, 0, 400) as $d) {
            $yeniUrun = isset($yeniler[(string)$d['id']])
                ? ' <span style="background:var(--ok,#1a7f37);color:#fff;border-radius:999px;'
                    . 'padding:1px 7px;font-size:11px;font-weight:800">YENİ</span>' : '';
            echo '<tr><td><b>' . h((string)$d['ad']) . '</b>' . $yeniUrun
                . '<div class="muted" style="font-size:12px">' . h((string)$d['id']) . '</div></td>'
                . '<td>' . h((string)$d['ne']) . '</td>'
                . '<td class="muted">' . h((string)$d['eski']) . '</td>'
                . '<td><b>' . h((string)$d['yeni']) . '</b></td></tr>';
        }
        echo '</tbody></table></div>';
        if (count($deg) > 400) {
            echo '<p class="muted" style="margin:10px 0 0">Listede ilk 400 satır gösteriliyor; '
                . 'uygularken ' . count($deg) . ' değişikliğin tamamı yazılır.</p>';
        }
        excel_uyarilar($on);
        echo '<div class="sticky-actions" style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">'
            . '<button class="btn amber" name="do" value="uygula">Değişiklikleri uygula</button>'
            . '<button class="btn ghost" name="do" value="vazgec">Vazgeç</button></div></form>';
        return;
    }

    if (is_array($on)) excel_uyarilar($on);

    // ---------- 1) İndir ----------
    echo '<div class="card"><h2 style="margin-top:0">1. Katalogu indirin</h2>'
        . '<p>“Excel indir” düğmesi bütün ürünlerinizi tek bir <b>.xlsx</b> dosyasına yazar: kod, ad, marka, '
        . 'kategori, fiyat, indirim, stok, durum ve açıklamalar. Dosyayı Excel, LibreOffice veya Google E-Tablolar’da '
        . 'açabilir, <b>yazdırıp depoda sayım</b> yapabilirsiniz.</p>'
        . '<p class="muted">Sayım için <b>“Sayılan adet”</b> sütunu boş bırakılmıştır: depoda saydığınız gerçek adedi '
        . 'oraya yazın, yüklerken stok o değere çekilir.</p></div>';

    // ---------- 2) Yükle ----------
    echo '<form method="post" enctype="multipart/form-data" class="card"><h2 style="margin-top:0">2. Doldurduğunuz dosyayı yükleyin</h2>'
        . csrf_field() . '<input type="hidden" name="do" value="onizle">'
        . '<label for="dosya">Excel dosyası (.xlsx) veya CSV</label>'
        . '<input id="dosya" type="file" name="dosya" accept=".xlsx,.csv,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>'
        . '<div class="hint">En fazla ' . upload_limit_mb((int)$CFG['max_upload_mb']) . ' MB. '
        . 'Dosya yüklendikten sonra <b>önce değişiklik listesi</b> gösterilir; siz onaylamadan hiçbir şey değişmez.</div>'
        . '<button class="btn amber" style="margin-top:14px">Dosyayı oku ve karşılaştır</button></form>';

    // ---------- Kurallar ----------
    echo '<div class="card"><h2 style="margin-top:0">Nelere dikkat etmeli</h2><ul style="margin:0;padding-left:20px;line-height:1.8">'
        . '<li><b>“Kod” sütununu değiştirmeyin.</b> Ürünler bu kodla bulunur. Kodu silinen veya tanınmayan satırlar atlanır.</li>'
        . '<li><b>Başlık satırını silmeyin.</b> Sütunları yerinden oynatabilir, istemediklerinizi silebilirsiniz; '
        . 'başlıklar aynı kaldığı sürece sistem sütunları tanır.</li>'
        . '<li><b>Boş hücre = değişiklik yok</b> (fiyat, stok, evet/hayır alanları için). Yalnızca '
        . '<b>İndirimli fiyat</b> sütununu boşaltırsanız indirim kaldırılır.</li>'
        . '<li><b>Fiyatı</b> 1250 veya 1.250,50 gibi yazabilirsiniz; para birimi yazmanız gerekmez.</li>'
        . '<li><b>evet / hayır</b> yerine 1 / 0, var / yok da kabul edilir.</li>'
        . '<li>Bu sayfa ürün <b>eklemez ve silmez</b>; yalnızca var olanları günceller. Yeni ürünü '
        . '<a href="' . admin_url(['p' => 'product']) . '">Ürünler</a> sayfasından ekleyin.</li>'
        . '<li>Fotoğraflar Excel’den değiştirilemez; “Fotoğraf” sütunu yalnızca bilgi içindir.</li>'
        . '</ul></div>';
}

/**
 * Excel'den gelen fotoğraf yolunu doğrular.
 * Yalnızca sitenin kendi içindeki, gerçekten var olan bir resim dosyası kabul edilir:
 * “/” ile başlamalı, “..” içermemeli ve dosya diskte bulunmalıdır. Böylece Excel'e
 * yazılan bir yol sunucuda başka bir dosyayı işaret edemez.
 */
function foto_yolu_gecerli(string $yol): bool
{
    if ($yol === '' || $yol[0] !== '/') return false;
    if (str_contains($yol, '..') || str_contains($yol, "\0") || str_contains($yol, '//')) return false;
    if (!preg_match('~^/[A-Za-z0-9/._-]+\.(webp|jpg|jpeg|png|gif|avif)$~i', $yol)) return false;
    $tam = realpath(SITE_ROOT . $yol);
    $kok = realpath(SITE_ROOT);
    return $tam !== false && $kok !== false && str_starts_with($tam, $kok . DIRECTORY_SEPARATOR) && is_file($tam);
}

/**
 * Dosyadan yeni ürün açılacaksa önizlemenin başında belirgin bir uyarı:
 * yanlış yazılmış bir kod sessizce ikinci bir ürün açmasın diye adları da listelenir.
 */
function excel_yeni_uyarisi(array $on): string
{
    $y = $on['yeniler'] ?? [];
    if (!$y) return '';
    $out = '<div class="flash info"><b>' . count($y) . ' yeni ürün açılacak.</b> '
        . 'Katalogda bu kodlar yoktu. Hepsi önce <b>sitede değil</b> olarak açılır; '
        . 'fotoğrafını ve fiyatını ekledikten sonra yayına alırsınız. '
        . 'Listede tanımadığınız bir ad varsa, kodu yanlış yazılmış bir satır olabilir: '
        . 'uygulamadan önce dosyayı düzeltin.'
        . '<ul style="margin:8px 0 0;padding-left:18px">';
    foreach (array_slice($y, 0, 20, true) as $kod => $b) {
        $out .= '<li><b>' . h((string)$b['ad']) . '</b> · ' . h((string)$b['kat'])
            . ' · <span class="muted">' . h((string)$kod) . '</span></li>';
    }
    if (count($y) > 20) $out .= '<li>… ve ' . (count($y) - 20) . ' ürün daha.</li>';
    return $out . '</ul></div>';
}

/** Önizlemedeki uyarıları (tanınmayan kod, okunamayan hücre) gösterir. */
function excel_uyarilar(array $on): void
{
    $bil = $on['bilinmeyen'] ?? [];
    $hat = $on['hatali'] ?? [];
    if (!$bil && !$hat) return;
    echo '<div class="flash info" style="margin-top:14px"><b>Atlanan satırlar</b><ul style="margin:8px 0 0;padding-left:18px">';
    // Değişken parçalar <b> içine alınır: böylece aradaki sabit cümleler
    // İngilizce sözlükte birebir karşılık bulur (bkz. admin/lang/en.php).
    foreach (array_slice($hat, 0, 12) as $x) {
        echo '<li><b>Satır ' . (int)$x['satir'] . '</b> · <b>' . h((string)$x['ne'])
            . '</b> sütunundaki <b>' . h((string)$x['deger'])
            . '</b> değeri anlaşılmadı, bu hücre atlandı. Ürün: <b>' . h((string)$x['kod']) . '</b></li>';
    }
    foreach (array_slice($bil, 0, 12) as $x) {
        // Neden açılamadı: yeni ürün için ad ve kategori şart.
        $neden = (string)($x['neden'] ?? '');
        $aciklama = $neden === 'ad yok'
            ? '</b> kodlu ürün katalogda yok ve satırda <b>ürün adı</b> boş, satır atlandı.'
            : ($neden === 'kategori yok'
                ? '</b> kodlu ürün katalogda yok ve satırda <b>kategori</b> boş, satır atlandı.'
                : ($neden === 'kod zaten var'
                    ? '</b> kodundan üretilen kod katalogda zaten var, satır atlandı.'
                    : '</b> kodlu ürün katalogda yok, satır atlandı.'));
        echo '<li><b>Satır ' . (int)$x['satir'] . '</b> · <b>' . h((string)$x['kod']) . $aciklama . '</li>';
    }
    $kalan = max(0, count($hat) - 12) + max(0, count($bil) - 12);
    if ($kalan > 0) echo '<li>… ve ' . $kalan . ' satır daha.</li>';
    echo '</ul></div>';
}
