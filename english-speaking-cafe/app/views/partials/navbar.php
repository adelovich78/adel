<?php use App\Core\Auth; $me = Auth::user(); ?>
<header class="navbar_component" data-navbar>
  <div class="padding-global" style="width:100%">
    <div class="container-large">
      <nav class="navbar_container" aria-label="<?= t('Main navigation') ?>">
        <a href="<?= url('/') ?>" class="navbar_logo-link"><?= logo('horizontal') ?></a>
        <div class="navbar_menu" data-menu>
          <a href="<?= url('/') ?>" class="navbar_link is-menu-only<?= active_nav('/') ?>"><?= t('Home') ?></a>
          <a href="<?= url('about') ?>" class="navbar_link<?= active_nav('about') ?>"><?= t('About') ?></a>
          <a href="<?= url('programs') ?>" class="navbar_link<?= active_nav('programs') ?>"><?= t('Programmes') ?></a>
          <a href="<?= url('teachers') ?>" class="navbar_link<?= active_nav('teachers') ?>"><?= t('Teachers') ?></a>
          <a href="<?= url('how-it-works') ?>" class="navbar_link is-menu-only<?= active_nav('how-it-works') ?>"><?= t('How It Works') ?></a>
          <a href="<?= url('level-test') ?>" class="navbar_link<?= active_nav('level-test') ?>"><?= t('Level Test') ?></a>
          <a href="<?= url('book') ?>" class="navbar_link is-menu-only<?= active_nav('book') ?>"><?= t('Book a Lesson') ?></a>
          <a href="<?= url('organisations') ?>" class="navbar_link is-menu-only<?= active_nav('organisations') ?>"><?= t('Companies & Schools') ?></a>
          <a href="<?= url('events') ?>" class="navbar_link is-menu-only<?= active_nav('events') ?>"><?= t('Speaking Events') ?></a>
          <a href="<?= url('library') ?>" class="navbar_link is-menu-only<?= active_nav('library') ?>"><?= t('Library') ?></a>
          <a href="<?= url('teklif') ?>" class="navbar_link<?= active_nav('teklif') ?>"><?= t('Get a quote') ?></a>
          <a href="<?= url('contact') ?>" class="navbar_link<?= active_nav('contact') ?>"><?= t('Contact') ?></a>
          <a href="<?= $me ? url('dashboard') : url('login') ?>" class="navbar_link is-menu-only"><?= $me ? t('My account') : t('Sign in') ?></a>
        </div>
        <div class="navbar_button-wrapper">
          <div class="lang-switch" role="group" aria-label="<?= t('Language') ?>">
            <?php foreach (LANGS as $code => $name): ?><a href="<?= e(lang_url($code)) ?>" class="lang-switch_link<?= lang() === $code ? ' is-active' : '' ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" title="<?= e($name) ?>" data-no-transition><?= strtoupper($code) ?></a><?php endforeach; ?>
          </div>
          <button class="navbar_icon-button" type="button" data-theme-toggle aria-label="<?= t('Toggle dark mode') ?>"><?= icon('moon', 'theme-icon-moon') . icon('sun', 'theme-icon-sun') ?></button>
          <a class="navbar_icon-button" href="<?= $me ? url('dashboard') : url('login') ?>" aria-label="<?= $me ? e($me['first_name']) : t('Sign in') ?>" title="<?= $me ? e($me['first_name']) : t('Sign in') ?>"><?= icon('user') ?></a>
          <a href="<?= url('book') ?>" class="button is-small" data-magnetic><?= t('Book a Lesson') ?> <?= icon('arrow', 'button_arrow') ?></a>
          <button class="navbar_icon-button navbar_menu-button" type="button" data-menu-toggle aria-label="<?= t('Open menu') ?>" aria-expanded="false"><?= icon('menu') ?></button>
        </div>
      </nav>
    </div>
  </div>
</header>
