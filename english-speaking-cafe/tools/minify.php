<?php
/**
 * Minifie les feuilles de style du site (le JavaScript reste tel quel :
 * Apache le compresse déjà et un minifieur maison casserait les regex).
 * À lancer après chaque modification de assets/css ou assets/js :
 *     php tools/minify.php
 * Les fichiers .min.css générés sont servis automatiquement
 * par asset() quand ils sont plus récents que la source.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only\n"); }

$root = dirname(__DIR__);

function minify_css(string $c): string
{
    $c = preg_replace('~/\*(?!!)[\s\S]*?\*/~', '', $c);          // commentaires
    $c = preg_replace('~\s*([{}:;,>+])\s*~', '$1', $c);           // espaces autour des séparateurs
    $c = preg_replace('~;}~', '}', $c);                           // dernier point-virgule
    $c = preg_replace('~\s+~', ' ', $c);
    return trim($c);
}

$done = [];
foreach ([['assets/css', 'css', 'minify_css']] as [$dir, $ext, $fn]) {
    foreach (glob("$root/$dir/*.$ext") as $f) {
        if (str_ends_with($f, ".min.$ext")) continue;
        $min = substr($f, 0, -strlen($ext) - 1) . ".min.$ext";
        $src = file_get_contents($f);
        file_put_contents($min, $fn($src));
        $done[] = sprintf('%-28s %6.1f ko → %5.1f ko', basename($min), strlen($src) / 1024, filesize($min) / 1024);
    }
}
echo implode("\n", $done) . "\n";
