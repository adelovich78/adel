<?php
/** <head> commun : thème appliqué avant rendu, SEO et hreflang */
$canonical = full_url(ltrim(\App\Core\Router::currentPath(), '/'));
$metaTitle = ($title ?? '') ? __($title) . ' — XY Academy' : 'XY Academy — ' . __('Speak English with confidence');
$metaDesc = $description ?? __('Founder-led English education with Hatice Söz Xynidis. Real conversation and personal guidance — online or in welcoming local venues.');
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($metaTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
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
<script type="application/ld+json"><?= json_encode([
  '@context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => 'XY Academy',
  'url' => full_url(), 'logo' => full_url('assets/logo/logo-full-light.png'),
  'description' => $metaDesc,
  'founder' => ['@type' => 'Person', 'name' => 'Hatice Söz Xynidis', 'jobTitle' => 'Founder & Lead English Trainer'],
  'email' => setting('contact_email') ?: null, 'telephone' => setting('phone') ?: null,
  'areaServed' => 'Istanbul, Türkiye',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
