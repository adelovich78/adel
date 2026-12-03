<?php
/** Carte programme — n'affiche que des informations réellement définies */
$dur = (int)$p['duration_min'] . ((int)($p['duration_to'] ?? 0) > (int)$p['duration_min'] ? '–' . (int)$p['duration_to'] : '');
$formats = array_filter(explode(',', (string)($p['formats'] ?? '')));
$colors = ['navy', 'gold', 'sage', 'navy', 'gold', 'sage', 'navy'];
?>
<a href="<?= url('programs/' . $p['slug']) ?>" class="program-card_component is-<?= $colors[(int)$i % 7] ?>" data-cursor-label="<?= t('Explore') ?>">
  <div>
    <div class="program-card_top">
      <span class="program-card_index"><?= str_pad((string)((int)$i + 1), 2, '0', STR_PAD_LEFT) ?></span>
      <span class="program-card_icon"><?= program_icon($p['category']) ?></span>
    </div>
    <h2 class="program-card_title"><?= e(tf($p, 'name')) ?></h2>
    <p style="opacity:.82"><?= e(tf($p, 'tagline')) ?></p>
  </div>
  <div>
    <div class="program-card_meta">
      <span><?= t(':n min', ['n' => $dur]) ?></span>
      <span><?= (int)$p['capacity'] === 1 ? t('Private lesson') : t('Small group') ?></span>
      <?php foreach ($formats as $f): ?><span><?= $f === 'online' ? t('Online') : t('Face-to-face') ?></span><?php endforeach; ?>
    </div>
    <div class="program-card_footer">
      <span class="program-card_price"><?= money_range($p['price'], $p['price_to'] ?? null) ?><small><?= (int)$p['capacity'] === 1 ? t('/ lesson') : t('/ learner') ?></small></span>
      <span class="program-card_go"><?= icon('arrow-up-right') ?></span>
    </div>
  </div>
</a>
