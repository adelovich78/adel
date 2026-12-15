<?php
/** Annulation d'une place : page ouverte depuis le lien des e-mails de rappel */
$annulee = $r['status'] === 'cancelled';
$passe   = strtotime((string)$r['starts_at']) < time();
$heading = '<span class="serif-italic">' . t('Cancel my place') . '</span>';
$eyebrow = __('XY Academy');
$aside = t('Free up your seat so that someone on the waiting list can take it.');
require APP . '/views/partials/page-hero.php';
?>
<section>
  <div class="padding-global"><div class="container-small"><div style="padding-bottom:6rem">
    <div class="card" data-reveal style="padding:2rem">
      <h2 class="heading-style-h3" style="margin:0 0 .5rem"><?= e(tf($r, 'title')) ?></h2>
      <p class="text-color-muted" style="margin:0 0 1.5rem">
        <b><?= e(fmt_date($r['starts_at'], 'l j F')) ?> · <?= e(fmt_time($r['starts_at'])) ?></b>
        <?php if (!empty($r['location'])): ?><br><?= e((string)$r['location']) ?><?php endif; ?>
        <br><?= e(trim($r['first_name'] . ' ' . $r['last_name'])) ?> · <?= e((string)$r['email']) ?>
      </p>

      <?php if ($annulee): ?>
        <p><?= t('This place is already cancelled. You will receive no further reminders for this event.') ?></p>
        <div class="button-group margin-top margin-medium">
          <a class="button is-secondary" href="<?= url('events') ?>"><?= t('All events') ?></a>
        </div>
      <?php elseif ($passe): ?>
        <p><?= t('This event has already taken place.') ?></p>
        <div class="button-group margin-top margin-medium">
          <a class="button is-secondary" href="<?= url('events') ?>"><?= t('All events') ?></a>
        </div>
      <?php else: ?>
        <p><?= t('Cancelling frees your seat and stops the reminders for this event. You can register again later if there is still room.') ?></p>
        <div class="button-group margin-top margin-medium">
          <form method="post" action="<?= url('events/cancel/' . e($token)) ?>" style="display:inline">
            <?= csrf_field() ?>
            <button class="button" type="submit"><?= t('Cancel my place') ?></button>
          </form>
          <a class="button is-secondary" href="<?= url('events') ?>"><?= t('Keep my place') ?></a>
        </div>
      <?php endif; ?>
    </div>
  </div></div></div>
</section>
