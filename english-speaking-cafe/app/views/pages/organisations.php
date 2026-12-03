<?php
/** Entreprises, écoles et crèches : cours sur site, sous convention écrite */
$heading = t('English for') . ' <span class="serif-italic">' . t('your organisation.') . '</span>';
$eyebrow = __('Companies & schools');
$aside = t('Lessons for your teams at your offices, or for your pupils at your school or nursery. We agree a programme, a schedule and a written agreement with you.');
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="grid-3">
      <?php foreach ([
        ['briefcase', 'Companies', 'English for your teams at your offices, online, or both: meetings, presentations, emails and calls, built around what your people actually do.'],
        ['book', 'Private schools', 'Speaking workshops and exam practice at your school, alongside your own English lessons, for one class or for several levels.'],
        ['smile', 'Nurseries & primary schools', 'Short, playful English sessions for young children: games, stories and songs, with a report for the parents each term.'],
      ] as $f): ?>
      <div class="card" data-reveal><span class="feature_icon" style="margin-bottom:1.25rem"><?= icon($f[0]) ?></span><h2 class="heading-style-h4"><?= t($f[1]) ?></h2><p class="text-color-muted" style="margin:.5rem 0 0"><?= t($f[2]) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div></div></div>
</section>

<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component"><div class="max-width-large">
      <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('How an agreement works') ?></div>
      <h2 class="heading-style-h2" data-split><?= t('A written agreement,') ?> <span class="serif-italic"><?= t('before anything starts.') ?></span></h2>
    </div></div>
    <div class="how_grid margin-top margin-large">
      <?php foreach ([
        ['First conversation', 'You tell us how many people, which levels and what you need English for. We meet you online or at your address.'],
        ['Programme and quote', 'We send a programme, a schedule and a price per group or per learner, with the number of lessons.'],
        ['Written agreement', 'Dates, places, group sizes, cancellation and invoicing are written down and signed before the first lesson.'],
        ['Lessons and reports', 'Lessons take place at your address or online, and you receive an attendance and progress report.'],
      ] as $st): ?>
      <div class="how_item" data-reveal><h3 class="heading-style-h5"><?= t($st[0]) ?></h3><p class="text-size-small text-color-muted" style="margin:.5rem 0 0"><?= t($st[1]) ?></p></div>
      <?php endforeach; ?>
    </div>
    <p class="text-size-small text-color-muted margin-top margin-medium" data-reveal><?= t('Prices for organisations depend on the number of learners, the place and the number of lessons. Ask us for a quote — invoicing is handled directly with XY Academy.') ?></p>
    <div class="button-group margin-top margin-small" data-reveal>
      <a class="button" href="<?= url('contact?topic=' . rawurlencode('Companies & schools')) ?>"><?= t('Ask for a quote') ?> <?= icon('arrow', 'button_arrow') ?></a>
      <a class="button is-secondary" href="<?= url('login') ?>"><?= t('Corporate sign in') ?></a>
    </div>
  </div></div></div>
</section>
<?php require APP . '/views/partials/cta.php'; ?>
