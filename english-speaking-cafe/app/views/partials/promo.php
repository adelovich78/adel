<?php
/** Fenêtre promotionnelle : affichée une fois par visiteur, pilotée depuis l'admin */
if (!setting('promo_enabled')) return;
// Accueil seulement : la fenêtre ne doit pas couper une réservation en cours
if (trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') !== '') return;
$pTitle = (string)setting_t('promo_title', '');
$pText = (string)setting_t('promo_text', '');
if ($pTitle === '' && $pText === '') return;
$pCode = trim((string)setting('promo_code'));
$pCta = trim((string)setting('promo_cta'));
$pUrl = trim((string)setting('promo_cta_url')) ?: url('book');
// Change à chaque modification du contenu : la fenêtre se réaffiche après une mise à jour
$pKey = 'xy-promo-' . substr(md5($pTitle . $pText . $pCode), 0, 8);
?>
<div class="promo_overlay" data-promo data-promo-key="<?= e($pKey) ?>" hidden>
  <div class="promo_backdrop" data-promo-close></div>
  <div class="promo_card" role="dialog" aria-modal="true" aria-labelledby="promo-title">
    <button type="button" class="promo_close" data-promo-close aria-label="<?= t('Close') ?>"><?= icon('x') ?></button>
    <span class="promo_spark" aria-hidden="true"><?= icon('sparkles') ?></span>
    <h2 class="heading-style-h3" id="promo-title"><?= e($pTitle) ?></h2>
    <?php if ($pText !== ''): ?><p class="text-color-muted"><?= nl2br(e($pText)) ?></p><?php endif; ?>
    <?php if ($pCode !== ''): ?>
    <button type="button" class="promo_code" data-promo-code="<?= e($pCode) ?>" title="<?= t('Copy the code') ?>">
      <span><?= e($pCode) ?></span><small data-promo-copy><?= t('Copy') ?></small>
    </button>
    <?php endif; ?>
    <div class="button-group is-center">
      <a class="button" href="<?= e($pUrl) ?>"><?= $pCta !== '' ? e($pCta) : t('Book a Lesson') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
  </div>
</div>
