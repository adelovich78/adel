<!doctype html>
<html lang="<?= lang() ?>">
<head><?php require APP . '/views/partials/head.php'; ?></head>
<body class="is-room">
<header class="room_bar">
  <a href="<?= url('/') ?>" class="room_logo" aria-label="XY Academy"><?= logo('horizontal') ?></a>
  <div class="room_bar-right">
    <div class="lang-switch"><?php foreach (LANGS as $code => $name): ?><a href="<?= e(lang_url($code)) ?>" class="lang-switch_link<?= lang() === $code ? ' is-active' : '' ?>"><?= strtoupper($code) ?></a><?php endforeach; ?></div>
    <button class="navbar_icon-button" type="button" data-theme-toggle aria-label="Toggle dark mode"><?= icon('moon', 'theme-icon-moon') . icon('sun', 'theme-icon-sun') ?></button>
  </div>
</header>
<?= $content ?>
<?php require APP . '/views/partials/flash.php'; ?>
<script src="<?= asset('js/main.js') ?>" defer></script>
</body>
</html>
