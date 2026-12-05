<?php
/** <head> commun : thème appliqué avant rendu, SEO et hreflang */
$canonical = full_url(ltrim(\App\Core\Router::currentPath(), '/'));
$metaTitle = ($title ?? '') ? __($title) . ' — XY Academy' : 'XY Academy — ' . __('Speak English with confidence');
// La description, comme le titre, passe par le dictionnaire : sinon Google
// lit une page déclarée en turc avec un résumé en anglais.
$metaDesc = __($description ?? 'Founder-led English education with Hatice Söz Xynidis. Real conversation and personal guidance — online or in welcoming local venues.');
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($metaTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php if (setting('google_verification')): ?><meta name="google-site-verification" content="<?= e(setting('google_verification')) ?>"><?php endif; ?>
<?php if (setting('bing_verification')): ?><meta name="msvalidate.01" content="<?= e(setting('bing_verification')) ?>"><?php endif; ?>
<?php foreach (array_keys(LANGS) as $code): ?>
<link rel="alternate" hreflang="<?= $code ?>" href="<?= e($canonical . '?lang=' . $code) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="XY Academy">
<meta property="og:locale" content="<?= lang() === 'tr' ? 'tr_TR' : 'en_GB' ?>">
<meta property="og:title" content="<?= e($metaTitle) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e(full_url('assets/logo/logo-full-light.png')) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0f4a37">
<link rel="icon" type="image/svg+xml" href="<?= asset('logo/favicon.svg') ?>">
<link rel="apple-touch-icon" href="<?= asset('logo/apple-touch-icon.png') ?>">
<link rel="preload" href="<?= url('assets/fonts/playfair.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/worksans.woff2') ?>" as="font" type="font/woff2" crossorigin>
<script>
  // Thème mémorisé + détection JS (avant peinture)
  (function () {
    var d = document.documentElement; d.classList.add('js');
    try { var t = localStorage.getItem('xy-theme'); if (t === 'dark' || t === 'light') d.setAttribute('data-theme', t); } catch (e) {}
    try { if (sessionStorage.getItem('xy-loaded')) d.classList.add('is-loaded'); } catch (e) { d.classList.add('is-loaded'); }
  })();
  window.XY_I18N = <?= json_encode(['title' => __('Are you sure?'), 'ok' => __('Yes, continue'), 'cancel' => __('Keep it')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
</script>
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<?php
/**
 * Données structurées : organisation sur toutes les pages, puis le schéma
 * propre à la page (cours, FAQ, personne, événements) et le fil d'Ariane.
 */
$ld = [[
  '@context' => 'https://schema.org', '@type' => 'EducationalOrganization',
  '@id' => full_url() . '#organization', 'name' => 'XY Academy',
  'url' => full_url(), 'logo' => full_url('assets/logo/logo-full-light.png'),
  'image' => full_url('assets/img/hero-cafe.jpg'),
  'description' => $metaDesc,
  'founder' => ['@type' => 'Person', 'name' => 'Hatice Söz Xynidis', 'jobTitle' => __('Founder & Lead English Trainer')],
  'email' => setting('contact_email') ?: null, 'telephone' => setting('phone') ?: null,
  'areaServed' => ['@type' => 'City', 'name' => 'Istanbul', 'addressCountry' => 'TR'],
  'knowsLanguage' => ['tr', 'en'],
  'sameAs' => array_values(array_filter([setting('instagram'), setting('facebook'), setting('linkedin')])),
]];

$path = trim(\App\Core\Router::currentPath(), '/');

// Fil d'Ariane (hors page d'accueil)
if ($path !== '') {
    $crumbs = [['name' => __('Home'), 'item' => full_url()]];
    $acc = '';
    foreach (explode('/', $path) as $i => $seg) {
        $acc .= ($acc ? '/' : '') . $seg;
        $crumbs[] = ['name' => __($title ?? ucfirst($seg)), 'item' => full_url($acc)];
    }
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
             'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1,
                 'name' => $c['name'], 'item' => $c['item']], $crumbs, array_keys($crumbs))];
}

// Fiche programme : cours avec prix et format
if (!empty($p['slug']) && str_starts_with($path, 'programs/')) {
    $modes = array_filter(explode(',', (string)($p['formats'] ?? '')));
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'Course',
      'name' => tf($p, 'name'), 'description' => tf($p, 'description') ?: tf($p, 'tagline'),
      'url' => full_url('programs/' . $p['slug']),
      'inLanguage' => ['en', 'tr'],
      'teaches' => __('Spoken English'),
      'provider' => ['@id' => full_url() . '#organization'],
      'offers' => ['@type' => 'Offer', 'price' => (string)(int)$p['price'], 'priceCurrency' => 'TRY',
                   'category' => 'per lesson', 'availability' => 'https://schema.org/InStock',
                   'url' => full_url('book?program=' . $p['slug'])],
      'hasCourseInstance' => array_values(array_map(fn($m) => [
          '@type' => 'CourseInstance',
          'courseMode' => $m === 'online' ? 'Online' : 'Onsite',
          'courseWorkload' => 'PT' . (int)lesson_duration($m === 'online' ? 'online' : 'cafe', $p['duration_min'], $p['duration_to'] ?? null) . 'M',
          'location' => $m === 'online' ? ['@type' => 'VirtualLocation', 'url' => full_url('book')]
                                        : ['@type' => 'Place', 'name' => setting('default_venue') ?: 'Istanbul', 'address' => 'Istanbul, Türkiye'],
      ], $modes)),
    ];
}

// Liste des programmes
if ($path === 'programs' && !empty($programs)) {
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'ItemList',
      'itemListElement' => array_values(array_map(fn($x, $i) => ['@type' => 'ListItem', 'position' => $i + 1,
          'url' => full_url('programs/' . $x['slug']), 'name' => tf($x, 'name')], $programs, array_keys($programs)))];
}

// Questions fréquentes
if ($path === 'how-it-works' && !empty($faq)) {
    $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage',
      'mainEntity' => array_values(array_map(fn($f) => ['@type' => 'Question', 'name' => t($f[0]),
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => t($f[1])]], $faq))];
}

// Fondatrice et eğitmen
if ($path === 'about' || $path === 'teachers') {
    foreach (($teachers ?? ($teacher ? [$teacher] : [])) as $tt) {
        $ld[] = ['@context' => 'https://schema.org', '@type' => 'Person',
          'name' => $tt['display_name'], 'jobTitle' => tf($tt, 'headline'),
          'description' => tf($tt, 'bio'),
          'image' => $tt['photo'] ? full_url(ltrim((string)$tt['photo'], '/')) : null,
          'worksFor' => ['@id' => full_url() . '#organization'],
          'knowsLanguage' => ['tr', 'en'],
        ];
    }
}

// Événements publiés
if ($path === 'events' && !empty($events)) {
    foreach ($events as $ev) {
        $ld[] = ['@context' => 'https://schema.org', '@type' => 'Event',
          'name' => tf($ev, 'title'), 'startDate' => date('c', strtotime((string)$ev['starts_at'])),
          'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
          'eventStatus' => 'https://schema.org/EventScheduled',
          'location' => ['@type' => 'Place', 'name' => $ev['location'], 'address' => $ev['location']],
          'organizer' => ['@id' => full_url() . '#organization'],
          'offers' => ['@type' => 'Offer', 'price' => (string)(int)($ev['price'] ?? 0), 'priceCurrency' => 'TRY',
                       'url' => full_url('events'), 'availability' => 'https://schema.org/InStock'],
        ];
    }
}

$clean = function ($a) use (&$clean) {
    foreach ($a as $k => $v) {
        if (is_array($v)) { $a[$k] = $clean($v); if ($a[$k] === []) unset($a[$k]); }
        elseif ($v === null || $v === '') unset($a[$k]);
    }
    return $a;
};
foreach ($ld as $block): ?>
<script type="application/ld+json"><?= json_encode($clean($block), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endforeach; ?>
