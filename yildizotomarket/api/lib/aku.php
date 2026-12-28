<?php
// Akü bulucu: araca göre tahmini kapasite ve mağazadaki uygun aküler.
// Hesap, ana sayfadaki "Akü Bul" bölümüyle aynıdır: araç sınıfı, yakıt ve motor hacminden tahmin eder.
declare(strict_types=1);

const AKU_JIS_MARKA = ['Honda', 'Hyundai', 'Isuzu', 'Kia', 'Lexus', 'Mazda', 'Mitsubishi', 'Nissan', 'Subaru', 'Suzuki', 'Toyota', 'Chery', 'MG', 'BYD'];
// Açıklamasında yazmıyor; fotoğraftaki kasa Japon tipi.
const AKU_JIS_URUN = ['probat-12v-105ah-700a-hibrit-kalsiyum-bakimsiz-arac-akusu', 'probat-12v-90ah-650a-hibrit-kalsiyum-bakimsiz-arac-akusu'];

/** [marka adresi => ['ad','ust','model' => [model adresi => ['ad','sinif','bas','son']]]] */
function aku_araclari(): array
{
    $out = [];
    foreach (require __DIR__ . '/aku-arac.php' as $marka => [$ust, $l]) {
        $m = [];
        foreach ($l as [$ad, $sinif, $bas, $son]) $m[slugify($ad)] = ['ad' => $ad, 'sinif' => $sinif, 'bas' => $bas, 'son' => $son ?: (int)date('Y')];
        $out[slugify($marka)] = ['ad' => $marka, 'ust' => $ust, 'model' => $m];
    }
    return $out;
}

/** Tahmini kapasite (Ah). $motor: s, m, l, xl ('' = bilinmiyor). */
function aku_ihtiyac(string $sinif, bool $ust, string $yakit, string $motor): int
{
    $ah = ['mini' => 40, 'small' => 46, 'medium' => 58, 'large' => 64, 'suv' => 66, 'lcv' => 72, 'pickup' => 74, 'ev' => 45][$sinif]
        + (['l' => 8, 'xl' => 18][$motor] ?? 0);
    if ($motor === 's' && $sinif !== 'mini' && $sinif !== 'small') $ah -= 5;
    if ($yakit === 'dizel') $ah += 10;
    if ($ust) $ah += 3;
    foreach ([36, 40, 44, 50, 55, 60, 62, 66, 70, 72, 74, 77, 80, 90, 95, 100, 105, 110, 120] as $x) if ($x >= $ah) return $x;
    return 120;
}

/** Kutu boyu: aynı boydaki aküler aynı yuvaya girer. [sıra, kod, ölçü] */
function aku_boy(int $ah): array
{
    return match (true) {
        $ah <= 55  => [1, 'L1', '207 × 175 mm'],
        $ah <= 66  => [2, 'L2', '242 × 175 mm'],
        $ah <= 77  => [3, 'L3', '278 × 175 mm'],
        $ah <= 94  => [4, 'L4', '315 × 175 mm'],
        $ah <= 120 => [5, 'L5', '353 × 175 mm'],
        default    => [6, '', ''],                            // kamyon, otobüs
    };
}

/** Mağazadaki araç aküleri; kapasite ve marş akımı addan okunur. */
function aku_urunleri(array $urunler): array
{
    $out = [];
    foreach ($urunler as $p) {
        if (!$p['active'] || $p['cat']['tr'] !== 'Akü' || !preg_match('/(\d{2,3})\s*Ah\b/ui', $p['name']['tr'], $m)) continue;
        $out[] = [
            'p' => $p, 'ah' => (int)$m[1],
            'cca' => preg_match('/\b(\d{3,4})\s*A\b/u', $p['name']['tr'], $c) ? (int)$c[1] : 0,
            'efb' => (bool)preg_match('/\bEFB\b/u', $p['name']['tr']),
            'agm' => (bool)preg_match('/\bAGM\b/u', $p['name']['tr']),
            'jis' => in_array($p['id'], AKU_JIS_URUN, true) || (bool)preg_match('/Japon|\bJIS\b/u', $p['name']['tr']),
        ];
    }
    return $out;
}

/** Araca uyan aküler: ['normal' => [...], 'ss' => [...]] (ss: Start-Stop için EFB/AGM). */
function aku_sonuc(array $akuler, int $ah, bool $jisMarka): array
{
    $s = ['normal' => [], 'ss' => []];
    foreach ($akuler as $a) {
        if (aku_boy($a['ah'])[0] !== aku_boy($ah)[0] || ($a['jis'] && !$jisMarka)) continue;
        $s[$a['efb'] || $a['agm'] ? 'ss' : 'normal'][] = $a;
    }
    foreach ($s as &$l) usort($l, static fn($x, $y) => [stock_state($x['p']) === STOCK_OUT, pricing($x['p'])['final']] <=> [stock_state($y['p']) === STOCK_OUT, pricing($y['p'])['final']]);
    return $s;
}
