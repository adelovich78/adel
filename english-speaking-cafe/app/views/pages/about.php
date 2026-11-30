<?php
/**
 * À propos — informations issues uniquement du CV officiel fourni.
 * Aucune donnée privée (date de naissance, adresse personnelle) n'est publiée.
 */
$heading = t('Founder-led') . ' <span class="serif-italic">' . t('English education.') . '</span>';
$eyebrow = __('About XY Academy');
$aside = t('XY Academy is built around one trainer and one idea: you learn English by speaking it, with someone who follows your progress. Lessons take place online or at a venue confirmed with you in advance.');
require APP . '/views/partials/page-hero.php';

$experience = [
    ['English Language Instructor', 'Uğur Okulları', '2025–2026'],
    ['English Language Instructor', 'Final Akademi, Language Department', '2022–2025'],
    ['English Teacher', 'Cumhuriyet İ.Ö.', '2016–2017'],
    ['English Language Teacher', 'Okyanus Koleji', '2013–2014'],
    ['Assistant English Teacher', 'Bahçeşehir Koleji', '2011–2013'],
    ['Volunteer English Instructor', 'TEGV', '2006–2007'],
];
$education = [
    ['B.A. in American Culture', 'Bahçeşehir University', '2012'],
    ['Pedagogical Formation Certificate (Formasyon)', 'Bahçeşehir University', '2013'],
    ['Associate Degree in Finance and Accounting', 'Çanakkale Onsekiz Mart University', '1994–1996'],
    ['OGAM Certificate of Professional Competence', '', __('Certified')],
];
$focus = ['General English', 'Business English', 'Speaking', 'Professional Communication', 'Meeting Management',
          'Presentations', 'Business Correspondence', 'Real-Life Workplace Scenarios', 'Speaking Clubs',
          'Interactive Workshops', 'Communicative Language Teaching', 'Project-Based Learning'];
?>

<?php if ($teacher): ?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="split_component" style="align-items:start">
      <div class="split_media" data-reveal="scale" style="aspect-ratio:4/4.6">
        <img src="<?= e(media_url($teacher['photo'])) ?>" alt="<?= e($teacher['display_name']) ?>, <?= t('Founder & Lead English Trainer') ?>" loading="lazy">
      </div>
      <div>
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Founder & Lead English Trainer') ?></div>
        <h2 class="heading-style-h2" data-split><?= e($teacher['display_name']) ?></h2>
        <p class="text-size-medium text-color-muted" style="margin-top:.5rem" data-reveal>Corporate English Trainer | Business &amp; General English Instructor</p>
        <p class="text-size-large margin-top margin-small" data-reveal><?= e(tf($teacher, 'bio')) ?></p>

        <h3 class="heading-style-h5 margin-top margin-medium" data-reveal><?= t('Areas of focus') ?></h3>
        <div class="teacher-card_tags" style="margin-top:.75rem">
          <?php foreach ($focus as $f): ?><span><?= e($f) ?></span><?php endforeach; ?>
        </div>

        <div class="button-group margin-top margin-medium" data-reveal>
          <a class="button" href="<?= url('book') ?>" data-magnetic><?= t('Book a Lesson') ?> <?= icon('arrow', 'button_arrow') ?></a>
          <a class="button is-secondary" href="<?= url('programs') ?>"><?= t('Explore Programmes') ?></a>
        </div>
      </div>
    </div>
  </div></div></div>
</section>

<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="grid-2" style="gap:3rem">
      <div>
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Teaching experience') ?></div>
        <h2 class="heading-style-h3 margin-bottom margin-medium" data-split><?= t('Over 10 years in the classroom.') ?></h2>
        <dl class="info_list" style="margin:0">
          <?php foreach ($experience as $x): ?>
          <div data-reveal><dt style="color:var(--color-text);font-weight:700"><?= e($x[0]) ?><br><span class="text-size-small text-color-muted" style="font-weight:400"><?= e($x[1]) ?></span></dt><dd class="text-size-small"><?= e($x[2]) ?></dd></div>
          <?php endforeach; ?>
        </dl>
      </div>
      <div>
        <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Education & certificates') ?></div>
        <h2 class="heading-style-h3 margin-bottom margin-medium" data-split><?= t('Qualifications.') ?></h2>
        <dl class="info_list" style="margin:0">
          <?php foreach ($education as $x): ?>
          <div data-reveal><dt style="color:var(--color-text);font-weight:700"><?= e($x[0]) ?><?php if ($x[1]): ?><br><span class="text-size-small text-color-muted" style="font-weight:400"><?= e($x[1]) ?></span><?php endif; ?></dt><dd class="text-size-small"><?= e($x[2]) ?></dd></div>
          <?php endforeach; ?>
        </dl>
        <h3 class="heading-style-h5 margin-top margin-medium" data-reveal><?= t('Languages') ?></h3>
        <dl class="info_list" style="margin:0">
          <div><dt>Türkçe</dt><dd><?= t('Native') ?></dd></div>
          <div><dt>English</dt><dd><?= t('Fluent / Bilingual proficiency') ?></dd></div>
        </dl>
      </div>
    </div>
  </div></div></div>
</section>
<?php endif; ?>

<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component"><div class="max-width-large">
      <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('How we work') ?></div>
      <h2 class="heading-style-h2" data-split><?= t('Simple, honest and') ?> <span class="serif-italic"><?= t('personal.') ?></span></h2>
    </div></div>
    <div class="grid-3">
      <?php foreach ([
        ['message', 'Speaking-led lessons', 'Each lesson is built around conversation on a clear topic, with feedback you can act on.'],
        ['calendar', 'Confirmed before it is final', 'You send a request, we confirm the date, time and place with you by email. Nothing is charged automatically.'],
        ['globe', 'Online or in a local venue', 'Face-to-face lessons and speaking events take place at a venue agreed in advance. XY Academy does not run a permanent café.'],
      ] as $v): ?>
      <div class="card" data-reveal><span class="feature_icon" style="margin-bottom:1.25rem"><?= icon($v[0]) ?></span><h3 class="heading-style-h4"><?= t($v[1]) ?></h3><p class="text-color-muted" style="margin:.5rem 0 0"><?= t($v[2]) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div></div></div>
</section>

<?php require APP . '/views/partials/cta.php'; ?>
