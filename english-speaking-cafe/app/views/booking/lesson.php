<?php
/** Page personnelle d'un cours : détails + demande de prolongation */
$online = $b['mode'] === 'online';
$dur = lesson_duration((string)$b['mode'], $b['duration_min'], $b['duration_to'] ?? null);
$started = strtotime((string)$b['starts_at']);
$ended = !empty($b['ends_at']) ? strtotime((string)$b['ends_at']) : $started + 3600;
$heading = '<span class="serif-italic">' . t('Your lesson') . '</span>';
$eyebrow = __('XY Academy');
$aside = t('Everything about your lesson, and the link to ask for an extension.');
require APP . '/views/partials/page-hero.php';
$labels = [
  'pending' => [__('Pending confirmation'), 'is-amber'],
  'confirmed' => [__('Confirmed'), 'is-green'],
  'waitlist' => [__('Waiting list'), 'is-amber'],
  'cancelled' => [__('Cancelled'), 'is-red'],
  'attended' => [__('Attended'), 'is-green'],
  'no_show' => [__('Missed'), 'is-red'],
];
[$stLabel, $stClass] = $labels[$b['status']] ?? [$b['status'], ''];
?>
<section>
  <div class="padding-global"><div class="container-small"><div style="padding-bottom:6rem">
    <div class="card" data-reveal style="padding:2rem">
      <div class="lesson_head">
        <div>
          <h2 class="heading-style-h4" style="margin:0"><?= e(tf($b, 'program_name')) ?></h2>
          <p class="text-size-small text-color-muted" style="margin:.35rem 0 0"><?= e(fmt_date($b['starts_at'], 'l j F Y')) ?> · <?= e(fmt_time($b['starts_at'])) ?></p>
        </div>
        <span class="badge <?= e($stClass) ?>"><?= e($stLabel) ?></span>
      </div>

      <table class="data_table price_table" style="margin-top:1.5rem">
        <tbody>
          <tr><td data-label="<?= t('Duration') ?>"><?= t('Duration') ?></td><td class="is-num"><b><?= t(':n min', ['n' => $dur]) ?></b></td></tr>
          <tr><td data-label="<?= t('Format') ?>"><?= t('Format') ?></td><td class="is-num"><b><?= $online ? t('Online') : t('Face-to-face') ?></b></td></tr>
          <tr><td data-label="<?= t('Place / link') ?>"><?= t('Place / link') ?></td><td class="is-num"><b><?php
            if ($online) {
              echo $b['meeting_link'] ? '<a class="text-link" href="' . e($b['meeting_link']) . '" target="_blank" rel="noopener">' . t('Join the lesson') . '</a>' : t('Online — the link is sent with your confirmation');
            } else { echo e($b['venue'] ?: setting('default_venue') ?: __('Venue in Istanbul — confirmed with you before the lesson')); }
          ?></b></td></tr>
          <?php if ($b['teacher_name']): ?>
          <tr><td data-label="<?= t('Trainer') ?>"><?= t('Trainer') ?></td><td class="is-num"><b><?= e($b['teacher_name']) ?></b></td></tr>
          <?php endif; ?>
          <tr><td data-label="<?= t('Price') ?>"><?= t('Price') ?></td><td class="is-num"><b><?= money_range($b['price'], $b['price_to'] ?? null) ?></b></td></tr>
        </tbody>
      </table>

      <?php if ($online): ?>
      <div class="booking_test-note margin-top margin-medium">
        <span class="booking_test-icon"><?= icon('clock') ?></span>
        <?php if ($b['extension_status'] === 'requested'): ?>
          <p><b><?= t('Extension requested') ?></b><br><span class="text-size-small text-color-muted"><?= t('We will confirm the new session with you by email.') ?></span></p>
        <?php elseif ($b['extension_status'] === 'confirmed'): ?>
          <p><b><?= t('Extension confirmed') ?></b><br><span class="text-size-small text-color-muted"><?= t('Your extra session is booked. It is paid directly with us.') ?></span></p>
        <?php elseif ($b['extension_status'] === 'declined'): ?>
          <p><b><?= t('Extension not available') ?></b><br><span class="text-size-small text-color-muted"><?= t('We could not add a session after this one. Write to us and we will find another time.') ?></span></p>
        <?php else: ?>
          <p><b><?= t('Need more time?') ?></b><br><span class="text-size-small text-color-muted"><?= t('An online lesson lasts :n minutes. You can ask for one more session right after this one, at the same price.', ['n' => $dur]) ?></span></p>
          <form method="post" action="<?= url('lesson/' . $b['access_token'] . '/extend') ?>">
            <?= csrf_field() ?>
            <button class="button is-small" type="submit"><?= t('Ask for an extension') ?></button>
          </form>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <p class="text-size-small text-color-muted margin-top margin-medium"><?= t('Free cancellation up to :hours hours before the lesson. Payment is arranged directly with us — there is no online payment.', ['hours' => (int)setting('cancellation_hours', 24)]) ?></p>
      <div class="button-group margin-top margin-small">
        <a class="button is-secondary is-small" href="<?= url('contact') ?>"><?= t('Ask a question') ?></a>
      </div>
    </div>
  </div></div></div>
</section>
