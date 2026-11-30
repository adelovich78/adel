<?php /** Ligne événement — n'affiche que des événements confirmés */ $left = max(0, (int)$ev['capacity'] - (int)$ev['taken']); ?>
<div class="event-row_component" data-reveal>
  <div class="event-row_date"><strong><?= date('d', strtotime($ev['starts_at'])) ?></strong><span><?= e(fmt_date($ev['starts_at'], 'M · D')) ?></span></div>
  <div>
    <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;flex-wrap:wrap"><span class="badge is-amber"><?= event_icon($ev['type']) ?> <?= e(event_label($ev['type'])) ?></span><span class="text-size-small" style="opacity:.75"><?= e(fmt_time($ev['starts_at'])) ?> · <?= e($ev['location']) ?></span></div>
    <div class="event-row_title"><?= e(tf($ev, 'title')) ?></div>
    <?php if (!empty($withDesc) && tf($ev, 'description')): ?><p class="text-size-small" style="margin:.5rem 0 0;opacity:.8;max-width:42rem"><?= e(tf($ev, 'description')) ?></p><?php endif; ?>
  </div>
  <div class="text-size-small" style="text-align:right"><b><?= (float)$ev['price'] > 0 ? money($ev['price']) : t('Free') ?></b><br><span style="opacity:.75"><?= $left > 0 ? t(':n places left', ['n' => $left]) : t('Fully booked') ?></span></div>
  <?php if ($left > 0): ?>
  <form method="post" action="<?= url('events/' . (int)$ev['id'] . '/register') ?>"><?= csrf_field() ?><button class="button is-secondary is-small" type="submit"><?= t('Request a place') ?></button></form>
  <?php else: ?><span class="badge"><?= t('Fully booked') ?></span><?php endif; ?>
</div>
