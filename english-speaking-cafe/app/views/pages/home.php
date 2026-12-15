<?php
/** Accueil — marque portée par la fondatrice, aucun chiffre non vérifié */
$tagline = (string)setting_t('hero_tagline', 'Speak English with confidence.');
$subtitle = (string)setting_t('hero_subtitle', '');
?>
<!-- HERO -->
<section class="section_hero" data-hero>
  <div class="hero_media" data-hero-media>
    <video class="hero_video" data-lazy-video autoplay muted loop playsinline preload="none" poster="<?= asset('img/poster-hero.jpg') ?>" data-hero-video aria-hidden="true">
      <source data-src="<?= url('assets/video/hero.mp4') ?>" type="video/mp4">
    </video>
    <div class="hero_overlay"></div>
    <div class="hero_grain" aria-hidden="true"></div>
  </div>
  <div class="padding-global">
    <div class="container-large">
      <div class="hero_component">
        <div class="hero_top">
          <div class="eyebrow hero_eyebrow" data-hero-fade><?= t('Founder-led English education') ?></div>
        </div>
        <h1 class="hero_heading">
          <span class="line"><span class="split-inner" data-hero-line><?= t('Speak English') ?></span></span>
          <span class="line"><span class="split-inner" data-hero-line><span class="serif-italic"><?= t('with confidence') ?></span></span></span>
        </h1>
        <div class="hero_bottom" style="margin-top:2.5rem">
          <p class="text-size-large" style="max-width:34rem;color:rgba(245,240,231,.88);margin:0" data-hero-fade><?= e($subtitle) ?></p>
          <?php if ($teacher): ?>
          <a class="hero_founder" href="<?= url('about') ?>" data-hero-fade>
            <img src="<?= e(media_url($teacher['photo'])) ?>" alt="<?= e($teacher['display_name']) ?>" width="56" height="56" loading="eager">
            <span><span class="text-size-tiny text-style-allcaps" style="opacity:.7"><?= t('Founded and led by') ?></span><br><b><?= e($teacher['display_name']) ?></b></span>
          </a>
          <?php endif; ?>
          <div class="button-group" data-hero-fade>
            <a href="<?= url('book') ?>" class="button is-cream" data-magnetic><?= t('Book a Lesson') ?> <?= icon('arrow', 'button_arrow') ?></a>
            <a href="<?= url('programs') ?>" class="button is-ghost-light"><?= t('Explore Programmes') ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Ce qui est ouvert maintenant : les créneaux publiés, avec les places qui restent -->
<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component">
      <div class="max-width-large">
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Open now') ?></div>
        <h2 class="heading-style-h2" data-split><?= t('Next lessons') ?> <span class="serif-italic"><?= t('with places left') ?></span></h2>
        <p class="text-size-large text-color-muted margin-top margin-small" data-reveal><?= t('Published dates with the places still free. Pick one and we confirm it by email.') ?></p>
      </div>
      <a href="<?= url('book') ?>" class="button is-secondary" data-reveal><?= t('All available times') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
    <div class="events_list">
      <?php foreach ($sessions as $s) include APP . '/views/partials/session-row.php'; ?>
      <?php if (!$sessions): ?>
      <div class="empty_state">
        <p style="margin:0 0 .5rem"><b><?= t('No date is published right now') ?></b></p>
        <p class="text-size-small" style="margin:0"><?= t('Tell us when suits you and we propose a time — usually within one working day.') ?></p>
        <a class="button is-small margin-top margin-small" href="<?= url('book') ?>"><?= t('Ask for a time') ?> <?= icon('arrow', 'button_arrow') ?></a>
      </div>
      <?php endif; ?>
    </div>
  </div></div></div>
</section>

<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component">
      <div class="max-width-large">
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Speaking events') ?></div>
        <h2 class="heading-style-h2" data-split><?= t('Occasional meetups') ?> <span class="serif-italic"><?= t('announced in advance') ?></span></h2>
        <p class="text-size-large text-color-muted margin-top margin-small" data-reveal><?= t('Speaking meetups, conversation tables, quiz and film evenings. Each event is published here only once the date, venue and number of places are confirmed.') ?></p>
      </div>
      <a href="<?= url('events') ?>" class="button is-secondary" data-reveal><?= t('All events') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
    <div class="events_list">
      <?php foreach ($events as $ev) include APP . '/views/partials/event-row.php'; ?>
      <?php if (!$events): ?>
      <div class="empty_state">
        <p style="margin:0 0 .5rem"><b><?= t('No event is scheduled at the moment') ?></b></p>
        <p class="text-size-small" style="margin:0"><?= t('New dates are announced here and by email. Contact us to be informed of the next meetup.') ?></p>
        <a class="button is-small is-secondary margin-top margin-small" href="<?= url('contact?topic=Speaking events') ?>"><?= t('Keep me informed') ?></a>
      </div>
      <?php endif; ?>
    </div>
  </div></div></div>
</section>

<!-- Promesse -->
<section>
  <div class="padding-global"><div class="container-medium"><div class="padding-section-large">
    <div class="eyebrow margin-bottom margin-medium" data-reveal><?= t('What we do') ?></div>
    <p class="manifesto_text" data-scrub-text><?= t('English is learned by speaking it. Every lesson is built around real conversation, with personal guidance on fluency, vocabulary and pronunciation — so you can use English in everyday life, at work and in your studies.') ?></p>
    <div class="grid-3 margin-top margin-xlarge">
      <?php foreach ([
        ['message', 'Conversation first', 'Lessons are speaking-led, with topics chosen for the group or for you.'],
        ['user', 'Personal guidance', 'Your trainer follows your progress and adapts each lesson to your goal.'],
        ['globe', 'Online or face-to-face', 'Join online from anywhere, or meet at a venue confirmed with you beforehand.'],
      ] as $f): ?>
      <div class="card" data-reveal><span class="feature_icon" style="margin-bottom:1.25rem"><?= icon($f[0]) ?></span><h2 class="heading-style-h4"><?= t($f[1]) ?></h2><p class="text-color-muted" style="margin:.5rem 0 0"><?= t($f[2]) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div></div></div>
</section>

<!-- Fondatrice -->
<?php if ($teacher): ?>
<section class="section_dark">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="split_component">
      <div class="split_media" data-reveal="scale"><img src="<?= e(media_url($teacher['photo'])) ?>" alt="<?= e($teacher['display_name']) ?>, <?= t('Founder & Lead English Trainer') ?>" loading="lazy"></div>
      <div>
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Your trainer') ?></div>
        <h2 class="heading-style-h2" data-split><?= e($teacher['display_name']) ?></h2>
        <p class="text-size-medium" style="opacity:.75;margin-top:.5rem" data-reveal><?= e(tf($teacher, 'headline')) ?></p>
        <p class="text-size-large margin-top margin-small" style="opacity:.85" data-reveal><?= e(tf($teacher, 'bio')) ?></p>
        <a href="<?= url('about') ?>" class="button is-cream margin-top margin-medium" data-reveal><?= t('More about XY Academy') ?> <?= icon('arrow', 'button_arrow') ?></a>
      </div>
    </div>
  </div></div></div>
</section>
<?php endif; ?>

<!-- Test de niveau + bibliothèque -->
<section class="section_dark">
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="tools_row">
      <article class="tool_card" data-reveal>
        <span class="tool_icon"><?= icon('chart') ?></span>
        <h3 class="heading-style-h4"><?= t('Not sure about your level?') ?></h3>
        <p class="text-color-muted" style="margin:.6rem 0 1.4rem"><?= t('Take the free test: a few questions, an estimate of your CEFR level and the programme that fits you. Two minutes, no sign-up.') ?></p>
        <a class="button is-cream" href="<?= url('level-test') ?>"><?= t('Take the level test') ?> <?= icon('arrow', 'button_arrow') ?></a>
      </article>
      <article class="tool_card" data-reveal>
        <span class="tool_icon"><?= icon('book') ?></span>
        <h3 class="heading-style-h4"><?= t('Learning library') ?></h3>
        <p class="text-color-muted" style="margin:.6rem 0 1.4rem"><?= t('Downloadable books by level, from A1 to C2: key phrases, dialogues and speaking prompts to go with your lessons.') ?></p>
        <a class="button is-ghost-light" href="<?= url('library') ?>"><?= t('Browse the library') ?> <?= icon('arrow', 'button_arrow') ?></a>
      </article>
    </div>
  </div></div></div>
</section>

<!-- Programmes -->
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component">
      <div class="max-width-large">
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Programmes') ?></div>
        <h2 class="heading-style-h2" data-split><?php $nWays = count_word(count($programs)); ?><?= t(':count ways to practise', ['count' => $nWays]) ?> <span class="serif-italic"><?= t('your English', ['lower' => mb_strtolower($nWays, 'UTF-8')]) ?></span></h2>
      </div>
      <a href="<?= url('programs') ?>" class="button is-secondary" data-reveal><?= t('All programmes') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
    <div class="programs_grid" data-books>
      <?php foreach ($programs as $i => $p) include APP . '/views/partials/program-card.php'; ?>
    </div>
  </div></div></div>
</section>

<!-- Comment ça marche -->
<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component">
      <div class="max-width-large">
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('How it works') ?></div>
        <h2 class="heading-style-h2" data-split><?= t('From request to') ?> <span class="serif-italic"><?= t('first lesson') ?></span></h2>
      </div>
      <a href="<?= url('how-it-works') ?>" class="button is-secondary" data-reveal><?= t('See the details') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
    <div class="how_grid">
      <?php foreach ([
        ['Choose a programme', 'Pick the format that fits your goal, and whether you prefer online or face-to-face.'],
        ['Send your request', 'Choose a time that suits you and leave your name, email and phone number.'],
        ['Receive confirmation', 'We confirm your lesson by email with the date, Istanbul time, duration, place or link and price.'],
        ['Start speaking', 'Join your lesson and keep going at the rhythm that works for you.'],
      ] as $k => $st): ?>
      <div class="how_item" data-reveal><h3 class="heading-style-h5"><?= t($st[0]) ?></h3><p class="text-size-small text-color-muted" style="margin:.5rem 0 0"><?= t($st[1]) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div></div></div>
</section>

<!-- Événements de conversation (uniquement si confirmés) -->

<?php require APP . '/views/partials/cta.php'; ?>
