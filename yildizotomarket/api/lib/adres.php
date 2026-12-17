<?php
// Türkiye adres verisi (PTT kaynaklı): il → ilçe → mahalle/köy + posta kodu.
// Veri api/adres/ klasöründe, il başına bir JSON dosyasında durur.
defined('YOM_LIB') || exit;

define('ADRES_DIR', __DIR__ . '/../adres');

/** [[plaka, "İl adı"], ...] — il adına göre sıralı. */
function adres_iller(): array
{
    static $c = null;
    if ($c !== null) return $c;
    $j = @file_get_contents(ADRES_DIR . '/iller.json');
    $d = $j === false ? null : json_decode($j, true);
    return $c = is_array($d) ? $d : [];
}

/** Bir ilin tüm verisi: ['il'=>..,'p'=>plaka,'i'=>[[ilçe,[[mahalle,posta kodu],..]],..]] */
function adres_il(int $plaka): ?array
{
    if ($plaka < 1 || $plaka > 81) return null;
    static $cache = [];
    if (array_key_exists($plaka, $cache)) return $cache[$plaka];
    $j = @file_get_contents(sprintf('%s/%02d.json', ADRES_DIR, $plaka));
    $d = $j === false ? null : json_decode($j, true);
    return $cache[$plaka] = (is_array($d) && isset($d['i'])) ? $d : null;
}

/** Karşılaştırma için sadeleştirme: büyük/küçük harf ve şapkalı harf farkını yok sayar. */
function adres_norm(string $s): string
{
    $s = trim($s);
    $map = ['â'=>'a','Â'=>'a','î'=>'i','Î'=>'i','û'=>'u','Û'=>'u',
            'İ'=>'i','I'=>'ı','Ş'=>'ş','Ğ'=>'ğ','Ü'=>'ü','Ö'=>'ö','Ç'=>'ç'];
    $s = strtr($s, $map);
    return mb_strtolower($s, 'UTF-8');
}

/** İl adından plaka. Eski yazımlar (Elâzığ, Hakkâri) da bulunur. */
function adres_plaka(string $il): ?int
{
    $n = adres_norm($il);
    foreach (adres_iller() as [$p, $ad]) {
        if (adres_norm($ad) === $n) return (int)$p;
    }
    return null;
}

/** İlin ilçe adları. */
function adres_ilceler(string $il): array
{
    $p = adres_plaka($il);
    $d = $p ? adres_il($p) : null;
    if (!$d) return [];
    return array_map(fn($x) => (string)$x[0], $d['i']);
}

/** İlçenin mahalle/köy listesi: [["ad","posta kodu"], ...] */
function adres_mahalleler(string $il, string $ilce): array
{
    $p = adres_plaka($il);
    $d = $p ? adres_il($p) : null;
    if (!$d) return [];
    $n = adres_norm($ilce);
    foreach ($d['i'] as $x) {
        if (adres_norm((string)$x[0]) === $n) return (array)$x[1];
    }
    return [];
}

/** İlçe gerçekten o ile mi ait? Veri yoksa true döner (form kilitlenmesin). */
function adres_ilce_gecerli(string $il, string $ilce): bool
{
    $list = adres_ilceler($il);
    if (!$list) return true;
    $n = adres_norm($ilce);
    foreach ($list as $x) if (adres_norm($x) === $n) return true;
    return false;
}

/** Mahalle adından posta kodu; bulunamazsa boş. */
function adres_posta_kodu(string $il, string $ilce, string $mahalle): string
{
    if ($mahalle === '') return '';
    $n = adres_norm($mahalle);
    foreach (adres_mahalleler($il, $ilce) as $m) {
        if (adres_norm((string)$m[0]) === $n) return (string)($m[1] ?? '');
    }
    return '';
}

/** Kaydedilmiş adreslerdeki eski yazımı listedeki resmî yazıma çevirir. */
function adres_il_duzelt(string $il): string
{
    $p = adres_plaka($il);
    if (!$p) return $il;
    foreach (adres_iller() as [$pl, $ad]) if ((int)$pl === $p) return (string)$ad;
    return $il;
}

/**
 * Teslimat adresinin okunur hâli.
 * "Açık adres · Mahalle · İlçe / İl 07080" — boş alanlar atlanır.
 */
function adres_satiri(array $d, string $sep = ' · '): string
{
    $mah  = trim((string)($d['mahalle'] ?? ''));
    $ilce = trim((string)($d['district'] ?? ''));
    $il   = trim((string)($d['city'] ?? ''));
    $zip  = trim((string)($d['zip'] ?? ''));
    $son  = trim($ilce . ($ilce !== '' && $il !== '' ? ' / ' : '') . $il . ($zip !== '' ? ' ' . $zip : ''));
    $parts = array_values(array_filter([trim((string)($d['address'] ?? '')), $mah, $son], fn($x) => $x !== ''));
    return implode($sep, $parts);
}
