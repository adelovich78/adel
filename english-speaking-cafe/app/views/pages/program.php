<?php
$heading = e(tf($p, 'name'));
$eyebrow = tf($p, 'audience') ?: __('Programme');
$aside = e(tf($p, 'tagline'));
require APP . '/views/partials/page-hero.php';
$dur = (int)$p['duration_min'] . ((int)($p['duration_to'] ?? 0) > (int)$p['duration_min'] ? '–' . (int)$p['duration_to'] : '');
$durOnline = lesson_duration('online', $p['duration_min'], $p['duration_to'] ?? null);
$formats = array_filter(explode(',', (string)$p['formats']));
?>
<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="split_component" style="align-items:start">
      <div>
        <p class="text-size-xlarge" data-reveal><?= e(tf($p, 'description')) ?></p>
        <div class="feature_list">
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('users') ?></span><div><b><?= t('Who it is for') ?></b><p class="text-size-small text-color-muted" style="margin:.25rem 0 0"><?= e(tf($p, 'audience')) ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('clock') ?></span><div><b><?= t('Format and duration') ?></b><p class="text-size-small text-color-muted" style="margin:.25rem 0 0"><?= e(implode(' · ', array_map(fn($f) => ($f === 'online' ? __('Online') : __('Face-to-face')) . ' ' . __(':n min', ['n' => $f === 'online' ? $durOnline : $dur]), $formats))) ?> · <?= (int)$p['capacity'] === 1 ? t('Private lesson') : t('Small group') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('message') ?></span><div><b><?= t('What you practise') ?></b><p class="text-size-small text-color-muted" style="margin:.25rem 0 0"><?= t('Speaking, listening, vocabulary and pronunciation, with feedback during and after the lesson.') ?></p></div></div>
          <div class="feature_item" data-reveal><span class="feature_icon"><?= icon('check') ?></span><div><b><?= t('Confirmation') ?></b><p class="text-size-small text-color-muted" style="margin:.25rem 0 0"><?= t('Your request is confirmed by email with the date, Istanbul time, place or link and price.') ?></p></div></div>
        </div>
      </div>
      <aside class="card program-hero_panel booking_summary" data-reveal>
        <dl class="info_list" style="margin:0">
          <div><dt><?= t('Duration') ?></dt><dd><?= in_array('online', $formats, true) && $durOnline !== $dur ? e(__('Online') . ' ' . __(':n min', ['n' => $durOnline]) . ' · ' . __('Face-to-face') . ' ' . __(':n min', ['n' => $dur])) : t(':n min', ['n' => $dur]) ?></dd></div>
          <div><dt><?= t('Group') ?></dt><dd><?= (int)$p['capacity'] === 1 ? t('Private lesson') : t('Small group') ?></dd></div>
          <div><dt><?= t('Format') ?></dt><dd><?= e(implode(' / ', array_map(fn($f) => $f === 'online' ? __('Online') : __('Face-to-face'), $formats))) ?></dd></div>
        </dl>
        <div class="summary_total"><span><?= t('Price') ?></span><span><?= money_range($p['price'], $p['price_to'] ?? null) ?></span></div>
        <?php if ((int)$p['capacity'] > 1): ?><p class="text-size-tiny text-color-muted" style="margin:.25rem 0 0"><?= t('per learner') ?></p><?php endif; ?>
        <a class="button is-full margin-top margin-small" href="<?= url('book?program=' . e($p['slug'])) ?>" data-magnetic><?= t('Book this programme') ?> <?= icon('arrow', 'button_arrow') ?></a>
        <p class="text-size-tiny text-color-muted margin-top margin-xsmall"><?= t('No payment online — we confirm with you first.') ?></p>
      </aside>
    </div>
  </div></div></div>
</section>

<?php if ($sessions): ?>
<section style="background:var(--color-surface-2)">
  <div class="padding-global"><div class="container-large"><div class="padding-section-medium">
    <div class="section-header_component"><h2 class="heading-style-h3" data-split><?= t('Next available times') ?></h2><a class="text-link" href="<?= url('book?program=' . e($p['slug'])) ?>"><?= t('See all times') ?> <?= icon('arrow') ?></a></div>
    <?php foreach ($sessions as $s): ?>
    <div class="session_mini" data-reveal>
      <?php
        // Ce qui reste : sans cela on ne sait pas si le groupe est encore ouvert.
        $left = (int)$s['seats_left']; $cap = (int)$s['capacity']; $taken = max(0, $cap - $left);
        $places = $left <= 0 ? t('Fully booked')
                : ($cap > 1 ? ($taken ? t(':taken of :cap taken · :n left', ['taken' => $taken, 'cap' => $cap, 'n' => $left]) : t(':n seats left', ['n' => $left]))
                            : t('Available'));
      ?>
      <div><b><?= e(fmt_date($s['starts_at'], 'l j M')) ?> · <?= e(fmt_time($s['starts_at'])) ?></b><br><span class="text-size-small text-color-muted"><?= e($s['mode'] === 'online' ? __('Online') : __('Face-to-face')) ?><?= $s['teacher_name'] ? ' · ' . t('with :name', ['name' => $s['teacher_name']]) : '' ?> · <?= $places ?></span></div>
      <a class="button is-small <?= $s['seats_left'] ? '' : 'is-secondary' ?>" href="<?= url('book?program=' . e($p['slug']) . '&format=' . ($s['mode'] === 'online' ? 'online' : 'in_person') . '&session=' . (int)$s['id']) ?>"><?= $s['seats_left'] ? t('Request this time') : t('Join waitlist') ?></a>
    </div>
    <?php endforeach; ?>
  </div></div></div>
</section>
<?php endif; ?>

<section>
  <div class="padding-global"><div class="container-large"><div class="padding-section-large">
    <h2 class="heading-style-h3 margin-bottom margin-large" data-split><?= t('Other programmes') ?></h2>
    <div class="programs_grid"><?php foreach ($others as $i => $p) include APP . '/views/partials/program-card.php'; ?></div>
  </div></div></div>
</section>
