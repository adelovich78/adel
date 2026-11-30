<?php
$heading = t('Programmes built around') . ' <span class="serif-italic">' . t('speaking.') . '</span>';
$eyebrow = __('Programmes');
$aside = t('Seven formats, one principle: you speak, you get feedback, you improve. Choose the one that fits your goal — online or face-to-face.');
$media = 'programs';
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="programs_grid" data-books>
      <?php foreach ($programs as $i => $p) include APP . '/views/partials/program-card.php'; ?>
    </div>
  </div></div></div>
</section>

<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <div class="section-header_component"><div class="max-width-large">
      <div class="eyebrow margin-bottom margin-small" data-reveal><?= t('Pricing') ?></div>
      <h2 class="heading-style-h2" data-split><?= t('Clear prices,') ?> <span class="serif-italic"><?= t('confirmed before you book.') ?></span></h2>
      <p class="text-size-large text-color-muted margin-top margin-small" data-reveal><?= t('Prices are per lesson, in Turkish lira. Group prices are per learner. The exact price for your lesson is confirmed by email before anything is final.') ?></p>
    </div></div>
    <div class="card" data-reveal style="padding:0;overflow:hidden">
      <div class="table_wrap" style="margin:0;padding:0">
        <table class="data_table price_table">
          <thead><tr><th><?= t('Programme') ?></th><th><?= t('Duration') ?></th><th><?= t('Format') ?></th><th class="is-num"><?= t('Price') ?></th></tr></thead>
          <tbody>
          <?php foreach ($programs as $p):
            $dur = (int)$p['duration_min'] . ((int)($p['duration_to'] ?? 0) > (int)$p['duration_min'] ? '–' . (int)$p['duration_to'] : '');
            $fmts = array_map(fn($f) => $f === 'online' ? __('Online') : __('Face-to-face'), array_filter(explode(',', (string)$p['formats']))); ?>
            <tr>
              <td data-label="<?= t('Programme') ?>"><a class="price_table_name" href="<?= url('programs/' . $p['slug']) ?>"><?= e(tf($p, 'name')) ?></a><?php if ((int)$p['capacity'] > 1): ?><br><span class="text-size-tiny text-color-muted"><?= t('price per learner') ?></span><?php endif; ?></td>
              <td data-label="<?= t('Duration') ?>"><?= t(':n min', ['n' => $dur]) ?></td>
              <td data-label="<?= t('Format') ?>"><?= e(implode(' · ', $fmts)) ?></td>
              <td class="is-num" data-label="<?= t('Price') ?>"><b><?= money_range($p['price'], $p['price_to'] ?? null) ?></b></td>
            </tr>
          <?php endforeach; ?>
          <?php if (setting('pack_4_price') || setting('pack_8_price')): ?>
            <?php foreach ([['pack_4_price', 'Online pack — 4 one-to-one lessons'], ['pack_8_price', 'Online pack — 8 one-to-one lessons']] as [$k, $label]): if (!setting($k)) continue; ?>
            <tr class="is-pack"><td data-label="<?= t('Programme') ?>"><b><?= t($label) ?></b><br><span class="text-size-tiny text-color-muted"><?= t('Arranged with us before the first lesson') ?></span></td><td data-label="<?= t('Duration') ?>">60 <?= t('min') ?></td><td data-label="<?= t('Format') ?>"><?= t('Online') ?></td><td class="is-num" data-label="<?= t('Price') ?>"><b><?= money(setting($k)) ?></b></td></tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
    <p class="text-size-small text-color-muted margin-top margin-small" data-reveal><?= t('Group lessons run when there are enough learners for the date. If a group does not run, we offer you another date or an alternative format.') ?></p>
  </div></div></div>
</section>
<?php require APP . '/views/partials/cta.php'; ?>
