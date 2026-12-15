<?php
/** Ligne séance : un créneau publié, avec ce qui est déjà pris et ce qui reste. */
$ts       = strtotime($s['starts_at']);
$left     = (int)($s['seats_left'] ?? 0);
$cap      = (int)($s['capacity'] ?? 0);
$taken    = max(0, $cap - $left);
$isOnline = ($s['mode'] ?? '') === 'online';
$isGroup  = $cap > 1;
$soon     = $ts - time() < 86400 * 2;           // moins de 48 h : on le signale
$dur      = (int)($s['duration_min'] ?? 0);
// Le format est indispensable : sans lui l'assistant reste à l'étape 1 et
// ne charge jamais les créneaux, donc la séance choisie se perd.
$href     = url('book?program=' . rawurlencode((string)$s['program_slug'])
                . '&format=' . ($isOnline ? 'online' : 'in_person')
                . '&session=' . (int)$s['id']);
?>
<div class="event-row_component" data-reveal>
  <div class="event-row_date"><strong><?= date('d', $ts) ?></strong><span><?= e(fmt_date($s['starts_at'], 'M · D')) ?></span></div>
  <div>
    <div style="display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;flex-wrap:wrap">
      <span class="badge is-green"><?= $isOnline ? t('Online') : t('Face-to-face') ?></span>
      <?php if ($soon): ?><span class="badge is-amber"><?= $ts - time() < 86400 ? t('Tomorrow') : t('This week') ?></span><?php endif; ?>
      <span class="text-size-small" style="opacity:.75"><?= e(fmt_time($s['starts_at'])) ?><?php if ($dur): ?> · <?= t(':n min', ['n' => $dur]) ?><?php endif; ?><?php if (!$isOnline && !empty($s['venue'])): ?> · <?= e($s['venue']) ?><?php endif; ?></span>
    </div>
    <div class="event-row_title"><?= e(tf($s, 'program_name')) ?></div>
    <?php if (!empty($s['teacher_name']) || !empty($s['level'])): ?>
    <p class="text-size-small" style="margin:.4rem 0 0;opacity:.75"><?php
      $bits = [];
      if (!empty($s['teacher_name'])) $bits[] = __('with :name', ['name' => $s['teacher_name']]);
      if (!empty($s['level'])) $bits[] = __('level :level', ['level' => $s['level']]);
      echo e(implode(' · ', $bits));
    ?></p>
    <?php endif; ?>
  </div>
  <div class="text-size-small" style="text-align:right">
    <b><?= money($s['effective_price'] ?? $s['price']) ?></b><br>
    <span style="opacity:.75"><?php
      if ($left <= 0)              echo t('Fully booked');
      elseif ($isGroup && $taken)  echo t(':taken of :cap taken · :n left', ['taken' => $taken, 'cap' => $cap, 'n' => $left]);
      elseif ($isGroup)            echo t(':n seats left', ['n' => $left]);
      else                         echo t('Available');
    ?></span>
  </div>
  <?php if ($left > 0): ?>
  <a class="button is-secondary is-small" href="<?= $href ?>"><?= t('Choose this time') ?></a>
  <?php else: ?><span class="badge"><?= t('Fully booked') ?></span><?php endif; ?>
</div>
