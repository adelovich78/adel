<?php
// Silecek bulucu: hangi silecek hangi araca uyar?
// Ayrı bir liste tutulmaz. Silecek ürünlerinin açıklamasındaki “Uyumlu araçlar:”
// bölümü okunur; yeni bir silecek bu bölümle eklenince bulucuya kendiliğinden girer.
//   Uyumlu araçlar: DACIA LOGAN 2, SANDERO 2; RENAULT SYMBOL 3.
//   ya da her satırda bir araç:  • Renault Clio 5 2020+
// Model yılları açıklamada yazmıyorsa api/lib/silecek-yil.php tablosundan tamamlanır.
defined('YOM_LIB') || exit;

/** Tanınan markalar: açıklamadaki yazım => sitede görünen ad. */
const SILECEK_MARKA = [
    'ALFA ROMEO' => 'Alfa Romeo', 'LAND ROVER' => 'Land Rover', 'MERCEDES-BENZ' => 'Mercedes-Benz', 'MERCEDES' => 'Mercedes-Benz',
    'VOLKSWAGEN' => 'Volkswagen', 'VW' => 'Volkswagen', 'CITROEN' => 'Citroën', 'CITROËN' => 'Citroën', 'AUDI' => 'Audi', 'BMW' => 'BMW',
    'BYD' => 'BYD', 'CHERY' => 'Chery', 'CHEVROLET' => 'Chevrolet', 'CUPRA' => 'Cupra', 'DACIA' => 'Dacia', 'DAEWOO' => 'Daewoo',
    'FIAT' => 'Fiat', 'FORD' => 'Ford', 'HONDA' => 'Honda', 'HYUNDAI' => 'Hyundai', 'ISUZU' => 'Isuzu', 'IVECO' => 'Iveco',
    'JAGUAR' => 'Jaguar', 'JEEP' => 'Jeep', 'KIA' => 'Kia', 'LADA' => 'Lada', 'LANCIA' => 'Lancia', 'LEXUS' => 'Lexus',
    'MAZDA' => 'Mazda', 'MG' => 'MG', 'MINI' => 'Mini', 'MITSUBISHI' => 'Mitsubishi', 'NISSAN' => 'Nissan', 'OPEL' => 'Opel',
    'PEUGEOT' => 'Peugeot', 'PORSCHE' => 'Porsche', 'RENAULT' => 'Renault', 'SAAB' => 'Saab', 'SEAT' => 'Seat', 'SKODA' => 'Skoda',
    'SMART' => 'Smart', 'SSANGYONG' => 'SsangYong', 'SUBARU' => 'Subaru', 'SUZUKI' => 'Suzuki', 'TESLA' => 'Tesla', 'TOFAS' => 'Tofaş',
    'TOGG' => 'Togg', 'TOYOTA' => 'Toyota', 'VOLVO' => 'Volvo',
];

/** Kasa tipini anlatan sözcükler: model adına girmez, sonuç kartında görünür. */
const SILECEK_KASA = ['HB', 'SW', 'SEDAN', 'CABRIO', 'COUPE', 'GRANDTOUR', 'BREAK', 'TURNIER', 'SPORTBACK', 'AVANT', 'ALLROAD',
    'ALLTRACK', 'ST', 'SC', 'CW', 'MCV', 'GTC', 'VAN', 'KAMYONET', 'MINIBUS', 'TOURER', 'MIXTO', 'EXPRESS', 'TEPEE', 'SPACEBACK',
    'SHOOTING', 'BRAKE', 'T-MODEL', 'CITYS', 'LINE', 'TOURYS', 'VOLT', 'PRAKTIK', 'STEPWAY'];

/** Parantez içindeki virgülleri bölmeden ayırır: "TIPO (356, 357), EGEA" => 2 parça. */
function silecek_bol(string $s, string $ayrac): array
{
    return array_values(array_filter(array_map('trim', preg_split('/' . $ayrac . '(?![^(]*\))/u', $s) ?: []), static fn($x) => $x !== ''));
}

/** Model adını okunur yazar: MEGANE => Megane, XC70 => XC70, GLA => GLA. */
function silecek_yaz(string $marka, string $aile): string
{
    if (($marka === 'BMW' || $marka === 'Mercedes-Benz') && strlen($aile) === 1) return $aile . ' Serisi';
    $ozel = ['KA' => 'Ka', 'EVO' => 'Evo', 'QASHQAI+2' => 'Qashqai+2', 'ZOE' => 'Zoe', 'MII' => 'Mii', 'EOS' => 'Eos', 'UP!' => 'up!', 'V-CLASS' => 'V-Class', 'PRO' => 'Pro'];
    $o = [];
    foreach (explode(' ', $aile) as $w) {
        if (isset($ozel[$w])) $o[] = $ozel[$w];
        elseif (preg_match('/^(I|IX)\d+$/', $w)) $o[] = strtolower($w);           // i30, ix20
        elseif (strlen($w) <= 3 || preg_match('/\d/', $w) || $w === 'C-MAX') $o[] = $w === 'C-MAX' ? 'C-Max' : $w;
        else $o[] = mb_convert_case($w, MB_CASE_TITLE, 'UTF-8');
    }
    return implode(' ', $o);
}

/** Uyumlu aracın okunur hâli: “GOLF 5-6 SEDAN (5K1)” => “Golf 5-6 Sedan”. */
function silecek_etiket(string $e, string $aile): string
{
    $e = trim((string)preg_replace(['/\([^)]*\)/u', '/:.*$/u', '/(?<=\S)\s+(?:19|20)\d\d\s*(?:\+|-.*)?$/u', '/\s+/u'], ['', '', '', ' '], $e), ' .');
    if ($aile === 'POLO') $e = 'POLO';          // üreticinin Polo numaraları yanıltıcı; yıl gösterilir
    return implode(' ', array_map(static fn($w) => preg_match('/\d|^(MCV|GTC|VAN)$/', $w) || mb_strlen($w) < 3
        ? $w : mb_convert_case($w, MB_CASE_TITLE, 'UTF-8'), explode(' ', str_replace('/', ' / ', $e))));
}

/** “2008-2017”, “2016-”, “2020+”, “2021 ve sonrası” => [başlangıç, bitiş (0 = sürüyor)] */
function silecek_yil_oku(string $s): ?array
{
    if (!preg_match('/((?:19|20)\d\d)\s*(\+|ve sonrası|[–-]\s*((?:19|20)\d\d)?)/u', $s, $m)) return null;
    return [(int)$m[1], (int)($m[3] ?? 0)];
}

/** Bir ürünün uyumlu araçları: [['marka','aile','etiket','yil'=>[[baş,son],..],'kesin'], ...] */
function silecek_araclari(array $p): array
{
    static $tablo = null;
    $tablo ??= require __DIR__ . '/silecek-yil.php';
    $d = str_replace("\r", '', $p['desc']['tr']);
    $satirlar = [];
    if (preg_match('/Uyumlu araçlar:[ \t]*([^\n]+?)\.(?:\s|$)/u', $d, $m)) {
        // Tek satır: “MARKA MODEL, MODEL; MARKA MODEL.”
        $satirlar = silecek_bol($m[1], ';');
    } elseif (preg_match('/Uyumlu Araç(?:lar| Modelleri)?\s*:?\s*\n((?:\s*[*•-][^\n]*\n?)+)/ui', $d, $m)) {
        foreach (explode("\n", $m[1]) as $s) $satirlar[] = trim($s, " \t*•-.");
    }
    $out = [];
    foreach ($satirlar as $s) {
        $marka = '';
        foreach (SILECEK_MARKA as $k => $ad) {
            if (mb_stripos($s, $k . ' ') === 0) { $marka = $ad; $s = trim(mb_substr($s, mb_strlen($k))); break; }
        }
        if ($marka === '') continue;                         // araç değil, başka bir madde (örn. “Marka: RBW”)
        foreach (silecek_bol($s, ',') as $e) {
            $yaziliYil = silecek_yil_oku($e);
            $kod = preg_match_all('/\(([^)]*)\)/u', $e, $k) ? array_filter(preg_split('/[,\s]+/', implode(' ', $k[1]))) : [];
            // Yıl ancak modelden sonra gelirse yıldır: “PEUGEOT 2008” bir modeldir.
            $temiz = trim((string)preg_replace(['/\([^)]*\)/u', '/:.*$/u', '/(?<=\S)\s+(?:19|20)\d\d\b\s*(?:\+|-\s*(?:\d{4})?|ve sonrası)?/u'], ' ', $e));
            $aile = $nesil = [];
            foreach (preg_split('~[\s/]+~u', strtoupper($temiz), -1, PREG_SPLIT_NO_EMPTY) as $w) {
                $w = ['II' => '2', 'III' => '3', 'IV' => '4'][$w] ?? $w;
                if ($aile || $nesil) {
                    if (preg_match('/^(\d)-(\d)$/', $w, $r)) { foreach (range((int)$r[1], (int)$r[2]) as $x) $nesil[] = (string)$x; continue; }
                    if (preg_match('/^\d$/', $w) || ($marka === 'Opel' && preg_match('/^[A-L]$/', $w))) { $nesil[] = $w; continue; }
                }
                if (preg_match('/^T\d$/', $w)) { $nesil[] = $w; continue; }           // VW T5, T6
                if (in_array($w, SILECEK_KASA, true) && ($aile || !in_array($w, ['EXPRESS', 'PRAKTIK'], true))) continue;
                if ($w === 'CC' && $marka === 'Peugeot') continue;                    // 307 CC: kasa tipi
                if (!in_array($w, $aile, true)) $aile[] = $w;
            }
            if (!$aile) {                                    // “…VAN, KAMYONET”: önceki modelin kasa tipi
                if ($out) $out[count($out) - 1]['etiket'] .= ', ' . silecek_etiket($e, '');
                continue;
            }
            $a = implode(' ', $aile);
            if ($a === 'MULTIVAN' && $nesil === ['5']) $nesil = ['T5'];
            if ($a === 'DS5 AIRCROSS') { $a = 'C5 AIRCROSS'; $e = 'C5 AIRCROSS'; }    // üretici kataloğundaki yazım hatası

            // Yıl: önce açıklamada yazan, sonra tablo (ürüne özel > nesil/kod > model).
            $yil = []; $kesin = true;
            if ($yaziliYil) $yil[] = $yaziliYil;
            $t = $tablo[$marka] ?? [];
            $bul = [];
            if (isset($t[$p['id'] . '|' . $a])) $bul[] = $t[$p['id'] . '|' . $a];
            else foreach (array_merge($nesil, $kod) as $n) if (isset($t["$a|$n"])) $bul[] = $t["$a|$n"];
            if (!$bul && isset($t[$a])) $bul[] = $t[$a];
            foreach ($bul as $b) {
                if (str_ends_with($b, '?')) $kesin = false;
                if (!$yaziliYil) $yil[] = silecek_yil_oku($b);
            }
            $out[] = ['marka' => $marka, 'aile' => $a, 'etiket' => silecek_etiket($e, $a), 'yil' => $yil, 'kesin' => $kesin && $yil];
        }
    }
    return $out;
}

/** Kart bilgileri: ölçü ve kol bağlantısı (açıklamadan ya da addan). */
function silecek_bilgi(array $p): array
{
    $m = $p['name']['tr'] . "\n" . $p['desc']['tr'];
    $olcu = '';
    if (preg_match('/(\d{3})\s*mm\s*\+\s*(\d{3})\s*mm/u', $m, $o)) $olcu = $o[1] . ' + ' . $o[2] . ' mm';
    elseif (preg_match('/Sürücü Tarafı[^\d\n]*(\d{3}).*?Yolcu Tarafı[^\d\n]*(\d{3})/su', $m, $o)) $olcu = $o[1] . ' + ' . $o[2] . ' mm';
    elseif (preg_match('/(\d{3})\s*mm/u', $m, $o)) $olcu = $o[1] . ' mm';
    $kol = preg_match('/(?:Kol bağlantısı|Bağlantı Tipi|Aparat):\D*?(\d+(?:x\d+)?)\s*mm/ui', $m, $k) ? $k[1] . ' mm' : '';
    return ['olcu' => $olcu, 'kol' => $kol, 'arka' => str_contains(mb_strtolower($p['sub']['tr'] . $p['name']['tr'], 'UTF-8'), 'arka')];
}

/** [marka => [adres => ['ad' => 'Megane', 'kayit' => [['p','etiket','yil','kesin'], ...]]]] */
function silecek_dizini(array $urunler): array
{
    $out = [];
    foreach ($urunler as $p) {
        if (!$p['active'] || mb_stripos($p['cat']['tr'], 'silecek') === false) continue;
        foreach (silecek_araclari($p) as $a) {
            $ad = silecek_yaz($a['marka'], $a['aile']);
            $k  = slugify(str_replace('+', ' ', $ad));
            $out[$a['marka']][$k]['ad'] = $ad;
            $out[$a['marka']][$k]['kayit'][] = ['p' => $p] + $a;
        }
    }
    ksort($out);
    foreach ($out as &$m) uasort($m, static fn($a, $b) => strnatcasecmp($a['ad'], $b['ad']));
    return $out;
}

/** Bir modelin seçilebilecek yılları (yeniden eskiye). */
function silecek_yillari(array $model): array
{
    $y = [];
    foreach ($model['kayit'] as $r) foreach ($r['yil'] as [$bas, $son]) {
        for ($i = $bas, $n = $son ?: (int)date('Y'); $i <= $n; $i++) $y[$i] = true;
    }
    krsort($y);
    return array_keys($y);
}

function silecek_yil_yaz(array $yil, bool $en = false): string
{
    // Çakışan ya da art arda gelen aralıklar birleşir: 2003–2009 + 2008–2013 => 2003–2013
    sort($yil);
    $b = [];
    foreach ($yil as [$x, $z]) {
        $z = $z ?: 9999;
        $n = count($b) - 1;
        if ($n >= 0 && $x <= $b[$n][1] + 1) $b[$n][1] = max($b[$n][1], $z);
        else $b[] = [$x, $z];
    }
    $yil = array_map(static fn($y) => [$y[0], $y[1] === 9999 ? 0 : $y[1]], $b);
    return implode(', ', array_unique(array_map(static fn($y) => $y[1]
        ? $y[0] . '–' . $y[1]
        : ($en ? 'from ' . $y[0] : $y[0] . ' ve sonrası'), $yil)));
}

/** Seçilen yıla uyan ürünler: ['on' => [...], 'arka' => [...]]. $yil = 0: yıl seçilmedi, hepsi. */
function silecek_sonuc(array $model, int $yil): array
{
    $s = ['on' => [], 'arka' => []];
    foreach ($model['kayit'] as $r) {
        $uyar = $yil === 0 || !$r['yil'];                    // yılı bilinmeyen kayıt uyarıyla her yıl görünür
        foreach ($r['yil'] as [$bas, $son]) if ($yil >= $bas && $yil <= ($son ?: 9999)) $uyar = true;
        if (!$uyar) continue;
        $yer = silecek_bilgi($r['p'])['arka'] ? 'arka' : 'on';
        $id  = $r['p']['id'];
        if (isset($s[$yer][$id])) {
            $s[$yer][$id]['etiket'][] = $r['etiket'];
            $s[$yer][$id]['yil'] = array_merge($s[$yer][$id]['yil'], $r['yil']);
            $s[$yer][$id]['kesin'] = $s[$yer][$id]['kesin'] || $r['kesin'];
        } else {
            $s[$yer][$id] = ['p' => $r['p'], 'etiket' => [$r['etiket']], 'yil' => $r['yil'], 'kesin' => (bool)$r['kesin']];
        }
    }
    // Kesin olanlar önce; yalnızca cabrio/coupe gibi az görülen kasalara uyanlar sonra.
    $az = static fn(array $r): int => (int)!array_filter($r['etiket'], static fn($e) => !preg_match('/Cabrio|Coupe|\bCC\b/u', $e));
    foreach ($s as &$l) uasort($l, static fn($a, $b) => [$b['kesin'], $az($a)] <=> [$a['kesin'], $az($b)]);
    return $s;
}
