<?php
/**
 * Fenêtre d'accueil : le prochain événement programmé.
 * S'efface devant la fenêtre promotionnelle manuelle, qui reste prioritaire.
 */
use App\Core\{DB, Auth};

if (setting('event_popup', '1') === '0') return;
// Une seule fenêtre à la fois : si l'académie a écrit une promotion, elle passe devant.
if (setting('promo_enabled') && (setting_t('promo_title', '') !== '' || setting_t('promo_text', '') !== '')) return;

// Ni pendant une réservation, ni sur la page qui montre déjà tous les événements.
$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
foreach (['book', 'events', 'teklif', 'contact', 'login', 'register', 'dashboard', 'admin'] as $skip) {
    if ($path === $skip || str_starts_with($path, $skip . '/')) return;
}

$ev = DB::one("SELECT e.*,
                      (SELECT COUNT(*) FROM event_registrations r
                        WHERE r.event_id = e.id AND r.status IN ('pending','confirmed','attended')) AS taken
               FROM events e
               WHERE e.is_published = 1 AND e.starts_at > NOW()
               ORDER BY e.starts_at ASC LIMIT 1");
if (!$ev) return;

$evLeft = max(0, (int)$ev['capacity'] - (int)$ev['taken']);
$me     = Auth::user();
// La fenêtre se réaffiche si l'événement change, pas à chaque visite.
$evKey  = 'xy-event-' . (int)$ev['id'] . '-' . substr(md5((string)$ev['starts_at']), 0, 6);
?>
<div class="promo_overlay" data-promo data-promo-scope="session" data-promo-key="<?= e($evKey) ?>" hidden>
  <div class="promo_backdrop" data-promo-close></div>
  <div class="promo_card" role="dialog" aria-modal="true" aria-labelledby="event-popup-title">
    <button type="button" class="promo_close" data-promo-close aria-label="<?= t('Close') ?>"><?= icon('x') ?></button>
    <span class="promo_spark" aria-hidden="true"><?= icon('sparkles') ?></span>

    <div class="eyebrow margin-bottom margin-small"><?= t('Next event') ?></div>
    <h2 class="heading-style-h3" id="event-popup-title"><?= e(tf($ev, 'title')) ?></h2>

    <p class="text-color-muted" style="margin:.5rem 0 0">
      <b><?= e(fmt_date($ev['starts_at'], 'l j F')) ?> · <?= e(fmt_time($ev['starts_at'])) ?></b>
      <?php if (!empty($ev['location'])): ?><br><?= e($ev['location']) ?><?php endif; ?>
      <br><?= (float)$ev['price'] > 0 ? e(money($ev['price'])) : t('Free') ?>
      · <?= $evLeft > 0 ? t(':n places left', ['n' => $evLeft]) : t('Fully booked') ?>
    </p>

    <?php if (tf($ev, 'description')): ?>
    <p class="text-size-small text-color-muted" style="margin:.75rem 0 0"><?= e(mb_strimwidth((string)tf($ev, 'description'), 0, 180, '…')) ?></p>
    <?php endif; ?>

    <?php if ($evLeft > 0): ?>
    <form method="post" action="<?= url('events/' . (int)$ev['id'] . '/register') ?>" style="margin-top:1rem">
      <?= csrf_field() ?>
      <?php if (!$me): ?>
      <div class="form_grid">
        <div class="form_field"><label class="form_label" for="ep-name"><?= t('Name') ?></label><input class="form_input" id="ep-name" name="name" required></div>
        <div class="form_field"><label class="form_label" for="ep-email"><?= t('Email') ?></label><input class="form_input" id="ep-email" type="email" name="email" required></div>
      </div>
      <?php endif; ?>
      <div class="button-group is-center">
        <button class="button" type="submit" data-promo-close><?= t('Save me a place') ?> <?= icon('arrow', 'button_arrow') ?></button>
      </div>
    </form>
    <?php else: ?>
    <div class="button-group is-center" style="margin-top:1rem">
      <a class="button is-secondary" href="<?= url('events') ?>"><?= t('All events') ?> <?= icon('arrow', 'button_arrow') ?></a>
    </div>
    <?php endif; ?>

    <p class="text-size-tiny text-color-muted" style="margin:.75rem 0 0;text-align:center"><?= t('Requesting a place does not confirm it: we reply by email with the details and the number of places left.') ?></p>
  </div>
</div>
