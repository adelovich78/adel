<?php
// ============================================================
//  Excel (.xlsx) okuma / yazma — hiçbir ek kütüphane gerekmez.
//  Bir .xlsx dosyası aslında içinde XML dosyaları olan bir ZIP'tir.
//  Burada ZIP paketi elle kuruluyor (sıkıştırmasız "stored" yöntemi),
//  böylece hosting'de zip eklentisi kapalı olsa bile Excel dosyası
//  üretilebiliyor. Okuma tarafında zip eklentisi varsa o kullanılır,
//  yoksa ZIP dizini elle çözülür.
// ============================================================
defined('YOM_LIB') || exit;

/** ZIP paketi (sıkıştırmasız). $files: "dosya adı" => içerik. */
function zip_build(array $files): string
{
    $t = getdate();
    $dosTime = ($t['hours'] << 11) | ($t['minutes'] << 5) | (int)($t['seconds'] / 2);
    $dosDate = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];

    // zlib varsa sıkıştır (dosya ~10 kat küçülür), yoksa olduğu gibi sakla.
    $sikis = function_exists('gzdeflate');

    $local = '';
    $central = '';
    $offset = 0;
    foreach ($files as $name => $data) {
        $name = (string)$name;
        $crc = crc32($data);
        $len = strlen($data);
        $gov = $sikis ? (string)gzdeflate($data, 6) : '';
        if ($gov !== '' && strlen($gov) < $len) { $yontem = 8; $cikti = $gov; } else { $yontem = 0; $cikti = $data; }
        $clen = strlen($cikti);
        $head = pack('V', 0x04034b50) . pack('v', 20) . pack('v', 0) . pack('v', $yontem)
            . pack('v', $dosTime) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $clen) . pack('V', $len)
            . pack('v', strlen($name)) . pack('v', 0) . $name;
        $local .= $head . $cikti;
        $central .= pack('V', 0x02014b50) . pack('v', 20) . pack('v', 20) . pack('v', 0) . pack('v', $yontem)
            . pack('v', $dosTime) . pack('v', $dosDate)
            . pack('V', $crc) . pack('V', $clen) . pack('V', $len)
            . pack('v', strlen($name)) . pack('v', 0) . pack('v', 0)
            . pack('v', 0) . pack('v', 0) . pack('V', 32)
            . pack('V', $offset) . $name;
        $offset += strlen($head) + $clen;
    }
    return $local . $central . pack('V', 0x06054b50) . pack('v', 0) . pack('v', 0)
        . pack('v', count($files)) . pack('v', count($files))
        . pack('V', strlen($central)) . pack('V', strlen($local)) . pack('v', 0);
}

/** ZIP içindeki bir dosyayı okur (zip eklentisi yoksa elle çözer). */
function zip_entry(string $file, string $want): ?string
{
    if (extension_loaded('zip') && class_exists('ZipArchive')) {
        try {
            $z = new ZipArchive();
            if ($z->open($file) === true) {
                $data = $z->getFromName($want);
                $z->close();
                return $data === false ? null : $data;
            }
        } catch (Throwable $e) {
            // zip eklentisi kapalı veya bozuk: aşağıdaki elle çözme yöntemine düş.
        }
    }
    $raw = (string)@file_get_contents($file);
    if ($raw === '') return null;
    // ZIP dizini dosyanın sonundadır: "end of central directory" kaydını bul.
    $eocd = strrpos($raw, "PK\x05\x06");
    if ($eocd === false) return null;
    $n = unpack('v', substr($raw, $eocd + 10, 2))[1];
    $pos = unpack('V', substr($raw, $eocd + 16, 4))[1];
    for ($i = 0; $i < $n; $i++) {
        if (substr($raw, $pos, 4) !== "PK\x01\x02") return null;
        $method = unpack('v', substr($raw, $pos + 10, 2))[1];
        $csize  = unpack('V', substr($raw, $pos + 20, 4))[1];
        $nameLen = unpack('v', substr($raw, $pos + 28, 2))[1];
        $extraLen = unpack('v', substr($raw, $pos + 30, 2))[1];
        $cmtLen = unpack('v', substr($raw, $pos + 32, 2))[1];
        $lpos   = unpack('V', substr($raw, $pos + 42, 4))[1];
        $name   = substr($raw, $pos + 46, $nameLen);
        if ($name === $want) {
            $lNameLen = unpack('v', substr($raw, $lpos + 26, 2))[1];
            $lExtraLen = unpack('v', substr($raw, $lpos + 28, 2))[1];
            $data = substr($raw, $lpos + 30 + $lNameLen + $lExtraLen, $csize);
            if ($method === 0) return $data;
            if ($method === 8) { $out = @gzinflate($data); return $out === false ? null : $out; }
            return null;
        }
        $pos += 46 + $nameLen + $extraLen + $cmtLen;
    }
    return null;
}

/** XML metni kaçışı (Excel bazı kontrol karakterlerini kabul etmez). */
function xl_esc(string $s): string
{
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? $s;
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Sütun numarasını Excel harfine çevirir (1 => A, 27 => AA). */
function xl_col(int $n): string
{
    $s = '';
    while ($n > 0) { $r = ($n - 1) % 26; $s = chr(65 + $r) . $s; $n = intdiv($n - 1 - $r, 26); }
    return $s;
}

/**
 * Excel dosyası üretir.
 * $cols : [['baslik'=>'Kod','en'=>26,'tip'=>'metin|para|sayi'], ...]
 * $rows : her satır, sütun sırasına göre değerler dizisi.
 */
function xlsx_build(array $cols, array $rows, string $sheet = 'Ürünler'): string
{
    $nc = count($cols);
    // Sütun genişlikleri
    $colsXml = '<cols>';
    foreach ($cols as $i => $c) {
        $colsXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="'
            . (float)($c['en'] ?? 16) . '" customWidth="1"/>';
    }
    $colsXml .= '</cols>';

    // Başlık satırı
    $body = '<row r="1" ht="26" customHeight="1" s="1">';
    foreach ($cols as $i => $c) {
        $body .= '<c r="' . xl_col($i + 1) . '1" s="1" t="inlineStr"><is><t xml:space="preserve">'
            . xl_esc((string)$c['baslik']) . '</t></is></c>';
    }
    $body .= '</row>';

    // Veri satırları
    $r = 1;
    foreach ($rows as $row) {
        $r++;
        $body .= '<row r="' . $r . '">';
        foreach ($cols as $i => $c) {
            $v = $row[$i] ?? '';
            $ref = xl_col($i + 1) . $r;
            $tip = (string)($c['tip'] ?? 'metin');
            if ($v === '' || $v === null) { $body .= '<c r="' . $ref . '" s="' . ($tip === 'para' ? 2 : 0) . '"/>'; continue; }
            if ($tip === 'para') {
                $body .= '<c r="' . $ref . '" s="2"><v>' . rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.') . '</v></c>';
            } elseif ($tip === 'sayi') {
                $body .= '<c r="' . $ref . '" s="3"><v>' . (0 + $v) . '</v></c>';
            } else {
                $body .= '<c r="' . $ref . '" s="0" t="inlineStr"><is><t xml:space="preserve">'
                    . xl_esc((string)$v) . '</t></is></c>';
            }
        }
        $body .= '</row>';
    }

    $son = xl_col($nc) . max(1, $r);
    $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetPr><outlinePr summaryBelow="1" summaryRight="1"/></sheetPr>'
        . '<dimension ref="A1:' . $son . '"/>'
        . '<sheetViews><sheetView workbookViewId="0" tabSelected="1">'
        . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
        . '<selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews>'
        . '<sheetFormatPr defaultRowHeight="15"/>'
        . $colsXml . '<sheetData>' . $body . '</sheetData>'
        . '<autoFilter ref="A1:' . $son . '"/>'
        . '</worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font>'
        . '<font><b/><sz val="11"/><color rgb="FF1B1B1B"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill>'
        . '<fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFD24A"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
        . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFBBBBBB"/></bottom><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="4">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
        . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '<xf numFmtId="1" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>'
        . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>';

    return zip_build([
        '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
        '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
        'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . xl_esc(mb_substr($sheet, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
        'xl/styles.xml' => $styles,
        'xl/worksheets/sheet1.xml' => $sheetXml,
    ]);
}

/** Excel dosyasını tarayıcıya gönderir. */
function xlsx_download(string $name, array $cols, array $rows, string $sheet = 'Ürünler'): never
{
    $data = xlsx_build($cols, $rows, $sheet);
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: no-store');
    echo $data;
    exit;
}

/**
 * Excel veya CSV dosyasını satır dizisine çevirir.
 * Dönen değer: [['A sütunu', 'B sütunu', ...], ...] — hepsi metin.
 */
function sheet_read(string $file, string $name = ''): array
{
    $uz = strtolower(pathinfo($name !== '' ? $name : $file, PATHINFO_EXTENSION));
    if ($uz === 'csv' || $uz === 'txt') return csv_read($file);
    return xlsx_read($file);
}

/** CSV okur: ayraç olarak ; , veya sekme kabul eder. */
function csv_read(string $file): array
{
    $raw = (string)@file_get_contents($file);
    if ($raw === '') return [];
    if (str_starts_with($raw, "\xEF\xBB\xBF")) $raw = substr($raw, 3);
    if (!mb_check_encoding($raw, 'UTF-8')) $raw = (string)mb_convert_encoding($raw, 'UTF-8', 'Windows-1254');
    $ilk = strtok($raw, "\n") ?: '';
    $ayr = substr_count($ilk, ';') >= substr_count($ilk, ',')
        ? (substr_count($ilk, ';') >= substr_count($ilk, "\t") ? ';' : "\t")
        : (substr_count($ilk, ',') >= substr_count($ilk, "\t") ? ',' : "\t");
    $fh = fopen('php://temp', 'r+');
    fwrite($fh, $raw);
    rewind($fh);
    $rows = [];
    while (($r = fgetcsv($fh, 0, $ayr, '"', '')) !== false) {
        if ($r === [null] || $r === false) continue;
        $rows[] = array_map(fn($v) => trim((string)$v), $r);
    }
    fclose($fh);
    return $rows;
}

/** .xlsx okur (ilk sayfa). */
function xlsx_read(string $file): array
{
    $sheet = zip_entry($file, 'xl/worksheets/sheet1.xml');
    if ($sheet === null) {
        // Bazı programlar sayfayı başka adla kaydeder: workbook'tan hedefi bul.
        $rels = zip_entry($file, 'xl/_rels/workbook.xml.rels') ?? '';
        if (preg_match('~Target="(worksheets/[^"]+)"~', $rels, $m)) {
            $sheet = zip_entry($file, 'xl/' . $m[1]);
        }
    }
    if ($sheet === null) throw new RuntimeException('Excel dosyası okunamadı. Dosyayı Excel’de açıp “.xlsx” olarak yeniden kaydedin.');

    // Ortak metin tablosu (Excel metinleri çoğu zaman burada tutar)
    $ortak = [];
    $ss = zip_entry($file, 'xl/sharedStrings.xml');
    if ($ss !== null && preg_match_all('~<si>(.*?)</si>~s', $ss, $m)) {
        foreach ($m[1] as $si) {
            $p = '';
            if (preg_match_all('~<t[^>]*>(.*?)</t>~s', $si, $tm)) $p = implode('', $tm[1]);
            $ortak[] = html_entity_decode($p, ENT_QUOTES | ENT_XML1, 'UTF-8');
        }
    }

    $rows = [];
    if (!preg_match_all('~<row[^>]*>(.*?)</row>~s', $sheet, $rm)) return [];
    foreach ($rm[1] as $rowXml) {
        $satir = [];
        // Öznitelikler "tembel" okunur: boş hücre <c r="B2"/> biçiminde yazıldığında
        // açgözlü arama kapanıştaki "/" işaretini de yutup bir sonraki hücreyi
        // yanlışlıkla bu hücrenin içeriği sayıyordu; o hücre de hiç okunmuyordu.
        if (preg_match_all('~<c\b([^>]*?)(?:/>|>(.*?)</c>)~s', $rowXml, $cm, PREG_SET_ORDER)) {
            foreach ($cm as $c) {
                $attr = $c[1];
                $ic = $c[2] ?? '';
                $sutun = 0;
                if (preg_match('~r="([A-Z]+)~', $attr, $rr)) {
                    foreach (str_split($rr[1]) as $ch) $sutun = $sutun * 26 + (ord($ch) - 64);
                    $sutun--;
                } else {
                    $sutun = count($satir);
                }
                $tip = preg_match('~t="([^"]+)"~', $attr, $tt) ? $tt[1] : 'n';
                $deger = '';
                if ($tip === 'inlineStr') {
                    if (preg_match_all('~<t[^>]*>(.*?)</t>~s', $ic, $im)) $deger = implode('', $im[1]);
                } elseif (preg_match('~<v>(.*?)</v>~s', $ic, $vm)) {
                    $deger = $vm[1];
                    if ($tip === 's') $deger = $ortak[(int)$deger] ?? '';
                    // Sayı hücresinde nokta her zaman ondalıktır: 275.625 fiyatı
                    // price_in() içinde “275 bin 625” sanılmasın.
                    elseif ($rows && preg_match('/^\d+\.\d{3}$/', $deger)
                        && preg_match('/^(Normal fiyat|İndirimli fiyat|Desi)/u', (string)($rows[0][$sutun] ?? ''))) $deger .= '0';
                } elseif ($tip === 'str' && preg_match('~<t[^>]*>(.*?)</t>~s', $ic, $sm2)) {
                    $deger = $sm2[1];
                }
                while (count($satir) < $sutun) $satir[] = '';
                $satir[$sutun] = trim(html_entity_decode((string)$deger, ENT_QUOTES | ENT_XML1, 'UTF-8'));
            }
        }
        $rows[] = $satir;
    }
    return $rows;
}

// ============================================================
//  Ürün tablosu — Excel sütunları (dışa aktarma ve içe aktarma
//  aynı listeyi kullanır, böylece ikisi birbirinden ayrılmaz).
//  'alan' boşsa sütun yalnızca bilgi içindir, içe aktarmada okunmaz.
// ============================================================

/** @return array<int,array{baslik:string,en:float,tip:string,alan:string}> */
function urun_sutunlari(): array
{
    $s = fn(string $b, float $en, string $tip, string $alan) => ['baslik' => $b, 'en' => $en, 'tip' => $tip, 'alan' => $alan];
    return [
        $s('Kod (değiştirmeyin)', 30, 'metin', 'id'),
        $s('Ürün adı (TR)', 42, 'metin', 'name.tr'),
        $s('Ürün adı (EN)', 42, 'metin', 'name.en'),
        $s('Marka', 18, 'metin', 'brand'),
        $s('Kategori', 26, 'metin', 'cat.tr'),
        $s('Alt kategori', 26, 'metin', 'sub.tr'),
        $s('Hacim / ölçü', 16, 'metin', 'size'),
        $s('SKU', 16, 'metin', 'sku'),
        $s('Barkod', 18, 'metin', 'barcode'),
        $s('Normal fiyat', 15, 'para', 'price'),
        $s('İndirimli fiyat', 15, 'para', 'sale_price'),
        $s('İndirim başlangıç', 18, 'metin', 'sale_start'),
        $s('İndirim bitiş', 18, 'metin', 'sale_end'),
        $s('Stok takibi (evet/hayır)', 20, 'metin', 'track_stock'),
        $s('Stok adedi', 12, 'sayi', 'stock'),
        $s('Sayılan adet (sayımdan sonra yazın)', 22, 'sayi', 'sayim'),
        $s('Stokta yok (evet/hayır)', 20, 'metin', 'out_of_stock'),
        $s('Sitede (evet/hayır)', 18, 'metin', 'active'),
        $s('Öne çıkan (evet/hayır)', 20, 'metin', 'featured'),
        $s('Kargo bedava (evet/hayır)', 22, 'metin', 'free_ship'),
        $s('Cayma hakkı dışı (evet/hayır)', 24, 'metin', 'no_return'),
        $s('Desi', 10, 'para', 'desi'),
        $s('Açıklama (TR)', 60, 'metin', 'desc.tr'),
        $s('Açıklama (EN)', 60, 'metin', 'desc.en'),
        // Fotoğraf yolu yazılabilir: aynı görseli çok sayıda ürüne tek seferde
        // vermek için. Panelden yüklenen dosyanın yolu buraya kopyalanır.
        $s('Fotoğraf (yol)', 34, 'metin', 'img'),
        // Çeşit sütunları en sonda: fiyat ve stok sütunlarının yeri değişmesin,
        // envanter sayarken alışılmış düzen bozulmasın.
        $s('Grup (çeşitler için)', 22, 'metin', 'group'),
        $s('Seçenek (TR)', 18, 'metin', 'variant.tr'),
        $s('Seçenek (EN)', 18, 'metin', 'variant.en'),
        $s('Eski akü depozitosu', 20, 'para', 'deposit'),
    ];
}

/** Bir ürünün Excel satırı (sütun sırasına göre). */
function urun_satiri(array $p): array
{
    $eh = fn(bool $v) => $v ? 'evet' : 'hayır';
    return [
        $p['id'], $p['name']['tr'], $p['name']['en'], $p['brand'], $p['cat']['tr'], $p['sub']['tr'],
        $p['size'], $p['sku'], $p['barcode'],
        $p['price'], $p['sale_price'] === null ? '' : $p['sale_price'], $p['sale_start'], $p['sale_end'],
        $eh($p['track_stock']), $p['track_stock'] ? $p['stock'] : '', '',
        $eh($p['out_of_stock']), $eh($p['active']), $eh($p['featured']), $eh($p['free_ship']), $eh($p['no_return']),
        $p['desi'] > 0 ? $p['desi'] : '',
        $p['desc']['tr'], $p['desc']['en'], $p['img'],
        $p['group'], $p['variant']['tr'], $p['variant']['en'],
        $p['deposit'] > 0 ? $p['deposit'] : '',
    ];
}

/** Bütün katalogu Excel dosyası olarak indirir. */
function urunler_excel_indir(): never
{
    $rows = [];
    foreach (load_products() as $p) $rows[] = urun_satiri($p);
    xlsx_download('urunler-' . date('Y-m-d') . '.xlsx', urun_sutunlari(), $rows, 'Ürünler');
}
