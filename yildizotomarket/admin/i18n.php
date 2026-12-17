<?php
// ============================================================
//  Yönetim paneli dil katmanı — Türkçe (ana) + İngilizce (ikincil)
//  Admin panel language layer — Turkish (primary) + English (secondary)
// ------------------------------------------------------------
//  Le panneau est écrit en turc. Plutôt que de modifier chaque
//  chaîne du code, la traduction est appliquée en sortie :
//  le HTML produit passe par i18n_html() qui remplace les textes
//  connus. Le turc reste la langue par défaut ; rien ne change
//  tant que l'anglais n'est pas choisi.
// ============================================================
defined('YOM_ADMIN') || exit;

/** Langue courante du panneau : 'tr' (défaut) ou 'en'. */
function admin_lang(): string
{
    static $l = null;
    if ($l !== null) return $l;
    $q = strtolower((string)($_GET['lang'] ?? ''));
    if ($q === 'tr' || $q === 'en') {
        $_SESSION['lang'] = $q;
    }
    $l = ($_SESSION['lang'] ?? 'tr') === 'en' ? 'en' : 'tr';
    return $l;
}

/**
 * Dictionnaires :
 *   t    = textes exacts          p    = motifs à nombres variables (%s)
 *   frag = morceaux de phrases    lit  = chaînes dans les attributs et scripts
 */
function i18n_dict(): array
{
    static $d = null;
    if ($d === null) {
        $d = admin_lang() === 'en' ? (require __DIR__ . '/lang/en.php') : [];
        $d['t'] ??= []; $d['p'] ??= []; $d['lit'] ??= []; $d['frag'] ??= [];
    }
    return $d;
}

/** Traduction d'une chaîne isolée (titres de page, messages flash, en-têtes CSV). */
function t(string $s): string
{
    if (admin_lang() === 'tr') return $s;
    $d = i18n_dict();
    $k = trim($s);
    if ($k === '') return $s;
    if (isset($d['t'][$k])) return str_replace($k, $d['t'][$k], $s);
    [$key, $nums] = i18n_numkey($k);
    if ($nums && isset($d['p'][$key])) return str_replace($k, i18n_fill($d['p'][$key], $nums), $s);
    return $d['frag'] ? strtr($s, $d['frag']) : $s;
}

/**
 * Clé « normalisée » d'un texte : les nombres (quantités, prix, dates) sont
 * remplacés par %s pour qu'une seule entrée couvre toutes leurs valeurs.
 * Renvoie [clé, nombres extraits].
 */
function i18n_numkey(string $s): array
{
    $nums = [];
    $key = preg_replace_callback('/\d+(?:[.,:]\d+)*/u', function ($m) use (&$nums) {
        $nums[] = $m[0];
        return '%s';
    }, $s);
    return [(string)$key, $nums];
}

/** Réinjecte les nombres dans la traduction, dans l'ordre. */
function i18n_fill(string $tpl, array $nums): string
{
    $i = 0;
    return (string)preg_replace_callback('/%s/', function () use (&$i, $nums) {
        return $nums[$i++] ?? '%s';
    }, $tpl);
}

/** Remplacement des fragments littéraux (confirm(), chaînes dans les scripts). */
function i18n_literal(string $s): string
{
    $lit = i18n_dict()['lit'];
    return $lit ? strtr($s, $lit) : $s;
}

/**
 * Filtre de sortie : traduit les nœuds de texte, quelques attributs et les
 * fragments littéraux. Les blocs <script>/<style> sont mis de côté pendant
 * le découpage pour qu'aucun « < » du JavaScript ne soit pris pour une balise.
 * Le contenu des <textarea> est laissé intact : ce sont des valeurs saisies
 * par l'exploitant, qui seraient réenregistrées traduites.
 */
function i18n_html(string $html): string
{
    if (admin_lang() === 'tr' || $html === '') return $html;

    // 1. Mise à l'écart des blocs script/style (traduits par fragments ensuite)
    $keep = [];
    $html = (string)preg_replace_callback('#<(script|style)\b[^>]*>.*?</\1>#is', function ($m) use (&$keep) {
        $keep[] = $m[0];
        return "\x01" . (count($keep) - 1) . "\x01";
    }, $html);

    // Contenu des zones de texte : conservé tel quel, sans aucune traduction
    $raw = [];
    $html = (string)preg_replace_callback('#(<textarea\b[^>]*>)(.*?)(</textarea>)#is', function ($m) use (&$raw) {
        $raw[] = $m[2];
        return $m[1] . "\x02" . (count($raw) - 1) . "\x02" . $m[3];
    }, $html);

    // 2. Découpage balises / texte
    $parts = preg_split('/(<[^>]*>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $p) {
        if ($p === '') continue;
        if ($p[0] === '<') {
            $out .= i18n_attrs($p);
        } else {
            $out .= i18n_text($p);
        }
    }

    // 3. Retour des blocs mis de côté
    $out = (string)preg_replace_callback('/\x02(\d+)\x02/', fn($m) => $raw[(int)$m[1]] ?? '', $out);
    return (string)preg_replace_callback('/\x01(\d+)\x01/', function ($m) use ($keep) {
        return i18n_literal($keep[(int)$m[1]] ?? '');
    }, $out);
}

/** Traduction d'un nœud de texte, blancs de bordure conservés. */
function i18n_text(string $s): string
{
    $k = trim($s);
    if ($k === '' || !preg_match('/\p{L}/u', $k)) return $s;
    $d = i18n_dict();
    if (isset($d['t'][$k])) return str_replace($k, $d['t'][$k], $s);
    [$key, $nums] = i18n_numkey($k);
    if ($nums && isset($d['p'][$key])) return str_replace($k, i18n_fill($d['p'][$key], $nums), $s);
    // Dernier recours : fragments (messages composés de plusieurs morceaux).
    return $d['frag'] ? strtr($s, $d['frag']) : $s;
}

/** Traduction des attributs visibles puis des fragments littéraux d'une balise. */
function i18n_attrs(string $tag): string
{
    if (strpos($tag, '=') !== false) {
        $tag = (string)preg_replace_callback(
            '/\b(title|placeholder|aria-label|alt)="([^"]*)"/i',
            function ($m) {
                $v = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                $tr = t($v);
                if ($tr === $v) return $m[0];
                return $m[1] . '="' . htmlspecialchars($tr, ENT_QUOTES, 'UTF-8') . '"';
            },
            $tag
        );
    }
    return i18n_literal($tag);
}

/** Sélecteur de langue affiché dans la barre du haut et sur la page de giriş. */
function lang_switch(): string
{
    $cur = admin_lang();
    $q = $_GET;
    $out = '<span class="langsw" role="group" aria-label="Dil / Language">';
    foreach (['tr' => 'TR', 'en' => 'EN'] as $code => $label) {
        $q['lang'] = $code;
        $href = './?' . http_build_query($q);
        $out .= '<a class="' . ($cur === $code ? 'on' : '') . '" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8')
            . '" hreflang="' . $code . '" lang="' . $code . '">' . $label . '</a>';
    }
    return $out . '</span>';
}
